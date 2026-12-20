<?php
declare(strict_types=1);

namespace Convota\Models;

use Convota\Database\Database;
use Convota\Services\AuditService;
use Convota\Services\MailerService;
use Convota\Security\Validator;
use InvalidArgumentException;
use RuntimeException;

/**
 * Proxy Authorization / Delegation of Representation Model
 *
 * Allows a member (or the President / Admin-Secretary on receipt of a signed authorization)
 * to authorize either another member or an external email address to act and vote on behalf
 * of an organization for a specific meeting or date range.
 *
 * Key invariants:
 * - Single-hop only (a proxy holder cannot re-delegate a vote received by proxy).
 * - Circular delegations (A <-> B) for overlapping scopes are rejected.
 * - One active proxy per grantor organization per meeting / overlapping date range.
 * - External email proxies authenticate with a SHA-256 hashed CSPRNG token (never stored raw).
 * - Voting weight of received proxies is added to the proxy holder's vote weight.
 */
class ProxyAuthorization
{
    private Database $db;
    private AuditService $audit;
    private MailerService $mailer;

    public function __construct(Database $db, ?AuditService $audit = null, ?MailerService $mailer = null)
    {
        $this->db = $db;
        $this->audit = $audit ?? new AuditService($db);
        $this->mailer = $mailer ?? new MailerService(null, $this->audit);
        $this->mailer->setAudit($this->audit);
    }

    /**
     * Create a new proxy authorization
     *
     * @return array{id: int, proxy_token: ?string, proxy_login_url: ?string, grantor_org: array, record: array}
     */
    public function create(
        array $data,
        ?int $actorUserId = null,
        string $source = 'member_self',
        ?string $ip = null,
        ?string $ua = null,
        string $baseUrl = ''
    ): array {
        $grantorOrgId = (int)($data['grantor_organization_id'] ?? 0);
        if ($grantorOrgId <= 0) {
            throw new InvalidArgumentException('Απαιτείται επιλογή φορέα που δίνει την εξουσιοδότηση.');
        }

        $grantorOrg = $this->db->fetch("SELECT * FROM organizations WHERE id = ? AND status = 'active'", [$grantorOrgId]);
        if (!$grantorOrg) {
            throw new RuntimeException('Ο φορέας δεν βρέθηκε ή δεν είναι ενεργός.');
        }

        $grantorUserId = !empty($data['grantor_user_id']) ? (int)$data['grantor_user_id'] : null;
        if ($grantorUserId !== null) {
            $gu = $this->db->fetch("SELECT id, organization_id FROM users WHERE id = ? AND is_active = 1", [$grantorUserId]);
            if (!$gu || (int)$gu['organization_id'] !== $grantorOrgId) {
                $grantorUserId = null;
            }
        }
        if ($grantorUserId === null) {
            $primary = $this->db->fetch(
                "SELECT id FROM users WHERE organization_id = ? AND is_primary = 1 AND is_active = 1 LIMIT 1",
                [$grantorOrgId]
            );
            $grantorUserId = $primary ? (int)$primary['id'] : null;
        }

        $validSources = ['member_self', 'president', 'admin_secretary'];
        if (!in_array($source, $validSources, true)) {
            $source = 'member_self';
        }

        $proxyType = $data['proxy_type'] ?? 'member';
        if (!in_array($proxyType, ['member', 'email'], true)) {
            throw new InvalidArgumentException('Μη έγκυρος τύπος εξουσιοδότησης.');
        }

        $scopeType = $data['scope_type'] ?? 'meeting';
        if (!in_array($scopeType, ['meeting', 'date_range'], true)) {
            throw new InvalidArgumentException('Μη έγκυρη διάρκεια ισχύος εξουσιοδότησης.');
        }

        $meetingId = null;
        $validFrom = null;
        $validUntil = null;
        $scopeDescription = '';

        if ($scopeType === 'meeting') {
            $meetingId = (int)($data['meeting_id'] ?? 0);
            if ($meetingId <= 0) {
                throw new InvalidArgumentException('Παρακαλώ επιλέξτε σε ποια συνεδρίαση ισχύει η εξουσιοδότηση.');
            }
            $meeting = $this->db->fetch("SELECT * FROM meetings WHERE id = ?", [$meetingId]);
            if (!$meeting) {
                throw new RuntimeException('Η επιλεγμένη συνεδρίαση δεν βρέθηκε.');
            }
            $scopeDescription = "Συνεδρίαση: {$meeting['title']} (" . substr((string)$meeting['scheduled_at'], 0, 10) . ")";
        } else {
            $validFrom = trim((string)($data['valid_from'] ?? ''));
            $validUntil = trim((string)($data['valid_until'] ?? ''));
            if (!$this->isValidDate($validFrom) || !$this->isValidDate($validUntil)) {
                throw new InvalidArgumentException('Παρακαλώ δώστε έγκυρες ημερομηνίες έναρξης και λήξης (ΕΕΕΕ-ΜΜ-ΗΗ).');
            }
            if ($validFrom > $validUntil) {
                throw new InvalidArgumentException('Η ημερομηνία έναρξης δεν μπορεί να είναι μεταγενέστερη της ημερομηνίας λήξης.');
            }
            $scopeDescription = "Χρονικό διάστημα: {$this->formatDateGr($validFrom)} έως {$this->formatDateGr($validUntil)}";
        }

        $proxyUserId = null;
        $proxyOrgId = null;
        $proxyEmail = null;
        $proxyName = null;
        $rawToken = null;
        $tokenHash = null;

        if ($proxyType === 'member') {
            $proxyUserId = (int)($data['proxy_user_id'] ?? 0);
            if ($proxyUserId <= 0) {
                throw new InvalidArgumentException('Παρακαλώ επιλέξτε το μέλος που θα λάβει την εξουσιοδότηση.');
            }
            $proxyUser = $this->db->fetch("
                SELECT u.*, o.name as organization_name, o.status as org_status
                FROM users u
                LEFT JOIN organizations o ON u.organization_id = o.id
                WHERE u.id = ? AND u.is_active = 1
            ", [$proxyUserId]);

            if (!$proxyUser || empty($proxyUser['organization_id']) || ($proxyUser['org_status'] ?? '') !== 'active') {
                throw new RuntimeException('Το επιλεγμένο μέλος δεν ανήκει σε ενεργό φορέα.');
            }

            $proxyOrgId = (int)$proxyUser['organization_id'];
            $proxyEmail = strtolower(trim((string)$proxyUser['email']));
            $proxyName = trim("{$proxyUser['name']} {$proxyUser['surname']}");

            // Check circular delegation: B cannot authorize A if A already has an active overlapping proxy to B
            if ($proxyOrgId !== $grantorOrgId && $this->hasCircularProxy($grantorOrgId, $proxyOrgId, $scopeType, $meetingId, $validFrom, $validUntil)) {
                throw new RuntimeException("Δεν επιτρέπεται κυκλική εξουσιοδότηση: ο φορέας «{$proxyUser['organization_name']}» έχει ήδη εξουσιοδοτήσει τον δικό σας φορέα για το ίδιο διάστημα/συνεδρίαση.");
            }
        } else {
            $proxyEmail = strtolower(trim((string)($data['proxy_email'] ?? '')));
            $proxyName = Validator::sanitizeText((string)($data['proxy_name'] ?? ''), 150);

            if (!filter_var($proxyEmail, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Παρακαλώ εισάγετε μια έγκυρη διεύθυνση email για τον εξουσιοδοτημένο εκπρόσωπο.');
            }
            if ($proxyName === '') {
                $proxyName = $proxyEmail;
            }

            // Generate cryptographically secure access token for external email proxy
            $rawToken = bin2hex(random_bytes(24));
            $tokenHash = hash('sha256', $rawToken);
        }

        // Prevent duplicate overlapping active proxy for the same grantor organization
        if ($this->hasConflictingActiveProxy($grantorOrgId, $scopeType, $meetingId, $validFrom, $validUntil)) {
            throw new RuntimeException('Υπάρχει ήδη ενεργή εξουσιοδότηση για αυτόν τον φορέα στη συγκεκριμένη συνεδρίαση ή σε επικαλυπτόμενο χρονικό διάστημα. Αποσύρετέ την πρώτα για να ορίσετε νέα.');
        }

        $referenceNote = !empty($data['reference_note'])
            ? Validator::sanitizeText((string)$data['reference_note'], 1000)
            : null;

        $this->db->execute("
            INSERT INTO proxy_authorizations (
                grantor_organization_id, grantor_user_id, proxy_type,
                proxy_user_id, proxy_organization_id, proxy_email, proxy_name, proxy_token_hash,
                scope_type, meeting_id, valid_from, valid_until,
                status, authorization_source, reference_note, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?)
        ", [
            $grantorOrgId,
            $grantorUserId,
            $proxyType,
            $proxyUserId,
            $proxyOrgId,
            $proxyEmail,
            $proxyName,
            $tokenHash,
            $scopeType,
            $meetingId,
            $validFrom,
            $validUntil,
            $source,
            $referenceNote,
            $actorUserId
        ]);

        $id = (int)$this->db->lastInsertId();

        $this->audit->log('proxy_created', $actorUserId, $grantorOrgId, [
            'proxy_id' => $id,
            'proxy_type' => $proxyType,
            'proxy_user_id' => $proxyUserId,
            'proxy_organization_id' => $proxyOrgId,
            'proxy_name' => $proxyName,
            'scope_type' => $scopeType,
            'meeting_id' => $meetingId,
            'valid_from' => $validFrom,
            'valid_until' => $validUntil,
            'authorization_source' => $source,
            'reference_note' => $referenceNote
        ], $ip, $ua);

        $proxyLoginUrl = $rawToken !== null
            ? $this->mailer->buildFullUrl('/proxy-login?token=' . urlencode($rawToken), $baseUrl)
            : null;

        // Dispatch notification emails to grantor organization AND proxy holder
        $grantorMembers = $this->db->fetchAll(
            "SELECT email FROM users WHERE organization_id = ? AND is_active = 1",
            [$grantorOrgId]
        );
        $grantorEmails = array_unique(array_filter(array_column($grantorMembers, 'email')));

        $this->mailer->sendProxyCreatedAlert(
            $grantorEmails,
            $proxyEmail,
            $grantorOrg['name'],
            $proxyName,
            $scopeDescription,
            $source,
            $referenceNote,
            $proxyLoginUrl,
            $actorUserId,
            $grantorOrgId,
            $baseUrl
        );

        return [
            'id' => $id,
            'proxy_token' => $rawToken,
            'proxy_login_url' => $proxyLoginUrl,
            'grantor_org' => $grantorOrg,
            'record' => $this->getById($id)
        ];
    }

    /**
     * Revoke an active proxy authorization
     */
    public function revoke(int $id, ?int $actorUserId = null, ?string $reason = null, ?string $ip = null, ?string $ua = null): bool
    {
        $proxy = $this->getById($id);
        if (!$proxy) {
            throw new RuntimeException('Η εξουσιοδότηση δεν βρέθηκε.');
        }
        if ($proxy['status'] !== 'active') {
            return true;
        }

        $cleanReason = !empty($reason) ? Validator::sanitizeText($reason, 500) : null;

        $this->db->execute("
            UPDATE proxy_authorizations
            SET status = 'revoked', revoked_by = ?, revoked_at = CURRENT_TIMESTAMP, revoke_reason = ?
            WHERE id = ?
        ", [$actorUserId, $cleanReason, $id]);

        $this->audit->log('proxy_revoked', $actorUserId, (int)$proxy['grantor_organization_id'], [
            'proxy_id' => $id,
            'proxy_name' => $proxy['proxy_name'],
            'revoke_reason' => $cleanReason
        ], $ip, $ua);

        $grantorMembers = $this->db->fetchAll(
            "SELECT email FROM users WHERE organization_id = ? AND is_active = 1",
            [(int)$proxy['grantor_organization_id']]
        );
        $grantorEmails = array_unique(array_filter(array_column($grantorMembers, 'email')));

        $scopeDescription = $proxy['scope_type'] === 'meeting'
            ? ('Συνεδρίαση: ' . ($proxy['meeting_title'] ?? '#' . $proxy['meeting_id']))
            : ('Χρονικό διάστημα: ' . $this->formatDateGr((string)$proxy['valid_from']) . ' έως ' . $this->formatDateGr((string)$proxy['valid_until']));

        $this->mailer->sendProxyRevokedAlert(
            $grantorEmails,
            (string)($proxy['proxy_email'] ?? ''),
            (string)$proxy['grantor_org_name'],
            (string)$proxy['proxy_name'],
            $scopeDescription,
            $cleanReason,
            $actorUserId,
            (int)$proxy['grantor_organization_id']
        );

        return true;
    }

    /**
     * Fetch a proxy authorization with joined metadata
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetch("
            SELECT pa.*,
                   go.name as grantor_org_name, go.short_name as grantor_org_short, go.voting_weight as grantor_voting_weight, go.is_observer as grantor_is_observer,
                   gu.name || ' ' || gu.surname as grantor_user_name, gu.email as grantor_user_email,
                   po.name as proxy_org_name, po.short_name as proxy_org_short,
                   pu.name || ' ' || pu.surname as proxy_user_full_name,
                   m.title as meeting_title, m.scheduled_at as meeting_scheduled_at, m.status as meeting_status,
                   cu.name || ' ' || cu.surname as created_by_name,
                   ru.name || ' ' || ru.surname as revoked_by_name
            FROM proxy_authorizations pa
            JOIN organizations go ON pa.grantor_organization_id = go.id
            LEFT JOIN users gu ON pa.grantor_user_id = gu.id
            LEFT JOIN organizations po ON pa.proxy_organization_id = po.id
            LEFT JOIN users pu ON pa.proxy_user_id = pu.id
            LEFT JOIN meetings m ON pa.meeting_id = m.id
            LEFT JOIN users cu ON pa.created_by = cu.id
            LEFT JOIN users ru ON pa.revoked_by = ru.id
            WHERE pa.id = ?
        ", [$id]);
    }

    /**
     * Authenticate an external email proxy holder using the raw access token
     */
    public function authenticateByToken(string $rawToken, string $ip = '127.0.0.1'): array
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '' || strlen($rawToken) < 16) {
            return ['success' => false, 'error' => 'Μη έγκυρος σύνδεσμος εξουσιοδότησης.'];
        }

        // Rate limit token brute-force attempts
        $rlKey = 'proxy_token:' . md5($ip);
        $now = time();
        $rl = $this->db->fetch("SELECT attempts, last_attempt_at FROM rate_limits WHERE key = ?", [$rlKey]);
        if ($rl && ($now - (int)$rl['last_attempt_at'] <= 900) && (int)$rl['attempts'] >= 5) {
            return ['success' => false, 'error' => 'Πάρα πολλές αποτυχημένες προσπάθειες. Δοκιμάστε ξανά σε 15 λεπτά.'];
        }

        $tokenHash = hash('sha256', $rawToken);
        $proxy = $this->db->fetch("
            SELECT pa.*, go.name as grantor_org_name, go.voting_weight as grantor_voting_weight, go.is_observer as grantor_is_observer,
                   m.title as meeting_title, m.scheduled_at as meeting_scheduled_at
            FROM proxy_authorizations pa
            JOIN organizations go ON pa.grantor_organization_id = go.id
            LEFT JOIN meetings m ON pa.meeting_id = m.id
            WHERE pa.proxy_token_hash = ? AND pa.proxy_type = 'email'
        ", [$tokenHash]);

        if (!$proxy || $proxy['status'] !== 'active') {
            $this->db->execute("
                INSERT INTO rate_limits (key, attempts, last_attempt_at) VALUES (?, 1, ?)
                ON CONFLICT(key) DO UPDATE SET attempts = attempts + 1, last_attempt_at = excluded.last_attempt_at
            ", [$rlKey, $now]);
            return ['success' => false, 'error' => 'Η εξουσιοδότηση δεν βρέθηκε ή έχει αποσυρθεί.'];
        }

        // Check date validity if date_range
        if ($proxy['scope_type'] === 'date_range') {
            $today = gmdate('Y-m-d');
            if ($today > $proxy['valid_until']) {
                return ['success' => false, 'error' => 'Η χρονική ισχύς αυτής της εξουσιοδότησης έχει λήξει.'];
            }
        }

        $this->db->execute("DELETE FROM rate_limits WHERE key = ?", [$rlKey]);

        $this->audit->log('proxy_token_login', null, (int)$proxy['grantor_organization_id'], [
            'proxy_id' => (int)$proxy['id'],
            'proxy_name' => $proxy['proxy_name']
        ], $ip);

        return ['success' => true, 'proxy' => $proxy];
    }

    /**
     * Resolve reference date (YYYY-MM-DD) for a meeting or proposal
     */
    public function resolveReferenceDate(?int $meetingId = null): string
    {
        if ($meetingId !== null && $meetingId > 0) {
            $m = $this->db->fetch("SELECT scheduled_at FROM meetings WHERE id = ?", [$meetingId]);
            if ($m && !empty($m['scheduled_at'])) {
                return substr((string)$m['scheduled_at'], 0, 10);
            }
        }
        return gmdate('Y-m-d');
    }

    /**
     * Check if a proxy authorization row applies to a given meeting / reference date
     */
    public static function matchesScope(array $proxy, ?int $meetingId, string $refDate): bool
    {
        if (($proxy['status'] ?? '') !== 'active') {
            return false;
        }
        if ($proxy['scope_type'] === 'meeting') {
            return $meetingId !== null && $meetingId > 0 && (int)$proxy['meeting_id'] === $meetingId;
        }
        // date_range
        $from = (string)($proxy['valid_from'] ?? '');
        $until = (string)($proxy['valid_until'] ?? '');
        return $from !== '' && $until !== '' && $refDate >= $from && $refDate <= $until;
    }

    /**
     * Return active incoming proxy authorizations held by a given organization
     * from OTHER eligible organizations (excluding same-org internal designations).
     */
    public function getActiveIncomingProxiesForOrg(
        int $holderOrgId,
        ?int $meetingId = null,
        ?string $refDate = null,
        ?int $proposalId = null
    ): array {
        $refDate = $refDate ?? $this->resolveReferenceDate($meetingId);

        $rows = $this->db->fetchAll("
            SELECT pa.*,
                   go.name as grantor_org_name, go.short_name as grantor_org_short,
                   go.voting_weight as grantor_voting_weight, go.is_observer as grantor_is_observer,
                   gu.name || ' ' || gu.surname as grantor_user_name, gu.email as grantor_user_email,
                   m.title as meeting_title
            FROM proxy_authorizations pa
            JOIN organizations go ON pa.grantor_organization_id = go.id
            LEFT JOIN users gu ON pa.grantor_user_id = gu.id
            LEFT JOIN meetings m ON pa.meeting_id = m.id
            WHERE pa.status = 'active'
              AND pa.proxy_type = 'member'
              AND pa.proxy_organization_id = ?
              AND pa.grantor_organization_id != ?
              AND go.status = 'active'
              AND go.is_observer = 0
            ORDER BY pa.id ASC
        ", [$holderOrgId, $holderOrgId]);

        $matched = [];
        foreach ($rows as $row) {
            if (!self::matchesScope($row, $meetingId, $refDate)) {
                continue;
            }
            if ($proposalId !== null && $proposalId > 0) {
                $alreadyVoted = $this->db->fetch(
                    "SELECT id FROM vote_participation WHERE proposal_id = ? AND organization_id = ?",
                    [$proposalId, (int)$row['grantor_organization_id']]
                );
                if ($alreadyVoted) {
                    continue;
                }
            }
            $matched[] = $row;
        }

        return $matched;
    }

    /**
     * Get the active outgoing proxy authorization for a grantor organization (if any)
     */
    public function getActiveOutgoingProxyForOrg(int $grantorOrgId, ?int $meetingId = null, ?string $refDate = null): ?array
    {
        $refDate = $refDate ?? $this->resolveReferenceDate($meetingId);
        $rows = $this->db->fetchAll("
            SELECT pa.*,
                   po.name as proxy_org_name,
                   m.title as meeting_title
            FROM proxy_authorizations pa
            LEFT JOIN organizations po ON pa.proxy_organization_id = po.id
            LEFT JOIN meetings m ON pa.meeting_id = m.id
            WHERE pa.status = 'active'
              AND pa.grantor_organization_id = ?
            ORDER BY pa.id DESC
        ", [$grantorOrgId]);

        foreach ($rows as $row) {
            if (self::matchesScope($row, $meetingId, $refDate)) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Calculate effective vote weight for an organization (own + active incoming proxies)
     */
    public function getEffectiveWeightForOrg(int $orgId, ?int $meetingId = null, ?string $refDate = null, ?int $proposalId = null): array
    {
        $org = $this->db->fetch("SELECT voting_weight, is_observer FROM organizations WHERE id = ?", [$orgId]);
        $ownWeight = ($org && !(int)$org['is_observer']) ? (float)$org['voting_weight'] : 0.0;

        $incoming = $this->getActiveIncomingProxiesForOrg($orgId, $meetingId, $refDate, $proposalId);
        $proxyWeight = 0.0;
        foreach ($incoming as $p) {
            $proxyWeight += (float)$p['grantor_voting_weight'];
        }

        return [
            'own_weight' => $ownWeight,
            'proxy_weight' => $proxyWeight,
            'total_weight' => $ownWeight + $proxyWeight,
            'incoming_proxies' => $incoming
        ];
    }

    /**
     * Return all active proxies applicable to a given meeting (used by QuorumService)
     */
    public function getActiveProxiesForMeeting(int $meetingId): array
    {
        $refDate = $this->resolveReferenceDate($meetingId);
        $rows = $this->db->fetchAll("
            SELECT pa.*,
                   go.name as grantor_org_name, go.voting_weight as grantor_voting_weight, go.is_observer as grantor_is_observer,
                   po.name as proxy_org_name
            FROM proxy_authorizations pa
            JOIN organizations go ON pa.grantor_organization_id = go.id
            LEFT JOIN organizations po ON pa.proxy_organization_id = po.id
            WHERE pa.status = 'active' AND go.status = 'active'
            ORDER BY pa.id ASC
        ");

        $result = [];
        foreach ($rows as $row) {
            if (self::matchesScope($row, $meetingId, $refDate)) {
                $result[] = $row;
            }
        }
        return $result;
    }

    /**
     * List proxies visible to a user / organization / privileged role
     *
     * @return array{given: array, received: array, all: array}
     */
    public function listForContext(?int $userId, ?int $orgId, bool $isPrivileged, ?string $userEmail = null): array
    {
        $given = [];
        $received = [];
        $all = [];

        if ($orgId) {
            $given = $this->db->fetchAll("
                SELECT pa.*,
                       go.name as grantor_org_name, go.voting_weight as grantor_voting_weight,
                       po.name as proxy_org_name,
                       m.title as meeting_title, m.scheduled_at as meeting_scheduled_at,
                       cu.name || ' ' || cu.surname as created_by_name
                FROM proxy_authorizations pa
                JOIN organizations go ON pa.grantor_organization_id = go.id
                LEFT JOIN organizations po ON pa.proxy_organization_id = po.id
                LEFT JOIN meetings m ON pa.meeting_id = m.id
                LEFT JOIN users cu ON pa.created_by = cu.id
                WHERE pa.grantor_organization_id = ?
                ORDER BY pa.status = 'active' DESC, pa.id DESC
            ", [$orgId]);

            $params = [$orgId];
            $cond = "pa.proxy_organization_id = ?";
            if ($userId) {
                $cond .= " OR pa.proxy_user_id = ?";
                $params[] = $userId;
            }
            if ($userEmail) {
                $cond .= " OR (pa.proxy_type = 'email' AND LOWER(pa.proxy_email) = ?)";
                $params[] = strtolower(trim($userEmail));
            }

            $received = $this->db->fetchAll("
                SELECT pa.*,
                       go.name as grantor_org_name, go.voting_weight as grantor_voting_weight, go.is_observer as grantor_is_observer,
                       po.name as proxy_org_name,
                       m.title as meeting_title, m.scheduled_at as meeting_scheduled_at,
                       cu.name || ' ' || cu.surname as created_by_name
                FROM proxy_authorizations pa
                JOIN organizations go ON pa.grantor_organization_id = go.id
                LEFT JOIN organizations po ON pa.proxy_organization_id = po.id
                LEFT JOIN meetings m ON pa.meeting_id = m.id
                LEFT JOIN users cu ON pa.created_by = cu.id
                WHERE ({$cond})
                ORDER BY pa.status = 'active' DESC, pa.id DESC
            ", $params);
        }

        if ($isPrivileged) {
            $all = $this->db->fetchAll("
                SELECT pa.*,
                       go.name as grantor_org_name, go.voting_weight as grantor_voting_weight, go.is_observer as grantor_is_observer,
                       po.name as proxy_org_name,
                       m.title as meeting_title, m.scheduled_at as meeting_scheduled_at,
                       cu.name || ' ' || cu.surname as created_by_name,
                       gu.name || ' ' || gu.surname as grantor_user_name
                FROM proxy_authorizations pa
                JOIN organizations go ON pa.grantor_organization_id = go.id
                LEFT JOIN organizations po ON pa.proxy_organization_id = po.id
                LEFT JOIN meetings m ON pa.meeting_id = m.id
                LEFT JOIN users cu ON pa.created_by = cu.id
                LEFT JOIN users gu ON pa.grantor_user_id = gu.id
                ORDER BY pa.status = 'active' DESC, pa.id DESC
            ");
        }

        return [
            'given' => $given,
            'received' => $received,
            'all' => $all
        ];
    }

    private function hasConflictingActiveProxy(
        int $grantorOrgId,
        string $scopeType,
        ?int $meetingId,
        ?string $validFrom,
        ?string $validUntil
    ): bool {
        $existing = $this->db->fetchAll(
            "SELECT * FROM proxy_authorizations WHERE grantor_organization_id = ? AND status = 'active'",
            [$grantorOrgId]
        );

        foreach ($existing as $ex) {
            if ($this->scopesOverlap($ex, $scopeType, $meetingId, $validFrom, $validUntil)) {
                return true;
            }
        }
        return false;
    }

    private function hasCircularProxy(
        int $grantorOrgId,
        int $proxyOrgId,
        string $scopeType,
        ?int $meetingId,
        ?string $validFrom,
        ?string $validUntil
    ): bool {
        $existing = $this->db->fetchAll(
            "SELECT * FROM proxy_authorizations WHERE grantor_organization_id = ? AND proxy_organization_id = ? AND status = 'active'",
            [$proxyOrgId, $grantorOrgId]
        );

        foreach ($existing as $ex) {
            if ($this->scopesOverlap($ex, $scopeType, $meetingId, $validFrom, $validUntil)) {
                return true;
            }
        }
        return false;
    }

    private function scopesOverlap(array $ex, string $scopeType, ?int $meetingId, ?string $validFrom, ?string $validUntil): bool
    {
        if ($ex['scope_type'] === 'meeting' && $scopeType === 'meeting') {
            return (int)$ex['meeting_id'] === (int)$meetingId;
        }
        if ($ex['scope_type'] === 'date_range' && $scopeType === 'date_range') {
            return !($validUntil < $ex['valid_from'] || $validFrom > $ex['valid_until']);
        }
        if ($ex['scope_type'] === 'meeting' && $scopeType === 'date_range') {
            $mDate = $this->resolveReferenceDate((int)$ex['meeting_id']);
            return $mDate >= $validFrom && $mDate <= $validUntil;
        }
        if ($ex['scope_type'] === 'date_range' && $scopeType === 'meeting') {
            $mDate = $this->resolveReferenceDate((int)$meetingId);
            return $mDate >= $ex['valid_from'] && $mDate <= $ex['valid_until'];
        }
        return false;
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        return checkdate($m, $d, $y);
    }

    private function formatDateGr(string $isoDate): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $isoDate, $m)) {
            return "{$m[3]}/{$m[2]}/{$m[1]}";
        }
        return $isoDate;
    }
}
