<?php
declare(strict_types=1);

namespace Convota\Controllers;

use Convota\App;
use Convota\Services\QuorumService;
use Convota\Services\VotingService;
use Convota\Models\Meeting;
use Convota\Models\Proposal;
use Convota\Models\ProxyAuthorization;

/**
 * Hardened M2M & Mobile REST API Controller
 * Supports:
 * - Authorization: Bearer <token> (issued via POST /api/login)
 * - X-Organization-Key: <common_hash>
 * - Browser session cookies (with CSRF for mutations)
 */
class ApiController
{
    private App $app;
    private QuorumService $quorumService;
    private VotingService $votingService;
    private ProxyAuthorization $proxyModel;

    public function __construct(App $app)
    {
        $this->app = $app;
        \Convota\Security\SecurityHeaders::applyCors();
        $db = $app->getDb();
        $audit = $app->getAudit();
        $mailer = $app->getMailer();
        $this->quorumService = new QuorumService($db);
        $this->votingService = new VotingService($db, $audit, $mailer);
        $this->proxyModel = new ProxyAuthorization($db, $audit, $mailer);
    }

    private function json(array $payload, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode((string)$raw, true);
        return is_array($data) ? $data : $_POST;
    }

    private function getBearerToken(): ?string
    {
        $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ($hdr !== '' && preg_match('/^Bearer\s+(.+)$/i', $hdr, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    /**
     * POST /api/login — Authenticate M2M / mobile client and issue Bearer token
     */
    public function login(): void
    {
        $data = $this->readJsonBody();
        $email = (string)($data['email'] ?? '');
        $password = (string)($data['password'] ?? '');
        $label = (string)($data['device_name'] ?? 'mobile-app');

        if ($email === '' || $password === '') {
            $this->json(['success' => false, 'error' => 'Email and password are required.'], 400);
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'API';
        $res = $this->app->getAuth()->login($email, $password, $ip, $ua, false);

        if (!$res['success']) {
            $this->json(['success' => false, 'error' => $res['error']], 401);
            return;
        }

        $user = $res['user'];
        $token = $this->app->getAuth()->createApiToken((int)$user['id'], $label);

        $this->json([
            'success' => true,
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 2592000,
            'user' => $user
        ]);
    }

    /**
     * POST /api/logout — Revoke Bearer token and destroy session
     */
    public function logout(): void
    {
        $bearer = $this->getBearerToken();
        if ($bearer !== null) {
            $this->app->getAuth()->revokeApiToken($bearer);
        }
        $this->app->getAuth()->logout();
        $this->json(['success' => true, 'message' => 'Logged out.']);
    }

    /**
     * GET /api/me — Current authenticated identity, effective voting weight & active proxies
     */
    public function me(): void
    {
        $ctx = $this->resolveApiVoterContext(true);
        if (!$ctx) {
            $this->json(['success' => false, 'error' => 'Unauthorized.'], 401);
            return;
        }

        $effective = null;
        if (!empty($ctx['organization_id'])) {
            $meetingModel = new Meeting($this->app->getDb(), $this->app->getAudit());
            $active = $meetingModel->getActiveMeeting();
            $mId = $active ? (int)$active['id'] : null;
            $effective = $this->proxyModel->getEffectiveWeightForOrg((int)$ctx['organization_id'], $mId);
        }

        $this->json([
            'success' => true,
            'identity' => $ctx,
            'effective_weight' => $effective
        ]);
    }

    /**
     * GET /api/meetings — List assembly meetings with quorum summary
     */
    public function meetings(): void
    {
        $meetingModel = new Meeting($this->app->getDb(), $this->app->getAudit());
        $meetings = $meetingModel->getAll();
        foreach ($meetings as &$m) {
            try {
                $m['quorum'] = $this->quorumService->getQuorumStatus((int)$m['id']);
            } catch (\Throwable $e) {
                $m['quorum'] = null;
            }
        }
        unset($m);
        $this->json(['success' => true, 'meetings' => $meetings]);
    }

    /**
     * GET /api/proposals[?status=open&meeting_id=1] — List proposals with options
     */
    public function proposals(): void
    {
        $statusFilter = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
        $meetingId = isset($_GET['meeting_id']) ? (int)$_GET['meeting_id'] : null;

        $proposalModel = new Proposal($this->app->getDb(), $this->app->getAudit(), $this->app->getMailer());
        $proposals = $proposalModel->getAll($meetingId);

        if ($statusFilter !== '') {
            $proposals = array_values(array_filter($proposals, fn($p) => $p['status'] === $statusFilter));
        }

        $ctx = $this->resolveApiVoterContext(true);
        foreach ($proposals as &$p) {
            $p['options'] = $proposalModel->getOptions((int)$p['id']);
            $p['has_voted'] = $ctx && !empty($ctx['organization_id'])
                ? $this->votingService->hasVoted((int)$p['id'], (int)$ctx['organization_id'])
                : null;
        }
        unset($p);

        $this->json(['success' => true, 'proposals' => $proposals]);
    }

    /**
     * POST /api/presence — Mark organization present and designate active representative
     */
    public function markPresence(): void
    {
        $ctx = $this->resolveApiVoterContext(true);
        if (!$ctx) {
            $this->json(['success' => false, 'error' => 'Unauthorized.'], 401);
            return;
        }

        $data = $this->readJsonBody();
        $meetingId = (int)($data['meeting_id'] ?? 0);
        if ($meetingId <= 0) {
            $this->json(['success' => false, 'error' => 'Missing meeting_id parameter.'], 400);
            return;
        }

        $isPrivileged = in_array($ctx['system_role'] ?? '', ['admin', 'president'], true);
        $orgId = ($isPrivileged && !empty($data['organization_id']))
            ? (int)$data['organization_id']
            : (int)($ctx['organization_id'] ?? 0);

        if ($orgId <= 0) {
            $this->json(['success' => false, 'error' => 'No organization associated with this request.'], 403);
            return;
        }

        $repUserId = !empty($data['representative_user_id'])
            ? (int)$data['representative_user_id']
            : (!empty($ctx['user_id']) ? (int)$ctx['user_id'] : null);

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $method = $ctx['auth_method'] === 'org_key' ? 'common_hash' : ($isPrivileged && !empty($data['organization_id']) ? 'admin_rollcall' : 'self_login');

        try {
            $meetingModel = new Meeting($this->app->getDb(), $this->app->getAudit());
            $meetingModel->setPresence($meetingId, $orgId, $repUserId, $method, $ctx['user_id'] ?? null, $ip);
            $quorum = $this->quorumService->getQuorumStatus($meetingId);
            $this->json(['success' => true, 'quorum' => $quorum]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * GET /api/quorum?meeting_id=...
     */
    public function quorum(): void
    {
        $meetingId = (int)($_GET['meeting_id'] ?? 0);
        if ($meetingId <= 0) {
            $this->json(['success' => false, 'error' => 'Missing meeting_id parameter.'], 400);
            return;
        }

        try {
            $status = $this->quorumService->getQuorumStatus($meetingId);
            $this->json(['success' => true, 'quorum' => $status]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 404);
        }
    }

    /**
     * GET /api/voting-status?proposal_id=...
     */
    public function votingStatus(): void
    {
        $proposalId = (int)($_GET['proposal_id'] ?? 0);
        if ($proposalId <= 0) {
            $this->json(['success' => false, 'error' => 'Missing proposal_id parameter.'], 400);
            return;
        }

        try {
            $monitor = $this->votingService->getLiveMonitorStatus($proposalId);
            $this->json(['success' => true, 'monitor' => $monitor]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 404);
        }
    }

    /**
     * GET /api/results?proposal_id=... — Retrieve certified unsealed results after closure
     */
    public function results(): void
    {
        $proposalId = (int)($_GET['proposal_id'] ?? 0);
        if ($proposalId <= 0) {
            $this->json(['success' => false, 'error' => 'Missing proposal_id parameter.'], 400);
            return;
        }

        $res = $this->votingService->getResults($proposalId, false);
        if (!$res) {
            $this->json(['success' => false, 'error' => 'Results are sealed until voting closes or proposal not found.'], 403);
            return;
        }

        $this->json(['success' => true, 'results' => $res]);
    }

    /**
     * POST /api/vote (Idempotent Voting API)
     * Authorizes via Bearer token, Session, or X-Organization-Key header
     */
    public function castVote(): void
    {
        $authContext = $this->resolveApiVoterContext(false);
        if (!$authContext) {
            $this->json(['success' => false, 'error' => 'Unauthorized. Valid session, Bearer token, or X-Organization-Key header required.'], 401);
            return;
        }

        $data = $this->readJsonBody();
        $proposalId = (int)($data['proposal_id'] ?? 0);
        $optionId = (int)($data['option_id'] ?? 0);
        $idempotencyKey = $data['idempotency_key'] ?? ($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null);

        if ($proposalId <= 0 || $optionId <= 0) {
            $this->json(['success' => false, 'error' => 'Invalid proposal_id or option_id.'], 400);
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'API';

        try {
            $res = $this->votingService->castVote(
                $proposalId,
                (int)$authContext['organization_id'],
                (int)$authContext['user_id'],
                $optionId,
                $idempotencyKey,
                $ip,
                $ua
            );
            $this->json(['success' => true, 'data' => $res]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 422);
        }
    }

    private function resolveApiVoterContext(bool $allowOrgless): ?array
    {
        // 1. Check Authorization: Bearer <token>
        $bearer = $this->getBearerToken();
        if ($bearer !== null) {
            $user = $this->app->getAuth()->authenticateApiToken($bearer);
            if ($user && ($allowOrgless || !empty($user['organization_id']))) {
                return [
                    'organization_id' => !empty($user['organization_id']) ? (int)$user['organization_id'] : null,
                    'organization_name' => $user['organization_name'] ?? null,
                    'user_id' => (int)$user['id'],
                    'name' => "{$user['name']} {$user['surname']}",
                    'email' => $user['email'],
                    'system_role' => $user['system_role'],
                    'auth_method' => 'bearer'
                ];
            }
        }

        // 2. Check active user session
        $user = $this->app->getAuth()->user();
        if ($user && ($allowOrgless || !empty($user['organization_id']))) {
            return [
                'organization_id' => !empty($user['organization_id']) ? (int)$user['organization_id'] : null,
                'organization_name' => $user['organization_name'] ?? null,
                'user_id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'system_role' => $user['system_role'],
                'auth_method' => 'session'
            ];
        }

        // 3. Check active organization session
        if (isset($_SESSION['convota_org_auth'])) {
            $orgId = (int)$_SESSION['convota_org_auth']['organization_id'];
            $rep = $this->app->getDb()->fetch("
                SELECT id, name, surname, email FROM users WHERE organization_id = ? AND is_primary = 1 AND is_active = 1
            ", [$orgId]);

            if ($rep) {
                return [
                    'organization_id' => $orgId,
                    'organization_name' => $_SESSION['convota_org_auth']['organization_name'] ?? null,
                    'user_id' => (int)$rep['id'],
                    'name' => "{$rep['name']} {$rep['surname']}",
                    'email' => $rep['email'],
                    'system_role' => 'member',
                    'auth_method' => 'org_session'
                ];
            }
        }

        // 4. Check X-Organization-Key header
        $orgKey = $_SERVER['HTTP_X_ORGANIZATION_KEY'] ?? null;
        if (!empty($orgKey)) {
            $org = $this->app->getDb()->fetch("
                SELECT id, name, status, hash_auth_enabled FROM organizations WHERE common_hash = ?
            ", [$orgKey]);

            if ($org && $org['status'] === 'active' && (int)$org['hash_auth_enabled']) {
                $orgId = (int)$org['id'];
                $rep = $this->app->getDb()->fetch("
                    SELECT id, name, surname, email FROM users WHERE organization_id = ? AND is_primary = 1 AND is_active = 1
                ", [$orgId]);

                if ($rep) {
                    return [
                        'organization_id' => $orgId,
                        'organization_name' => $org['name'],
                        'user_id' => (int)$rep['id'],
                        'name' => "{$rep['name']} {$rep['surname']}",
                        'email' => $rep['email'],
                        'system_role' => 'member',
                        'auth_method' => 'org_key'
                    ];
                }
            }
        }

        return null;
    }
}
