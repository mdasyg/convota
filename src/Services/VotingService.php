<?php
declare(strict_types=1);

namespace Convota\Services;

use Convota\Database\Database;
use Convota\Models\ProxyAuthorization;
use Convota\Services\AuditService;
use Convota\Services\MailerService;
use InvalidArgumentException;
use RuntimeException;

/**
 * Robust Dual-Mode Voting Engine
 * Implements:
 * - Anti-Replay & Idempotent Voting API
 * - Cryptographically Decoupled Secret Ballots (Zero relational linkage)
 * - Open Roll-Call Ballots
 * - Proxy Authorization Weight Aggregation (own + all active received proxies)
 * - Immediate Email Notification to Original Grantors (including chosen option)
 * - Intra-organization member notification
 * - Sealed results during voting
 */
class VotingService
{
    private Database $db;
    private AuditService $audit;
    private MailerService $mailer;
    private ProxyAuthorization $proxyModel;

    public function __construct(Database $db, ?AuditService $audit = null, ?MailerService $mailer = null)
    {
        $this->db = $db;
        $this->audit = $audit ?? new AuditService($db);
        $this->mailer = $mailer ?? new MailerService(null, $this->audit);
        if ($this->audit !== null) {
            $this->mailer->setAudit($this->audit);
        }
        $this->proxyModel = new ProxyAuthorization($db, $this->audit, $this->mailer);
    }

    /**
     * Generate a cryptographically random ballot nonce / idempotency key
     */
    public function generateBallotNonce(int $proposalId, int $organizationId): string
    {
        return hash('sha256', "ballot_nonce_{$proposalId}_{$organizationId}_" . bin2hex(random_bytes(16)));
    }

    /**
     * Check if an organization has already cast a vote for a proposal
     */
    public function hasVoted(int $proposalId, int $organizationId): bool
    {
        $row = $this->db->fetch("
            SELECT id FROM vote_participation WHERE proposal_id = ? AND organization_id = ?
        ", [$proposalId, $organizationId]);

        return $row !== null;
    }

    /**
     * Cast vote on a proposal (Idempotent, Anti-Replay, and Proxy-Weight Aware)
     */
    public function castVote(
        int $proposalId,
        int $organizationId,
        int $userId,
        int $optionId,
        ?string $idempotencyKey = null,
        ?string $ip = null,
        ?string $ua = null
    ): array {
        // 1. Fetch Proposal
        $proposal = $this->db->fetch("SELECT * FROM proposals WHERE id = ?", [$proposalId]);
        if (!$proposal) {
            throw new RuntimeException("Proposal not found.");
        }

        // 2. State Machine Invariant: Voting strictly allowed ONLY in 'open' status
        if ($proposal['status'] !== 'open') {
            throw new RuntimeException("Voting is not currently active for this proposal (Status: {$proposal['status']}).");
        }

        // 3. If timing mode is scheduled, verify within [start_time, end_time]
        if ($proposal['timing_mode'] === 'scheduled') {
            $now = gmdate('Y-m-d H:i:s');
            if (!empty($proposal['start_time']) && $now < $proposal['start_time']) {
                throw new RuntimeException("Voting window has not opened yet. Starts at: {$proposal['start_time']}");
            }
            if (!empty($proposal['end_time']) && $now > $proposal['end_time']) {
                throw new RuntimeException("Voting window has expired at: {$proposal['end_time']}");
            }
        }

        // 4. Validate Organization Eligibility
        $org = $this->db->fetch("
            SELECT id, name, status, voting_weight, is_observer FROM organizations WHERE id = ?
        ", [$organizationId]);

        if (!$org || $org['status'] !== 'active') {
            throw new RuntimeException("Organization is not active.");
        }

        if ((int)$org['is_observer']) {
            throw new RuntimeException("Observer organizations do not have voting rights.");
        }

        $ownWeight = (float)$org['voting_weight'];
        if ($ownWeight <= 0.0) {
            throw new RuntimeException("Organization has zero voting weight.");
        }

        // 5. Validate User Representation
        $user = $this->db->fetch("
            SELECT id, name, surname, email, organization_id, is_active FROM users WHERE id = ?
        ", [$userId]);

        if (!$user || (int)$user['organization_id'] !== $organizationId || !(int)$user['is_active']) {
            throw new RuntimeException("Authenticated user is not an active representative of this organization.");
        }

        $voterFullName = "{$user['name']} {$user['surname']}";

        // 6. Validate Option
        $option = $this->db->fetch("
            SELECT id, option_text FROM proposal_options WHERE id = ? AND proposal_id = ?
        ", [$optionId, $proposalId]);

        if (!$option) {
            throw new InvalidArgumentException("Selected voting option does not belong to this proposal.");
        }

        $meetingId = !empty($proposal['meeting_id']) ? (int)$proposal['meeting_id'] : null;
        $refDate = $this->proxyModel->resolveReferenceDate($meetingId);

        // 6b. Check if this organization has an active outgoing proxy to ANOTHER org or external email
        $outgoingProxy = $this->proxyModel->getActiveOutgoingProxyForOrg($organizationId, $meetingId, $refDate);
        if ($outgoingProxy && (
            $outgoingProxy['proxy_type'] === 'email'
            || (int)$outgoingProxy['proxy_organization_id'] !== $organizationId
        )) {
            $holderLabel = $outgoingProxy['proxy_name'] ?: ($outgoingProxy['proxy_org_name'] ?? 'εκπρόσωπο');
            throw new RuntimeException("Έχετε ενεργή εξουσιοδότηση προς {$holderLabel}. Αποσύρετέ την από τις Εξουσιοδοτήσεις αν θέλετε να ψηφίσετε αυτοπροσώπως.");
        }

        // 7. Collect active incoming proxies from OTHER organizations (adds their weight to this vote!)
        $incomingProxies = $this->proxyModel->getActiveIncomingProxiesForOrg($organizationId, $meetingId, $refDate, $proposalId);
        $proxyWeight = 0.0;
        foreach ($incomingProxies as $p) {
            $proxyWeight += (float)$p['grantor_voting_weight'];
        }
        $totalWeight = $ownWeight + $proxyWeight;

        // 8. Atomic Concurrency Control with BEGIN IMMEDIATE TRANSACTION
        $this->db->beginTransactionImmediate();

        try {
            // Check for duplicate vote submission
            $existingParticipation = $this->db->fetch("
                SELECT id, cast_by_user_id, voter_name_snapshot, voted_at, idempotency_key
                FROM vote_participation
                WHERE proposal_id = ? AND organization_id = ?
            ", [$proposalId, $organizationId]);

            if ($existingParticipation) {
                if ($idempotencyKey !== null && $existingParticipation['idempotency_key'] === $idempotencyKey) {
                    $this->db->commit();
                    return [
                        'success' => true,
                        'idempotent_replay' => true,
                        'message' => 'Vote already recorded with this submission token.',
                        'voter_name' => $existingParticipation['voter_name_snapshot'],
                        'voted_at' => $existingParticipation['voted_at'],
                        'is_secret' => (bool)$proposal['is_secret']
                    ];
                }

                $this->db->rollBack();
                throw new RuntimeException("Your organization has already cast its vote for this proposal by {$existingParticipation['voter_name_snapshot']}.");
            }

            // Record Participation for primary voting organization
            $this->db->execute("
                INSERT INTO vote_participation (
                    proposal_id, organization_id, cast_by_user_id, voter_name_snapshot,
                    voter_ip, idempotency_key, via_proxy, proxy_authorization_id, voted_at
                ) VALUES (?, ?, ?, ?, ?, ?, 0, NULL, CURRENT_TIMESTAMP)
            ", [$proposalId, $organizationId, $userId, $voterFullName, $ip, $idempotencyKey]);

            // Record Participation for every represented (proxied) organization so they cannot double-vote
            $proxiedOrgsRecorded = [];
            foreach ($incomingProxies as $proxy) {
                $grantorOrgId = (int)$proxy['grantor_organization_id'];
                $snapshot = "{$voterFullName} (Εξουσιοδότηση από {$proxy['grantor_org_name']})";

                $this->db->execute("
                    INSERT INTO vote_participation (
                        proposal_id, organization_id, cast_by_user_id, voter_name_snapshot,
                        voter_ip, idempotency_key, via_proxy, proxy_authorization_id, voted_at
                    ) VALUES (?, ?, ?, ?, ?, NULL, 1, ?, CURRENT_TIMESTAMP)
                ", [$proposalId, $grantorOrgId, $userId, $snapshot, $ip, (int)$proxy['id']]);

                $proxiedOrgsRecorded[] = $proxy;
            }

            $receiptHash = null;

            if ((int)$proposal['is_secret']) {
                // ANONYMOUS DECOUPLED BALLOT
                // Single combined ballot carrying own weight + all received proxy weights
                $secretNonce = bin2hex(random_bytes(16));
                $receiptHash = hash('sha256', "{$proposalId}:{$optionId}:{$secretNonce}");

                // Insert into anonymous_ballots with ZERO FK to voter or organization!
                $this->db->execute("
                    INSERT INTO anonymous_ballots (
                        proposal_id, option_id, vote_weight, receipt_hash, created_at
                    ) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
                ", [$proposalId, $optionId, $totalWeight, $receiptHash]);
            } else {
                // OPEN ROLL-CALL BALLOT
                $this->db->execute("
                    INSERT INTO open_ballots (
                        proposal_id, organization_id, option_id, representative_name,
                        vote_weight, created_at
                    ) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ", [$proposalId, $organizationId, $optionId, $voterFullName, $ownWeight]);

                foreach ($proxiedOrgsRecorded as $proxy) {
                    $proxyLabel = "{$voterFullName} (Εξουσιοδότηση — {$org['name']})";
                    $this->db->execute("
                        INSERT INTO open_ballots (
                            proposal_id, organization_id, option_id, representative_name,
                            vote_weight, created_at
                        ) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ", [$proposalId, (int)$proxy['grantor_organization_id'], $optionId, $proxyLabel, (float)$proxy['grantor_voting_weight']]);
                }
            }

            $this->audit->log('vote_cast', $userId, $organizationId, [
                'proposal_id' => $proposalId,
                'is_secret' => (bool)$proposal['is_secret'],
                'own_weight' => $ownWeight,
                'proxy_weight' => $proxyWeight,
                'vote_weight' => $totalWeight,
                'proxy_count' => count($proxiedOrgsRecorded)
            ], $ip, $ua);

            $this->db->commit();

            // 9. Intra-organization Member Notification for voter's own organization
            $this->notifyOrganizationMembers($organizationId, $org['name'], $proposal['title'], $voterFullName);

            // 10. Mandatory Proxy Grantor Participation Confirmations (A06.1: participation ONLY, never vote choice)
            $timestamp = gmdate('Y-m-d H:i:s');
            foreach ($proxiedOrgsRecorded as $proxy) {
                $this->notifyProxyGrantor(
                    (int)$proxy['grantor_organization_id'],
                    !empty($proxy['grantor_user_id']) ? (int)$proxy['grantor_user_id'] : null,
                    (string)$proxy['grantor_org_name'],
                    $voterFullName,
                    (string)$org['name'],
                    (string)$proposal['title'],
                    $timestamp,
                    (bool)$proposal['is_secret'],
                    $userId
                );
            }

            return [
                'success' => true,
                'idempotent_replay' => false,
                'message' => 'Your vote has been securely recorded.',
                'receipt_hash' => $receiptHash,
                'voter_name' => $voterFullName,
                'is_secret' => (bool)$proposal['is_secret'],
                'own_weight' => $ownWeight,
                'proxy_weight' => $proxyWeight,
                'total_weight' => $totalWeight,
                'proxy_count' => count($proxiedOrgsRecorded),
                'proxied_organizations' => array_column($proxiedOrgsRecorded, 'grantor_org_name')
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Cast vote as an external email proxy holder (authenticated via scoped proxy token)
     */
    public function castExternalProxyVote(
        int $proposalId,
        int $proxyAuthorizationId,
        int $optionId,
        ?string $idempotencyKey = null,
        ?string $ip = null,
        ?string $ua = null
    ): array {
        $proposal = $this->db->fetch("SELECT * FROM proposals WHERE id = ?", [$proposalId]);
        if (!$proposal) {
            throw new RuntimeException("Proposal not found.");
        }
        if ($proposal['status'] !== 'open') {
            throw new RuntimeException("Voting is not currently active for this proposal (Status: {$proposal['status']}).");
        }
        if ($proposal['timing_mode'] === 'scheduled') {
            $now = gmdate('Y-m-d H:i:s');
            if (!empty($proposal['start_time']) && $now < $proposal['start_time']) {
                throw new RuntimeException("Voting window has not opened yet. Starts at: {$proposal['start_time']}");
            }
            if (!empty($proposal['end_time']) && $now > $proposal['end_time']) {
                throw new RuntimeException("Voting window has expired at: {$proposal['end_time']}");
            }
        }

        $proxy = $this->proxyModel->getById($proxyAuthorizationId);
        if (!$proxy || $proxy['status'] !== 'active' || $proxy['proxy_type'] !== 'email') {
            throw new RuntimeException("Η εξουσιοδότηση δεν είναι πλέον ενεργή.");
        }

        $meetingId = !empty($proposal['meeting_id']) ? (int)$proposal['meeting_id'] : null;
        $refDate = $this->proxyModel->resolveReferenceDate($meetingId);
        if (!ProxyAuthorization::matchesScope($proxy, $meetingId, $refDate)) {
            throw new RuntimeException("Η εξουσιοδότηση δεν καλύπτει τη συγκεκριμένη συνεδρίαση ή ημερομηνία.");
        }

        $grantorOrgId = (int)$proxy['grantor_organization_id'];
        $org = $this->db->fetch("SELECT * FROM organizations WHERE id = ? AND status = 'active'", [$grantorOrgId]);
        if (!$org) {
            throw new RuntimeException("Ο εξουσιοδοτών φορέας δεν είναι ενεργός.");
        }
        if ((int)$org['is_observer']) {
            throw new RuntimeException("Observer organizations do not have voting rights.");
        }

        $voteWeight = (float)$org['voting_weight'];
        $option = $this->db->fetch("SELECT id, option_text FROM proposal_options WHERE id = ? AND proposal_id = ?", [$optionId, $proposalId]);
        if (!$option) {
            throw new InvalidArgumentException("Selected voting option does not belong to this proposal.");
        }

        // Resolve a valid users.id FK for vote_participation.cast_by_user_id
        $actingUserId = !empty($proxy['grantor_user_id']) ? (int)$proxy['grantor_user_id'] : 0;
        if ($actingUserId <= 0) {
            $primary = $this->db->fetch("SELECT id FROM users WHERE organization_id = ? AND is_active = 1 ORDER BY is_primary DESC, id ASC LIMIT 1", [$grantorOrgId]);
            $actingUserId = $primary ? (int)$primary['id'] : 1;
        }

        [$proxyHolderName, $proxyHolderOrgLabel] = $this->resolveExternalProxyHolder(
            (string)($proxy['proxy_name'] ?? ''),
            (string)($proxy['proxy_email'] ?? '')
        );
        $voterSnapshot = "{$proxyHolderName} ({$proxy['proxy_email']}) [Εξουσιοδότηση]";

        $this->db->beginTransactionImmediate();
        try {
            $existing = $this->db->fetch("
                SELECT id, voter_name_snapshot, voted_at, idempotency_key
                FROM vote_participation WHERE proposal_id = ? AND organization_id = ?
            ", [$proposalId, $grantorOrgId]);

            if ($existing) {
                if ($idempotencyKey !== null && $existing['idempotency_key'] === $idempotencyKey) {
                    $this->db->commit();
                    return [
                        'success' => true,
                        'idempotent_replay' => true,
                        'message' => 'Vote already recorded with this submission token.',
                        'voter_name' => $existing['voter_name_snapshot'],
                        'voted_at' => $existing['voted_at'],
                        'is_secret' => (bool)$proposal['is_secret']
                    ];
                }
                $this->db->rollBack();
                throw new RuntimeException("Your organization has already cast its vote for this proposal by {$existing['voter_name_snapshot']}.");
            }

            $this->db->execute("
                INSERT INTO vote_participation (
                    proposal_id, organization_id, cast_by_user_id, voter_name_snapshot,
                    voter_ip, idempotency_key, via_proxy, proxy_authorization_id, voted_at
                ) VALUES (?, ?, ?, ?, ?, ?, 1, ?, CURRENT_TIMESTAMP)
            ", [$proposalId, $grantorOrgId, $actingUserId, $voterSnapshot, $ip, $idempotencyKey, $proxyAuthorizationId]);

            $receiptHash = null;
            if ((int)$proposal['is_secret']) {
                $secretNonce = bin2hex(random_bytes(16));
                $receiptHash = hash('sha256', "{$proposalId}:{$optionId}:{$secretNonce}");
                $this->db->execute("
                    INSERT INTO anonymous_ballots (proposal_id, option_id, vote_weight, receipt_hash, created_at)
                    VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
                ", [$proposalId, $optionId, $voteWeight, $receiptHash]);
            } else {
                $this->db->execute("
                    INSERT INTO open_ballots (proposal_id, organization_id, option_id, representative_name, vote_weight, created_at)
                    VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ", [$proposalId, $grantorOrgId, $optionId, $voterSnapshot, $voteWeight]);
            }

            $this->audit->log('vote_cast_proxy_email', null, $grantorOrgId, [
                'proposal_id' => $proposalId,
                'proxy_id' => $proxyAuthorizationId,
                'is_secret' => (bool)$proposal['is_secret'],
                'vote_weight' => $voteWeight
            ], $ip, $ua);

            $this->db->commit();

            $timestamp = gmdate('Y-m-d H:i:s');
            $this->notifyProxyGrantor(
                $grantorOrgId,
                !empty($proxy['grantor_user_id']) ? (int)$proxy['grantor_user_id'] : null,
                (string)$org['name'],
                $proxyHolderName,
                $proxyHolderOrgLabel,
                (string)$proposal['title'],
                $timestamp,
                (bool)$proposal['is_secret'],
                null
            );

            return [
                'success' => true,
                'idempotent_replay' => false,
                'message' => 'Your vote has been securely recorded.',
                'receipt_hash' => $receiptHash,
                'voter_name' => $voterSnapshot,
                'is_secret' => (bool)$proposal['is_secret'],
                'own_weight' => 0.0,
                'proxy_weight' => $voteWeight,
                'total_weight' => $voteWeight,
                'proxy_count' => 1,
                'proxied_organizations' => [$org['name']]
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Dispatch email notification to all members of an organization upon vote cast
     */
    private function notifyOrganizationMembers(int $orgId, string $orgName, string $proposalTitle, string $voterName): void
    {
        $members = $this->db->fetchAll("
            SELECT email FROM users WHERE organization_id = ? AND is_active = 1
        ", [$orgId]);

        $emails = array_column($members, 'email');
        if (!empty($emails)) {
            $timestamp = gmdate('Y-m-d H:i:s');
            $this->mailer->sendVoteCastAlert($emails, $orgName, $proposalTitle, $voterName, $timestamp, null, $orgId);
        }
    }

    /**
     * Notify original grantor organization's active member(s) that their proxy participated.
     * By policy (A06.1), this notification confirms participation ONLY — NEVER the vote choice.
     */
    private function notifyProxyGrantor(
        int $grantorOrgId,
        ?int $grantorUserId,
        string $grantorOrgName,
        string $proxyHolderName,
        string $proxyHolderOrgName,
        string $proposalTitle,
        string $timestamp,
        bool $isSecret,
        ?int $actorUserId
    ): bool {
        $emails = [];
        if ($grantorUserId) {
            $gu = $this->db->fetch("SELECT email FROM users WHERE id = ? AND is_active = 1", [$grantorUserId]);
            if ($gu && !empty($gu['email'])) {
                $emails[] = $gu['email'];
            }
        }
        $members = $this->db->fetchAll("SELECT email FROM users WHERE organization_id = ? AND is_active = 1", [$grantorOrgId]);
        foreach ($members as $m) {
            if (!empty($m['email'])) {
                $emails[] = $m['email'];
            }
        }
        $emails = array_values(array_unique($emails));

        if (!empty($emails)) {
            return $this->mailer->sendProxyVoteCastAlert(
                $emails,
                $grantorOrgName,
                $proxyHolderName,
                $proxyHolderOrgName,
                $proposalTitle,
                $timestamp,
                $isSecret,
                $actorUserId,
                $grantorOrgId
            );
        }
        return true;
    }

    /**
     * Canonical display label for an external email proxy holder, shared between
     * initial confirmation and independent resend (no email appended when proxy_name is set).
     *
     * @return array{0: string, 1: string}
     */
    private function resolveExternalProxyHolder(string $proxyName, string $proxyEmail): array
    {
        $name = trim($proxyName);
        $holderName = $name !== '' ? $name : trim($proxyEmail);
        return [$holderName, 'Εξωτερικός Εξουσιοδοτημένος'];
    }

    /**
     * Independently resend a proxy participation confirmation email without touching any ballot table.
     * Safe under A06.1 & A09.1 because participation confirmations never contain the vote choice (A10.1).
     */
    public function resendProxyParticipationAlert(int $proposalId, int $grantorOrgId, ?int $actorUserId = null): bool
    {
        $row = $this->db->fetch("
            SELECT vp.voter_name_snapshot, vp.voted_at, vp.proxy_authorization_id,
                   p.title AS proposal_title, p.is_secret,
                   o.name AS grantor_org_name,
                   pa.grantor_user_id, pa.proxy_type, pa.proxy_name, pa.proxy_email,
                   pu.name AS proxy_user_name, pu.surname AS proxy_user_surname,
                   po.name AS proxy_org_name
            FROM vote_participation vp
            JOIN proposals p ON p.id = vp.proposal_id
            JOIN organizations o ON o.id = vp.organization_id
            LEFT JOIN proxy_authorizations pa ON pa.id = vp.proxy_authorization_id
            LEFT JOIN users pu ON pu.id = pa.proxy_user_id
            LEFT JOIN organizations po ON po.id = pu.organization_id
            WHERE vp.proposal_id = ? AND vp.organization_id = ? AND vp.via_proxy = 1
            LIMIT 1
        ", [$proposalId, $grantorOrgId]);

        if (!$row) {
            throw new RuntimeException("No recorded proxy participation found for this proposal and organization.");
        }

        $isExternal = (($row['proxy_type'] ?? '') === 'email');
        if ($isExternal) {
            [$holderName, $holderOrgName] = $this->resolveExternalProxyHolder(
                (string)($row['proxy_name'] ?? ''),
                (string)($row['proxy_email'] ?? '')
            );
        } else {
            $memberFullName = trim(((string)($row['proxy_user_name'] ?? '')) . ' ' . ((string)($row['proxy_user_surname'] ?? '')));
            $holderName = $memberFullName !== '' ? $memberFullName : (string)$row['voter_name_snapshot'];
            $holderOrgName = (string)($row['proxy_org_name'] ?? '');
        }

        return $this->notifyProxyGrantor(
            $grantorOrgId,
            !empty($row['grantor_user_id']) ? (int)$row['grantor_user_id'] : null,
            (string)$row['grantor_org_name'],
            $holderName,
            $holderOrgName,
            (string)$row['proposal_title'],
            (string)$row['voted_at'],
            (bool)$row['is_secret'],
            $actorUserId
        );
    }

    /**
     * Real-time voting status monitor (AJAX polling)
     * Strictly hides ballot selections to prevent bandwagon bias during voting!
     */
    public function getLiveMonitorStatus(int $proposalId): array
    {
        $proposal = $this->db->fetch("SELECT * FROM proposals WHERE id = ?", [$proposalId]);
        if (!$proposal) {
            throw new RuntimeException("Proposal not found.");
        }

        $totalEligible = (int)$this->db->fetchColumn("
            SELECT COUNT(*) FROM organizations WHERE status = 'active' AND is_observer = 0
        ");

        $totalVoted = (int)$this->db->fetchColumn("
            SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?
        ", [$proposalId]);

        $participationPct = $totalEligible > 0 ? round(($totalVoted / $totalEligible) * 100, 1) : 0.0;

        $orgs = $this->db->fetchAll("
            SELECT 
                o.id as organization_id,
                o.name as organization_name,
                o.short_name,
                o.voting_weight,
                o.is_president,
                vp.voted_at,
                vp.voter_name_snapshot,
                vp.via_proxy,
                CASE WHEN vp.id IS NOT NULL THEN 1 ELSE 0 END as has_voted
            FROM organizations o
            LEFT JOIN vote_participation vp ON vp.organization_id = o.id AND vp.proposal_id = ?
            WHERE o.status = 'active' AND o.is_observer = 0
            ORDER BY has_voted DESC, o.name ASC
        ", [$proposalId]);

        return [
            'proposal_id' => $proposalId,
            'title' => $proposal['title'],
            'status' => $proposal['status'],
            'timing_mode' => $proposal['timing_mode'],
            'start_time' => $proposal['start_time'],
            'end_time' => $proposal['end_time'],
            'total_eligible' => $totalEligible,
            'total_voted' => $totalVoted,
            'participation_percentage' => $participationPct,
            'organizations' => $orgs
        ];
    }

    /**
     * Tabulate and return verified proposal results
     * Strictly seals results until the vote is formally CLOSED or ARCHIVED.
     */
    public function getResults(int $proposalId, bool $forceAllow = false): ?array
    {
        $proposal = $this->db->fetch("SELECT * FROM proposals WHERE id = ?", [$proposalId]);
        if (!$proposal) {
            return null;
        }

        if (!$forceAllow && in_array($proposal['status'], ['draft', 'open', 'paused'], true)) {
            return null;
        }

        $options = $this->db->fetchAll("
            SELECT id, option_text, order_index FROM proposal_options
            WHERE proposal_id = ? ORDER BY order_index ASC, id ASC
        ", [$proposalId]);

        $isSecret = (bool)$proposal['is_secret'];
        $results = [];
        $totalWeight = 0.0;
        $totalBallots = 0;

        $table = $isSecret ? 'anonymous_ballots' : 'open_ballots';
        $tallies = $this->db->fetchAll("
            SELECT option_id, COUNT(*) as ballot_count, COALESCE(SUM(vote_weight), 0) as weight_sum
            FROM {$table}
            WHERE proposal_id = ?
            GROUP BY option_id
        ", [$proposalId]);

        $talliesByOption = [];
        foreach ($tallies as $t) {
            $talliesByOption[$t['option_id']] = [
                'count' => (int)$t['ballot_count'],
                'weight' => (float)$t['weight_sum']
            ];
            $totalBallots += (int)$t['ballot_count'];
            $totalWeight += (float)$t['weight_sum'];
        }

        foreach ($options as $opt) {
            $optId = (int)$opt['id'];
            $cnt = $talliesByOption[$optId]['count'] ?? 0;
            $wt = $talliesByOption[$optId]['weight'] ?? 0.0;
            $pct = $totalWeight > 0 ? round(($wt / $totalWeight) * 100, 1) : 0.0;

            $results[] = [
                'option_id' => $optId,
                'option_text' => $opt['option_text'],
                'vote_count' => $cnt,
                'total_weight' => $wt,
                'percentage' => $pct
            ];
        }

        $totalEligibleWeight = (float)$this->db->fetchColumn("
            SELECT COALESCE(SUM(voting_weight), 0) FROM organizations WHERE status = 'active' AND is_observer = 0
        ");

        $quorumAchieved = true;
        if ((int)$proposal['require_quorum']) {
            $requiredPct = (float)$proposal['quorum_percentage'];
            $actualTurnoutPct = $totalEligibleWeight > 0 ? ($totalWeight / $totalEligibleWeight) * 100 : 0.0;
            $quorumAchieved = $actualTurnoutPct >= $requiredPct;
        }

        $rollCall = [];
        $verificationReceipts = [];

        if (!$isSecret) {
            $rollCall = $this->db->fetchAll("
                SELECT ob.representative_name, ob.vote_weight, ob.created_at,
                       o.name as organization_name, o.short_name, po.option_text
                FROM open_ballots ob
                JOIN organizations o ON ob.organization_id = o.id
                JOIN proposal_options po ON ob.option_id = po.id
                WHERE ob.proposal_id = ?
                ORDER BY o.name ASC
            ", [$proposalId]);
        } else {
            $verificationReceipts = $this->db->fetchAll("
                SELECT ab.receipt_hash, po.option_text, ab.vote_weight, ab.created_at
                FROM anonymous_ballots ab
                JOIN proposal_options po ON ab.option_id = po.id
                WHERE ab.proposal_id = ?
                ORDER BY ab.id ASC
            ", [$proposalId]);
        }

        return [
            'proposal_id' => $proposalId,
            'title' => $proposal['title'],
            'voting_type' => $proposal['voting_type'],
            'is_secret' => $isSecret,
            'status' => $proposal['status'],
            'total_ballots' => $totalBallots,
            'total_weight' => $totalWeight,
            'total_eligible_weight' => $totalEligibleWeight,
            'quorum_achieved' => $quorumAchieved,
            'quorum_percentage_required' => (float)$proposal['quorum_percentage'],
            'majority_percentage_required' => (float)$proposal['majority_percentage'],
            'options' => $results,
            'roll_call' => $rollCall,
            'verification_receipts' => $verificationReceipts
        ];
    }

    /**
     * Voter verification tool: verify if a receipt hash was counted
     */
    public function verifyReceipt(int $proposalId, string $receiptHash): ?array
    {
        return $this->db->fetch("
            SELECT ab.receipt_hash, po.option_text, ab.vote_weight, ab.created_at
            FROM anonymous_ballots ab
            JOIN proposal_options po ON ab.option_id = po.id
            WHERE ab.proposal_id = ? AND ab.receipt_hash = ?
        ", [$proposalId, trim($receiptHash)]);
    }
}
