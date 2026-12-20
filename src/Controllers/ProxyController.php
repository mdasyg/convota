<?php
declare(strict_types=1);

namespace Convota\Controllers;

use Convota\App;
use Convota\Models\ProxyAuthorization;
use Convota\Models\Meeting;
use Convota\Models\Organization;

/**
 * Proxy Authorization Management Controller
 * Accessible to Members (for their own organization), Shared-Key Portal,
 * President, and Admin/Secretary (for any organization).
 */
class ProxyController
{
    private App $app;
    private ProxyAuthorization $proxyModel;

    public function __construct(App $app)
    {
        $this->app = $app;
        $this->proxyModel = new ProxyAuthorization(
            $app->getDb(),
            $app->getAudit(),
            $app->getMailer()
        );
    }

    /**
     * Public entry point for external email proxy holders (/proxy-login?token=...)
     */
    public function tokenLogin(): void
    {
        $token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $res = $this->proxyModel->authenticateByToken($token, $ip);
        if (!$res['success']) {
            $this->app->setFlash('danger', $res['error']);
            redirect('/login');
            return;
        }

        $proxy = $res['proxy'];
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_regenerate_id(true);
        }

        // Establish strictly scoped proxy session (separate from full user/org sessions)
        unset($_SESSION['convota_user'], $_SESSION['convota_org_auth']);
        $_SESSION['convota_proxy_auth'] = [
            'proxy_id' => (int)$proxy['id'],
            'grantor_organization_id' => (int)$proxy['grantor_organization_id'],
            'grantor_org_name' => $proxy['grantor_org_name'],
            'proxy_name' => $proxy['proxy_name'] ?: $proxy['proxy_email'],
            'proxy_email' => $proxy['proxy_email'],
            'scope_type' => $proxy['scope_type'],
            'meeting_id' => $proxy['meeting_id'] ? (int)$proxy['meeting_id'] : null,
            'meeting_title' => $proxy['meeting_title'],
            'valid_from' => $proxy['valid_from'],
            'valid_until' => $proxy['valid_until'],
            'voting_weight' => (float)$proxy['grantor_voting_weight']
        ];
        $_SESSION['convota_last_activity'] = time();

        $this->app->setFlash(
            'success',
            "Συνδεθήκατε ως εξουσιοδοτημένος εκπρόσωπος του φορέα «{$proxy['grantor_org_name']}»."
        );
        redirect('/dashboard');
    }

    /**
     * GET /proxies — View and manage proxy authorizations
     */
    public function index(): void
    {
        $user = $this->app->getAuth()->user();
        $orgAuth = $_SESSION['convota_org_auth'] ?? null;
        $proxyAuth = $_SESSION['convota_proxy_auth'] ?? null;

        $isAdmin = $this->app->getAuth()->isAdmin();
        $isPresident = $this->app->getAuth()->isPresident();
        $isPrivileged = $isAdmin || $isPresident;

        $userId = $user ? (int)$user['id'] : null;
        $userEmail = $user ? (string)$user['email'] : null;
        $orgId = null;
        if ($user && !empty($user['organization_id'])) {
            $orgId = (int)$user['organization_id'];
        } elseif ($orgAuth && !empty($orgAuth['organization_id'])) {
            $orgId = (int)$orgAuth['organization_id'];
        }

        // External proxy session only sees its own authorization
        if ($proxyAuth && !$user && !$orgAuth) {
            $record = $this->proxyModel->getById((int)$proxyAuth['proxy_id']);
            $this->app->render('proxies/index', [
                'isProxySession' => true,
                'proxySessionRecord' => $record,
                'isPrivileged' => false,
                'isAdmin' => false,
                'isPresident' => false,
                'currentOrgId' => null,
                'proxies' => ['given' => [], 'received' => $record ? [$record] : [], 'all' => []],
                'meetings' => [],
                'organizations' => [],
                'members' => []
            ]);
            return;
        }

        $proxies = $this->proxyModel->listForContext($userId, $orgId, $isPrivileged, $userEmail);

        $db = $this->app->getDb();
        $meetings = $db->fetchAll("
            SELECT id, title, scheduled_at, status
            FROM meetings
            WHERE status != 'concluded'
            ORDER BY scheduled_at ASC, id DESC
        ");
        $allMeetings = $db->fetchAll("SELECT id, title, scheduled_at, status FROM meetings ORDER BY scheduled_at DESC, id DESC");

        $organizations = $db->fetchAll("
            SELECT id, name, short_name, voting_weight, is_observer, is_president
            FROM organizations
            WHERE status = 'active'
            ORDER BY name ASC
        ");

        $members = $db->fetchAll("
            SELECT u.id, u.name, u.surname, u.email, u.organization_id, u.is_primary,
                   o.name as organization_name, o.short_name as organization_short
            FROM users u
            JOIN organizations o ON u.organization_id = o.id
            WHERE u.is_active = 1 AND o.status = 'active' AND u.system_role != 'admin'
            ORDER BY o.name ASC, u.is_primary DESC, u.surname ASC
        ");

        $this->app->render('proxies/index', [
            'isProxySession' => false,
            'proxySessionRecord' => null,
            'isPrivileged' => $isPrivileged,
            'isAdmin' => $isAdmin,
            'isPresident' => $isPresident,
            'currentOrgId' => $orgId,
            'proxies' => $proxies,
            'meetings' => !empty($meetings) ? $meetings : $allMeetings,
            'allMeetings' => $allMeetings,
            'organizations' => $organizations,
            'members' => $members
        ]);
    }

    /**
     * POST /proxies/create — Create a new proxy authorization
     */
    public function create(): void
    {
        $user = $this->app->getAuth()->user();
        $orgAuth = $_SESSION['convota_org_auth'] ?? null;

        if (!$user && !$orgAuth) {
            $this->app->renderError(403, 'Δεν έχετε δικαίωμα να εκδώσετε νέα εξουσιοδότηση από αυτή τη συνεδρία.');
            return;
        }

        $isAdmin = $this->app->getAuth()->isAdmin();
        $isPresident = $this->app->getAuth()->isPresident();
        $isPrivileged = $isAdmin || $isPresident;

        $ownOrgId = null;
        if ($user && !empty($user['organization_id'])) {
            $ownOrgId = (int)$user['organization_id'];
        } elseif ($orgAuth && !empty($orgAuth['organization_id'])) {
            $ownOrgId = (int)$orgAuth['organization_id'];
        }

        $requestedGrantorOrgId = (int)($_POST['grantor_organization_id'] ?? 0);
        if ($isPrivileged && $requestedGrantorOrgId > 0) {
            $grantorOrgId = $requestedGrantorOrgId;
        } else {
            $grantorOrgId = (int)$ownOrgId;
        }

        if ($grantorOrgId <= 0) {
            $this->app->setFlash('danger', 'Παρακαλώ επιλέξτε τον φορέα που δίνει την εξουσιοδότηση.');
            redirect('/proxies');
            return;
        }

        // Strict RBAC: non-privileged users can only grant proxy for their own organization
        if (!$isPrivileged && $grantorOrgId !== $ownOrgId) {
            $this->app->renderError(403, 'Μπορείτε να δώσετε εξουσιοδότηση μόνο για τον δικό σας φορέα.');
            return;
        }

        $source = 'member_self';
        if ($isAdmin && ($requestedGrantorOrgId !== $ownOrgId || !empty($_POST['authorization_source']))) {
            $source = $_POST['authorization_source'] === 'president' ? 'president' : 'admin_secretary';
        } elseif ($isPresident && $requestedGrantorOrgId !== $ownOrgId) {
            $source = 'president';
        }

        $actorUserId = $user ? (int)$user['id'] : null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Web';
        $baseUrl = $this->app->getConfig()['app']['base_url'] ?? '';

        try {
            $data = [
                'grantor_organization_id' => $grantorOrgId,
                'grantor_user_id' => $grantorOrgId === $ownOrgId && $actorUserId ? $actorUserId : null,
                'proxy_type' => $_POST['proxy_type'] ?? 'member',
                'proxy_user_id' => !empty($_POST['proxy_user_id']) ? (int)$_POST['proxy_user_id'] : null,
                'proxy_email' => $_POST['proxy_email'] ?? '',
                'proxy_name' => $_POST['proxy_name'] ?? '',
                'scope_type' => $_POST['scope_type'] ?? 'meeting',
                'meeting_id' => !empty($_POST['meeting_id']) ? (int)$_POST['meeting_id'] : null,
                'valid_from' => $_POST['valid_from'] ?? '',
                'valid_until' => $_POST['valid_until'] ?? '',
                'reference_note' => $_POST['reference_note'] ?? ''
            ];

            $res = $this->proxyModel->create($data, $actorUserId, $source, $ip, $ua, $baseUrl);

            if (!empty($res['proxy_login_url'])) {
                $this->app->setFlash(
                    'success',
                    "Η εξουσιοδότηση καταχωρήθηκε επιτυχώς! Στάλθηκε προσωπικός σύνδεσμος εισόδου με email στο εξουσιοδοτημένο άτομο και ενημερωτικό μήνυμα στα μέλη του φορέα."
                );
            } else {
                $this->app->setFlash(
                    'success',
                    "Η εξουσιοδότηση καταχωρήθηκε επιτυχώς! Ενημερώθηκαν με email τόσο ο εξουσιοδοτημένος εκπρόσωπος όσο και τα μέλη του φορέα."
                );
            }
        } catch (\Throwable $e) {
            $this->app->setFlash('danger', $e->getMessage());
        }

        redirect('/proxies');
    }

    /**
     * POST /proxies/revoke — Revoke an existing proxy authorization
     */
    public function revoke(): void
    {
        $id = (int)($_POST['proxy_id'] ?? 0);
        $reason = trim((string)($_POST['revoke_reason'] ?? ''));

        $proxy = $this->proxyModel->getById($id);
        if (!$proxy) {
            $this->app->setFlash('danger', 'Η εξουσιοδότηση δεν βρέθηκε.');
            redirect('/proxies');
            return;
        }

        $user = $this->app->getAuth()->user();
        $orgAuth = $_SESSION['convota_org_auth'] ?? null;
        $isPrivileged = $this->app->getAuth()->isAdmin() || $this->app->getAuth()->isPresident();

        $ownOrgId = null;
        if ($user && !empty($user['organization_id'])) {
            $ownOrgId = (int)$user['organization_id'];
        } elseif ($orgAuth && !empty($orgAuth['organization_id'])) {
            $ownOrgId = (int)$orgAuth['organization_id'];
        }

        if (!$isPrivileged && (int)$proxy['grantor_organization_id'] !== $ownOrgId) {
            $this->app->renderError(403, 'Μπορείτε να αποσύρετε μόνο εξουσιοδοτήσεις που έχετε δώσει για τον δικό σας φορέα.');
            return;
        }

        $actorUserId = $user ? (int)$user['id'] : null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Web';

        try {
            $this->proxyModel->revoke($id, $actorUserId, $reason !== '' ? $reason : null, $ip, $ua);
            $this->app->setFlash('info', 'Η εξουσιοδότηση αποσύρθηκε και ειδοποιήθηκαν τα εμπλεκόμενα μέρη.');
        } catch (\Throwable $e) {
            $this->app->setFlash('danger', $e->getMessage());
        }

        redirect('/proxies');
    }
}
