<?php
declare(strict_types=1);

namespace Convota\Controllers;

use Convota\App;
use Convota\Models\Proposal;
use Convota\Models\Meeting;
use Convota\Models\ProxyAuthorization;
use Convota\Services\VotingService;

/**
 * Voter Ballot Casting & Receipt Verification Controller
 */
class VoteController
{
    private App $app;
    private Proposal $proposalModel;
    private VotingService $votingService;
    private ProxyAuthorization $proxyModel;

    public function __construct(App $app)
    {
        $this->app = $app;
        $db = $app->getDb();
        $audit = $app->getAudit();
        $mailer = $app->getMailer();
        $this->proposalModel = new Proposal($db, $audit, $mailer);
        $this->votingService = new VotingService($db, $audit, $mailer);
        $this->proxyModel = new ProxyAuthorization($db, $audit, $mailer);
    }

    /**
     * Display ballot casting form
     */
    public function ballot(): void
    {
        $proposalId = (int)($_GET['id'] ?? 0);
        $proposal = $this->proposalModel->getById($proposalId);
        if (!$proposal) {
            $this->app->renderError(404, 'Proposal not found.');
            return;
        }

        $user = $this->app->getAuth()->user();
        $orgAuth = $_SESSION['convota_org_auth'] ?? null;
        $proxyAuth = $_SESSION['convota_proxy_auth'] ?? null;

        $orgId = null;
        $userId = null;
        $userName = '';
        $isExternalProxy = false;
        $externalProxyRecord = null;

        if ($user) {
            $orgId = $user['organization_id'] ? (int)$user['organization_id'] : null;
            $userId = (int)$user['id'];
            $userName = $user['name'];
        } elseif ($orgAuth) {
            $orgId = (int)$orgAuth['organization_id'];
            $rep = $this->resolveDesignatedUserForOrg($orgId, $proposal['meeting_id'] ?? null);
            if ($rep) {
                $userId = (int)$rep['id'];
                $userName = "{$rep['name']} {$rep['surname']}";
            }
        } elseif ($proxyAuth) {
            $externalProxyRecord = $this->proxyModel->getById((int)$proxyAuth['proxy_id']);
            if (!$externalProxyRecord || $externalProxyRecord['status'] !== 'active') {
                $this->app->renderError(403, 'Η εξουσιοδότησή σας δεν είναι πλέον ενεργή.');
                return;
            }
            $orgId = (int)$externalProxyRecord['grantor_organization_id'];
            $userId = (int)($externalProxyRecord['grantor_user_id'] ?? 0);
            $userName = ($externalProxyRecord['proxy_name'] ?: $externalProxyRecord['proxy_email']) . ' (Εξουσιοδότηση)';
            $isExternalProxy = true;
        }

        if (!$orgId || (!$userId && !$isExternalProxy)) {
            $this->app->renderError(403, 'Πρέπει να συνδεθείτε με ενεργό φορέα για να ψηφίσετε.');
            return;
        }

        $org = $this->app->getDb()->fetch("SELECT * FROM organizations WHERE id = ?", [$orgId]);
        if (!$org || (int)$org['is_observer']) {
            $this->app->renderError(403, 'Οι παρατηρητές δεν έχουν δικαίωμα ψήφου.');
            return;
        }

        $meetingId = !empty($proposal['meeting_id']) ? (int)$proposal['meeting_id'] : null;
        $refDate = $this->proxyModel->resolveReferenceDate($meetingId);

        if ($isExternalProxy && !ProxyAuthorization::matchesScope($externalProxyRecord, $meetingId, $refDate)) {
            $this->app->renderError(403, 'Η εξουσιοδότησή σας δεν καλύπτει αυτή τη συνεδρίαση ή ημερομηνία.');
            return;
        }

        $alreadyVoted = $this->votingService->hasVoted($proposalId, $orgId);
        $participation = null;
        if ($alreadyVoted) {
            $participation = $this->app->getDb()->fetch("
                SELECT voter_name_snapshot, voted_at FROM vote_participation
                WHERE proposal_id = ? AND organization_id = ?
            ", [$proposalId, $orgId]);
        }

        $outgoingProxy = null;
        $effectiveWeight = [
            'own_weight' => (float)$org['voting_weight'],
            'proxy_weight' => 0.0,
            'total_weight' => (float)$org['voting_weight'],
            'incoming_proxies' => []
        ];

        if (!$isExternalProxy) {
            $out = $this->proxyModel->getActiveOutgoingProxyForOrg($orgId, $meetingId, $refDate);
            if ($out && ($out['proxy_type'] === 'email' || (int)$out['proxy_organization_id'] !== $orgId)) {
                $outgoingProxy = $out;
            }
            $effectiveWeight = $this->proxyModel->getEffectiveWeightForOrg($orgId, $meetingId, $refDate, $proposalId);
        }

        $idempotencyKey = $this->votingService->generateBallotNonce($proposalId, $orgId);

        $this->app->render('proposals/ballot', [
            'proposal' => $proposal,
            'org' => $org,
            'userId' => $userId,
            'userName' => $userName,
            'alreadyVoted' => $alreadyVoted,
            'participation' => $participation,
            'idempotencyKey' => $idempotencyKey,
            'isExternalProxy' => $isExternalProxy,
            'outgoingProxy' => $outgoingProxy,
            'effectiveWeight' => $effectiveWeight
        ]);
    }

    /**
     * Process vote casting submission
     * Enforces strict session identity resolution to eliminate IDOR and ballot hijacking.
     */
    public function castVote(): void
    {
        $proposalId = (int)($_POST['proposal_id'] ?? 0);
        $optionId = (int)($_POST['option_id'] ?? 0);
        $idempotencyKey = $_POST['idempotency_key'] ?? null;

        $proposal = $this->proposalModel->getById($proposalId);
        if (!$proposal) {
            $this->app->renderError(404, 'Proposal not found.');
            return;
        }

        // Strict server-side voter identity resolution: ignore any client-supplied org_id/user_id
        $user = $this->app->getAuth()->user();
        $orgAuth = $_SESSION['convota_org_auth'] ?? null;
        $proxyAuth = $_SESSION['convota_proxy_auth'] ?? null;

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Web';

        // External email proxy vote path
        if ($proxyAuth && !$user && !$orgAuth) {
            try {
                $res = $this->votingService->castExternalProxyVote(
                    $proposalId,
                    (int)$proxyAuth['proxy_id'],
                    $optionId,
                    $idempotencyKey,
                    $ip,
                    $ua
                );
                $this->app->render('proposals/vote_confirmation', [
                    'result' => $res,
                    'proposal' => $proposal
                ]);
                return;
            } catch (\Throwable $e) {
                $this->app->setFlash('danger', $e->getMessage());
                redirect("/proposals/vote?id={$proposalId}");
                return;
            }
        }

        $orgId = null;
        $userId = null;

        if ($user) {
            $orgId = $user['organization_id'] ? (int)$user['organization_id'] : null;
            $userId = (int)$user['id'];
        } elseif ($orgAuth) {
            $orgId = (int)$orgAuth['organization_id'];
            $rep = $this->resolveDesignatedUserForOrg($orgId, $proposal['meeting_id'] ?? null);
            if ($rep) {
                $userId = (int)$rep['id'];
            }
        }

        if (!$orgId || !$userId) {
            $this->app->renderError(403, 'Unauthorized voter identity. You must be authenticated as an active member organization to cast a ballot.');
            return;
        }

        $org = $this->app->getDb()->fetch("SELECT * FROM organizations WHERE id = ?", [$orgId]);
        if (!$org || $org['status'] !== 'active') {
            $this->app->renderError(403, 'Your organization is not active or suspended.');
            return;
        }
        if ((int)$org['is_observer']) {
            $this->app->renderError(403, 'Observer organizations do not have voting rights.');
            return;
        }

        try {
            $res = $this->votingService->castVote(
                $proposalId,
                $orgId,
                $userId,
                $optionId,
                $idempotencyKey,
                $ip,
                $ua
            );

            // Render confirmation screen
            $this->app->render('proposals/vote_confirmation', [
                'result' => $res,
                'proposal' => $proposal
            ]);
        } catch (\Throwable $e) {
            $this->app->setFlash('danger', $e->getMessage());
            redirect("/proposals/vote?id={$proposalId}");
        }
    }


    /**
     * Voter Self-Verification Tool (Receipt Hash lookup)
     */
    public function verifyReceipt(): void
    {
        $proposalId = (int)($_GET['proposal_id'] ?? ($_POST['proposal_id'] ?? 0));
        $receiptHash = trim($_GET['receipt_hash'] ?? ($_POST['receipt_hash'] ?? ''));

        $verificationResult = null;
        $proposal = null;

        if ($proposalId > 0 && !empty($receiptHash)) {
            $proposal = $this->proposalModel->getById($proposalId);
            $verificationResult = $this->votingService->verifyReceipt($proposalId, $receiptHash);
        }

        $allProposals = $this->proposalModel->getAll();

        $this->app->render('proposals/verify_receipt', [
            'proposalId' => $proposalId,
            'receiptHash' => $receiptHash,
            'proposal' => $proposal,
            'verificationResult' => $verificationResult,
            'allProposals' => $allProposals
        ]);
    }

    private function resolveDesignatedUserForOrg(int $orgId, ?int $meetingId): ?array
    {
        $db = $this->app->getDb();
        if ($meetingId) {
            $p = $db->fetch("
                SELECT u.* FROM meeting_presence mp
                JOIN users u ON mp.representative_user_id = u.id
                WHERE mp.meeting_id = ? AND mp.organization_id = ?
            ", [$meetingId, $orgId]);
            if ($p) return $p;
        }

        // Fallback to primary member
        return $db->fetch("
            SELECT * FROM users WHERE organization_id = ? AND is_primary = 1 AND is_active = 1
        ", [$orgId]);
    }
}
