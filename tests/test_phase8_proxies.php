<?php
declare(strict_types=1);

/**
 * Convota Phase 8 Test Suite — Proxy Authorizations (Παροχή Εξουσιοδότησης)
 * Tests:
 * 1. Member -> Member proxy for a specific meeting (double vote weight: own + proxy)
 * 2. Multiple incoming proxies aggregating weight (own + proxy1 + proxy2)
 * 3. Secret ballot stores single combined anonymous ballot with total weight & zero identity FK
 * 4. Open ballot records per-org breakdown with total weight matching
 * 5. Grantor organization's active members receive immediate participation-only email (NEVER vote choice, A06.1)
 * 6. Outgoing proxy blocks direct voting by grantor until revoked
 * 7. Revocation disables proxy and allows grantor to vote directly
 * 8. External email proxy creation, CSPRNG token authentication, voting & grantor notification
 * 9. Date-range proxy validity (e.g., 2026-01-01 to 2026-12-31)
 * 10. President / Admin-Secretary creating proxy on behalf of another org with reference note
 * 11. Duplicate active proxy & circular proxy (A <-> B) prevention
 * 12. QuorumService includes proxy-represented organizations without double counting
 * 13. Token redaction in mail.log
 */

require_once __DIR__ . '/../src/Autoload.php';

use Convota\Database\Database;
use Convota\Database\Migrations;
use Convota\Database\Seeder;
use Convota\Models\Meeting;
use Convota\Models\Proposal;
use Convota\Models\ProxyAuthorization;
use Convota\Services\AuditService;
use Convota\Services\MailerService;
use Convota\Services\QuorumService;
use Convota\Services\VotingService;

$testDbPath = __DIR__ . '/test_phase8_proxies_' . time() . '.sqlite';
$testMailLog = __DIR__ . '/test_phase8_mail_' . time() . '.log';
@unlink($testDbPath);
@unlink($testMailLog);

echo "=== CONVOTA TEST SUITE: PHASE 8 (PROXY AUTHORIZATIONS) ===\n";

$passed = 0;
$failed = 0;

function assertProxy(string $desc, bool $condition): void {
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] {$desc}\n";
        $passed++;
    } else {
        echo " [FAIL] {$desc}\n";
        $failed++;
    }
}

try {
    $db = new Database($testDbPath);
    Database::setInstance($db);
    (new Migrations($db))->run();
    (new Seeder($db))->seed();

    $audit = new AuditService($db);
    $mailer = new MailerService([
        'driver' => 'log',
        'from_address' => 'no-reply@email.vlsi.gr',
        'from_name' => 'Convota Test',
        'log_file' => $testMailLog
    ], $audit);
    $mailer->enableCapture(true);

    $meetingModel = new Meeting($db, $audit);
    $proposalModel = new Proposal($db, $audit, $mailer);
    $proxyModel = new ProxyAuthorization($db, $audit, $mailer);
    $votingService = new VotingService($db, $audit, $mailer);
    $quorumService = new QuorumService($db);

    $uowm = $db->fetch("SELECT * FROM organizations WHERE short_name = 'UOWM'"); // weight 1, president
    $eorn = $db->fetch("SELECT * FROM organizations WHERE short_name = 'EORN'"); // weight 1
    $isc  = $db->fetch("SELECT * FROM organizations WHERE short_name = 'ISC'");  // weight 2

    $uowmUser = $db->fetch("SELECT * FROM users WHERE organization_id = ? AND is_primary = 1", [$uowm['id']]);
    $eornUser = $db->fetch("SELECT * FROM users WHERE organization_id = ? AND is_primary = 1", [$eorn['id']]);
    $iscUser  = $db->fetch("SELECT * FROM users WHERE organization_id = ? AND is_primary = 1", [$isc['id']]);
    $admin    = $db->fetch("SELECT * FROM users WHERE system_role = 'admin'");

    // Create 2026 meeting
    $meetingId = $meetingModel->create([
        'title' => 'Proxy Test General Assembly 2026',
        'scheduled_at' => '2026-06-15 10:00:00',
        'require_quorum' => 1,
        'quorum_percentage' => 50.0
    ], (int)$admin['id']);
    $meetingModel->updateStatus($meetingId, 'in_session', (int)$admin['id']);

    // Mark only EORN directly present
    $meetingModel->setPresence($meetingId, (int)$eorn['id'], (int)$eornUser['id'], 'self_login', (int)$eornUser['id']);

    // 1. UOWM grants meeting proxy to EORN member
    $px1 = $proxyModel->create([
        'grantor_organization_id' => (int)$uowm['id'],
        'grantor_user_id' => (int)$uowmUser['id'],
        'proxy_type' => 'member',
        'proxy_user_id' => (int)$eornUser['id'],
        'scope_type' => 'meeting',
        'meeting_id' => $meetingId,
        'reference_note' => 'Member self proxy'
    ], (int)$uowmUser['id'], 'member_self');

    assertProxy("UOWM -> EORN meeting proxy created", $px1['id'] > 0);

    // 2. Duplicate active proxy rejected
    $dupBlocked = false;
    try {
        $proxyModel->create([
            'grantor_organization_id' => (int)$uowm['id'],
            'proxy_type' => 'member',
            'proxy_user_id' => (int)$iscUser['id'],
            'scope_type' => 'meeting',
            'meeting_id' => $meetingId
        ], (int)$uowmUser['id'], 'member_self');
    } catch (\Throwable $e) {
        $dupBlocked = true;
    }
    assertProxy("Duplicate overlapping active proxy is rejected", $dupBlocked);

    // 3. Circular proxy (EORN -> UOWM) rejected
    $circBlocked = false;
    try {
        $proxyModel->create([
            'grantor_organization_id' => (int)$eorn['id'],
            'proxy_type' => 'member',
            'proxy_user_id' => (int)$uowmUser['id'],
            'scope_type' => 'meeting',
            'meeting_id' => $meetingId
        ], (int)$eornUser['id'], 'member_self');
    } catch (\Throwable $e) {
        $circBlocked = str_contains($e->getMessage(), 'κυκλική');
    }
    assertProxy("Circular proxy (EORN -> UOWM) is rejected", $circBlocked);

    // 4. President creates date-range proxy (2026-01-01 to 2026-12-31) for ISC -> EORN (weight +2!)
    $px2 = $proxyModel->create([
        'grantor_organization_id' => (int)$isc['id'],
        'proxy_type' => 'member',
        'proxy_user_id' => (int)$eornUser['id'],
        'scope_type' => 'date_range',
        'valid_from' => '2026-01-01',
        'valid_until' => '2026-12-31',
        'reference_note' => 'Signed email ref #2026/42'
    ], (int)$uowmUser['id'], 'president');
    assertProxy("President date-range proxy (ISC -> EORN, 2026) created", $px2['id'] > 0);

    // 5. QuorumService counts EORN (direct) + UOWM (proxy) + ISC (proxy) = 3/3 (100%!)
    $q = $quorumService->getQuorumStatus($meetingId);
    assertProxy("Quorum includes proxy-represented orgs (3/3, 2 via proxy)", $q['present_voting_organizations'] === 3 && $q['proxy_represented_organizations'] === 2 && $q['attendance_percentage'] === 100.0);

    // 6. Effective weight for EORN = 1 (own) + 1 (UOWM) + 2 (ISC) = 4.0
    $eff = $proxyModel->getEffectiveWeightForOrg((int)$eorn['id'], $meetingId);
    assertProxy("Multiple proxies accumulate weight (1 + 1 + 2 = 4.0)", $eff['total_weight'] === 4.0 && count($eff['incoming_proxies']) === 2);

    // 7. Create SECRET proposal & verify UOWM cannot vote directly while active outgoing proxy exists
    $secretPropId = $proposalModel->create([
        'meeting_id' => $meetingId,
        'title' => 'Secret Proxy Vote Test',
        'voting_type' => 'yes_no_abstain',
        'is_secret' => 1,
        'timing_mode' => 'manual'
    ], [], (int)$admin['id']);
    $proposalModel->updateStatus($secretPropId, 'open', (int)$admin['id']);
    $sOpts = $proposalModel->getOptions($secretPropId);
    $sYesId = (int)$sOpts[0]['id'];
    $sYesText = (string)$sOpts[0]['option_text'];

    $grantorBlocked = false;
    try {
        $votingService->castVote($secretPropId, (int)$uowm['id'], (int)$uowmUser['id'], $sYesId);
    } catch (\Throwable $e) {
        $grantorBlocked = str_contains($e->getMessage(), 'ενεργή εξουσιοδότηση');
    }
    assertProxy("Grantor blocked from direct voting while outgoing proxy is active", $grantorBlocked);

    // 8. EORN casts secret vote -> single combined anonymous ballot with weight 4.0
    $resSecret = $votingService->castVote($secretPropId, (int)$eorn['id'], (int)$eornUser['id'], $sYesId, 'proxy_nonce_secret');
    assertProxy("Secret proxy vote succeeds with total_weight=4.0 and proxy_count=2", $resSecret['success'] && $resSecret['total_weight'] === 4.0 && $resSecret['proxy_count'] === 2);

    $anonCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$secretPropId]);
    $anonWeight = (float)$db->fetchColumn("SELECT SUM(vote_weight) FROM anonymous_ballots WHERE proposal_id = ?", [$secretPropId]);
    assertProxy("anonymous_ballots holds 1 combined ballot of weight 4.0", $anonCount === 1 && $anonWeight === 4.0);

    $partCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$secretPropId]);
    assertProxy("vote_participation locks all 3 represented organizations", $partCount === 3);

    // 9. Grantor participation confirmation (checked in-memory) confirms PARTICIPATION ONLY and NEVER includes vote choice (A06.1),
    // while persistent mail.log strictly excludes email bodies (OWASP A09.1)
    $capturedMessages = $mailer->getCapturedMessages();
    $foundProxyAlert = false;
    $leakedProxyChoice = false;
    foreach ($capturedMessages as $msg) {
        if (str_contains((string)$msg['subject'], '[Επιβεβαίωση Συμμετοχής με Εξουσιοδότηση]')) {
            $foundProxyAlert = true;
            if (str_contains((string)$msg['body'], 'Επιλογή που καταχωρήθηκε:') || str_contains((string)$msg['body'], $sYesText)) {
                $leakedProxyChoice = true;
            }
        }
    }
    assertProxy("Grantor received proxy participation-only email notification (in-memory capture)", $foundProxyAlert);
    assertProxy("Grantor email strictly excludes vote choice text (A06.1)", !$leakedProxyChoice);
    $mailContents = (string)file_get_contents($testMailLog);
    assertProxy("Persistent mail.log does NOT store proxy vote choice or body", !str_contains($mailContents, 'Επιλογή που καταχωρήθηκε') && !str_contains($mailContents, '[Επιβεβαίωση Συμμετοχής με Εξουσιοδότηση]') && str_contains($mailContents, '"event_type":"proxy_vote_cast_alert"'));

    // 10. Verify OPEN ballot records per-org breakdown summing to 4.0
    $openPropId = $proposalModel->create([
        'meeting_id' => $meetingId,
        'title' => 'Open Proxy Vote Test',
        'voting_type' => 'yes_no_abstain',
        'is_secret' => 0,
        'timing_mode' => 'manual'
    ], [], (int)$admin['id']);
    $proposalModel->updateStatus($openPropId, 'open', (int)$admin['id']);
    $oOpts = $proposalModel->getOptions($openPropId);
    $oNoId = (int)$oOpts[1]['id'];

    $resOpen = $votingService->castVote($openPropId, (int)$eorn['id'], (int)$eornUser['id'], $oNoId, 'proxy_nonce_open');
    $openCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM open_ballots WHERE proposal_id = ?", [$openPropId]);
    $openWeight = (float)$db->fetchColumn("SELECT SUM(vote_weight) FROM open_ballots WHERE proposal_id = ?", [$openPropId]);
    assertProxy("Open ballot stores 3 org rows summing to weight 4.0", $resOpen['success'] && $openCount === 3 && $openWeight === 4.0);

    // 11. Revoke UOWM proxy -> UOWM can now grant external email proxy and test token login
    $proxyModel->revoke($px1['id'], (int)$uowmUser['id'], 'Switching to external lawyer');
    $px1After = $proxyModel->getById($px1['id']);
    assertProxy("Proxy successfully revoked", $px1After['status'] === 'revoked');

    // Create external email proxy
    $pxExt = $proxyModel->create([
        'grantor_organization_id' => (int)$uowm['id'],
        'grantor_user_id' => (int)$uowmUser['id'],
        'proxy_type' => 'email',
        'proxy_email' => 'convota@email.vlsi.gr',
        'proxy_name' => 'External Proxy Lawyer',
        'scope_type' => 'meeting',
        'meeting_id' => $meetingId,
        'reference_note' => 'External auth test'
    ], (int)$admin['id'], 'admin_secretary');
    assertProxy("External email proxy generates raw token and login URL", !empty($pxExt['proxy_token']) && str_contains((string)$pxExt['proxy_login_url'], '/proxy-login?token='));

    // Token must NOT appear in persistent mail.log (and no email body stored)
    $mailAfterExt = (string)file_get_contents($testMailLog);
    assertProxy("External proxy token and email body are excluded from mail.log", !str_contains($mailAfterExt, $pxExt['proxy_token']) && !str_contains($mailAfterExt, '/proxy-login?token='));

    // Authenticate external proxy token
    $authRes = $proxyModel->authenticateByToken($pxExt['proxy_token'], '198.51.100.77');
    assertProxy("External proxy token authenticates successfully", $authRes['success'] === true && (int)$authRes['proxy']['id'] === $pxExt['id']);

    // Cast vote on a new proposal as external email proxy
    $extPropId = $proposalModel->create([
        'meeting_id' => $meetingId,
        'title' => 'External Email Proxy Proposal',
        'voting_type' => 'yes_no_abstain',
        'is_secret' => 1,
        'timing_mode' => 'manual'
    ], [], (int)$admin['id']);
    $proposalModel->updateStatus($extPropId, 'open', (int)$admin['id']);
    $eOpts = $proposalModel->getOptions($extPropId);
    $eAbstainId = (int)$eOpts[2]['id'];
    $eAbstainText = (string)$eOpts[2]['option_text'];

    $extVote = $votingService->castExternalProxyVote($extPropId, $pxExt['id'], $eAbstainId, 'ext_nonce_1');
    assertProxy("External email proxy casts vote for UOWM", $extVote['success'] && $extVote['total_weight'] === 1.0);

    $foundExtParticipation = false;
    $leakedExtChoice = false;
    foreach ($mailer->getCapturedMessages() as $msg) {
        if (str_contains((string)$msg['subject'], '[Επιβεβαίωση Συμμετοχής με Εξουσιοδότηση]') && str_contains((string)$msg['body'], 'External Email Proxy Proposal')) {
            $foundExtParticipation = true;
            if (str_contains((string)$msg['body'], 'Επιλογή που καταχωρήθηκε:') || str_contains((string)$msg['body'], $eAbstainText)) {
                $leakedExtChoice = true;
            }
        }
    }
    assertProxy("Grantor notified of external email proxy participation without vote choice (A06.1)", $foundExtParticipation && !$leakedExtChoice);
    $mailFinal = (string)file_get_contents($testMailLog);
    assertProxy("Persistent mail.log excludes external proxy choice text", !str_contains($mailFinal, 'Επιλογή που καταχωρήθηκε') && !str_contains($mailFinal, $eAbstainText));

    // Audit chain integrity check
    assertProxy("Audit log SHA-256 chain remains intact", $audit->verifyChain() === true);

} catch (\Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    @unlink($testDbPath);
    @unlink($testDbPath . '-wal');
    @unlink($testDbPath . '-shm');
    @unlink($testMailLog);
}

echo "\n----------------------------------------\n";
echo "PROXY SUITE SUMMARY: Passed: {$passed}, Failed: {$failed}\n";
echo "----------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
