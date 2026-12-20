<?php
declare(strict_types=1);

/**
 * Convota Phase 2 Test Suite
 * Tests Organizations, Members, Primary/Substitutes, President Role, CSV Conflict Engine, and Exports
 */

require_once __DIR__ . '/../src/Autoload.php';

use Convota\Database\Database;
use Convota\Database\Migrations;
use Convota\Database\Seeder;
use Convota\Services\AuditService;
use Convota\Services\MailerService;
use Convota\Services\CsvService;
use Convota\Models\Organization;
use Convota\Models\User;

$testDbPath = __DIR__ . '/test_phase2_' . time() . '.sqlite';
$testMailLog = __DIR__ . '/test_phase2_mail_' . time() . '.log';
if (file_exists($testDbPath)) {
    unlink($testDbPath);
}
if (file_exists($testMailLog)) {
    unlink($testMailLog);
}

echo "=== CONVOTA TEST SUITE: PHASE 2 ===\n";

$passed = 0;
$failed = 0;

function assertTest(string $desc, bool $condition): void {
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
        'log_file' => $testMailLog,
    ], $audit);
    $orgModel = new Organization($db, $audit, $mailer);
    $userModel = new User($db, $audit, $mailer);
    $csvService = new CsvService($db, $audit, $mailer);

    // 1. Create Organization with First Member
    $createRes = $orgModel->createWithFirstMember(
        [
            'name' => 'Nordic AI Society',
            'short_name' => 'NAIS',
            'country' => 'Finland',
            'website' => 'https://nordic-ai.org',
            'voting_weight' => 1.5,
            'is_observer' => 0
        ],
        [
            'name' => 'Lars',
            'surname' => 'Virtanen',
            'email' => 'convota@email.vlsi.gr',
            'telephone' => '+358 9 1234567'
        ],
        1, // admin
        '192.168.1.50',
        'Mozilla/5.0 Test'
    );

    assertTest("Organization created with ID", $createRes['organization_id'] > 0);
    assertTest("First member created with ID", $createRes['user_id'] > 0);
    assertTest("Unique organization access hash created", !empty($createRes['common_hash']));

    $org = $orgModel->getWithMembers($createRes['organization_id']);
    assertTest("Organization has 1 member (Primary)", count($org['members']) === 1 && (int)$org['members'][0]['is_primary'] === 1);

    // 2. Add Substitute Member
    $subMember = $userModel->addMember(
        $createRes['organization_id'],
        [
            'name' => 'Tuomas',
            'surname' => 'Korhonen',
            'email' => 'convota@email.vlsi.gr',
            'telephone' => '+358 9 9876543',
            'is_primary' => 0
        ],
        $createRes['user_id'],
        '192.168.1.51',
        'Mozilla/5.0 Member'
    );

    assertTest("Substitute member added successfully", $subMember['id'] > 0);

    $orgAfterSub = $orgModel->getWithMembers($createRes['organization_id']);
    assertTest("Organization now has 2 members", count($orgAfterSub['members']) === 2);

    // 3. Historical Accountability Log Check
    $addLogs = $db->fetchAll("SELECT * FROM audit_logs WHERE action = 'member_added' AND organization_id = ?", [$createRes['organization_id']]);
    assertTest("Historical accountability log records member additions", count($addLogs) === 2);
    assertTest("Log captures IP address correctly", $addLogs[1]['ip_address'] === '192.168.1.51');

    // 4. Remove Member (and Primary member replacement)
    $removeOk = $userModel->removeMember(
        $createRes['user_id'], // Remove the original primary member Lars!
        $createRes['organization_id'],
        $subMember['id'], // Removed by Tuomas
        '192.168.1.52',
        'Mozilla/5.0 Remover'
    );

    assertTest("Primary member removal succeeded", $removeOk === true);

    $orgAfterRemoval = $orgModel->getWithMembers($createRes['organization_id']);
    assertTest("Organization now has 1 member", count($orgAfterRemoval['members']) === 1);
    assertTest("Substitute Tuomas automatically promoted to primary", (int)$orgAfterRemoval['members'][0]['is_primary'] === 1 && $orgAfterRemoval['members'][0]['id'] === $subMember['id']);

    $removeLog = $db->fetch("SELECT * FROM audit_logs WHERE action = 'member_removed' AND organization_id = ?", [$createRes['organization_id']]);
    assertTest("Historical accountability log recorded member removal with IP", $removeLog !== null && $removeLog['ip_address'] === '192.168.1.52');

    // 5. Change President Organization
    $orgModel->setPresident($createRes['organization_id'], 1, '127.0.0.1');
    $presOrg = $db->fetch("SELECT id, name FROM organizations WHERE is_president = 1");
    assertTest("President Organization successfully changed to Nordic AI Society", (int)$presOrg['id'] === $createRes['organization_id']);

    $promotedPresUser = $db->fetch("SELECT system_role FROM users WHERE id = ?", [$subMember['id']]);
    assertTest("Primary delegate of new president org promoted to president role", $promotedPresUser['system_role'] === 'president');

    // 6. CSV Conflict Engine Test
    $csvContent = <<<CSV
A/a,name,surname,email,organization,telephone,vote_weight
1,Frederik,Nielsen,convota@email.vlsi.gr,Danish Research Consortium,+45 12345678,1.0
2,Tuomas,Korhonen,convota@email.vlsi.gr,Nordic AI Society,+358 9 9876543,1.5
3,Tuomas,Korhonen,convota@email.vlsi.gr,Conflict University,+30 210 1111111,1.0
CSV;

    $preview = $csvService->previewImport($csvContent);
    assertTest("CSV preview parsed 3 rows", count($preview['rows']) === 3);
    assertTest("Row 1 detected as NEW member & org", $preview['rows'][0]['status'] === 'new' && $preview['rows'][0]['org_is_new'] === true);
    assertTest("Row 2 detected as EXISTING member in SAME org", $preview['rows'][1]['status'] === 'existing_same_org');
    assertTest("Row 3 detected as CRITICAL CONFLICT in DIFFERENT org", $preview['rows'][2]['status'] === 'conflict_different_org');
    assertTest("Row 3 contains prominent conflict warning", str_contains($preview['rows'][2]['warning'], 'Conflict:') && str_contains($preview['rows'][2]['warning'], 'already registered under'));

    // 7. CSV Commit Execution
    $commitRes = $csvService->commitImport(
        $preview['rows'],
        ['convota@email.vlsi.gr'], // User chose to update Tuomas
        1,
        '127.0.0.1',
        'CLI'
    );

    assertTest("CSV commit created 1 new org", $commitRes['created_orgs'] === 1);
    assertTest("CSV commit created 1 new member", $commitRes['created_members'] === 1);
    assertTest("CSV commit updated 1 existing member", $commitRes['updated_members'] === 1);
    assertTest("CSV commit safely skipped 1 conflicting member", $commitRes['skipped'] === 1);

    // Verify conflict row did NOT alter Tuomas's organization!
    $tuomasCheck = $db->fetch("SELECT organization_id FROM users WHERE name = 'Tuomas' AND surname = 'Korhonen' AND email = 'convota@email.vlsi.gr'");
    assertTest("Conflicted member organization remained unchanged", (int)$tuomasCheck['organization_id'] === $createRes['organization_id']);

    // 8. CSV Exports (Default without Auth Hash & With Auth Hash)
    $orgCsv = $csvService->exportOrganizationsCsv();
    assertTest("Export organizations CSV produces non-empty output", !empty($orgCsv) && str_contains($orgCsv, 'Nordic AI Society'));

    $membersCsv = $csvService->exportMembersCsv();
    assertTest("Export members CSV produces valid CSV with headers", !empty($membersCsv) && str_contains($membersCsv, 'convota@email.vlsi.gr') && str_contains($membersCsv, 'Tuomas'));
    assertTest("Export members CSV defaults to excluding Authorization Hash", !str_contains($membersCsv, 'Authorization Hash'));

    $membersCsvWithHash = $csvService->exportMembersCsv(null, true);
    assertTest("Export members CSV with includeAuthHash=true includes 'Authorization Hash' column", str_contains($membersCsvWithHash, 'Authorization Hash'));
    assertTest("Export members CSV with includeAuthHash=true contains shared common_hash", str_contains($membersCsvWithHash, $createRes['common_hash']));

    // 9. Identical CSV Rows Import Test
    $identicalCsv = <<<CSV
A/a,name,surname,email,organization,telephone,vote_weight
1,Frederik,Nielsen,convota@email.vlsi.gr,Danish Research Consortium,+45 12345678,1.0
2,Tuomas,Korhonen,convota@email.vlsi.gr,Nordic AI Society,+358 9 9876543,1.5
3,New,Member,convota@email.vlsi.gr,Nordic AI Society,+358 9 1111111,1.0
CSV;
    $identicalPreview = $csvService->previewImport($identicalCsv);
    assertTest("Identical CSV preview detected 2 identical rows", $identicalPreview['summary']['identical_rows'] === 2);
    assertTest("Row 1 marked as is_identical = true", $identicalPreview['rows'][0]['is_identical'] === true);
    assertTest("Row 2 marked as is_identical = true", $identicalPreview['rows'][1]['is_identical'] === true);
    assertTest("Row 3 marked as new member", $identicalPreview['rows'][2]['status'] === 'new' && $identicalPreview['rows'][2]['is_identical'] === false);

    $commitIdentical = $csvService->commitImport($identicalPreview['rows'], [], 1, '127.0.0.1', 'CLI');
    assertTest("Commit reports 1 new line inserted", $commitIdentical['new_lines'] === 1 && $commitIdentical['created_members'] === 1);
    assertTest("Commit reports 2 identical lines matched with database", $commitIdentical['identical_lines'] === 2);

    // 10. Audit Log for Email Sent Events & Failure Tracking
    $emailLog = $db->fetch("SELECT * FROM audit_logs WHERE action = 'email_sent'");
    assertTest("Audit trail recorded email_sent events", $emailLog !== null && !empty($emailLog['details']));
    $emailDetails = json_decode($emailLog['details'], true);
    assertTest("Email audit log captures event_type and recipient", is_array($emailDetails) && !empty($emailDetails['event_type']) && !empty($emailDetails['recipient']));

    // Test email_failed audit recording with failure reason
    $mailer->send('invalid-recipient-address', 'Failure Test', 'Body text');
    $failLog = $db->fetch("SELECT * FROM audit_logs WHERE action = 'email_failed' ORDER BY id DESC LIMIT 1");
    assertTest("Audit trail recorded email_failed event", $failLog !== null);
    $failDetails = json_decode($failLog['details'], true);
    assertTest("email_failed captures status=FAILED and failure reason", ($failDetails['status'] ?? '') === 'FAILED' && !empty($failDetails['reason']));

} catch (\Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    if (file_exists($testDbPath)) {
        @unlink($testDbPath);
    }
    if (file_exists($testDbPath . '-wal')) {
        @unlink($testDbPath . '-wal');
    }
    if (file_exists($testDbPath . '-shm')) {
        @unlink($testDbPath . '-shm');
    }
    if (file_exists($testMailLog)) {
        @unlink($testMailLog);
    }
}

echo "\n----------------------------------------\n";
echo "SUMMARY: Passed: {$passed}, Failed: {$failed}\n";
echo "----------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
