<?php
declare(strict_types=1);

/**
 * Convota Phase 10 Test Suite — OWASP 2025 Audit Remediation Regression Checks
 * Covers: A01.1 (CRIT-1, CRIT-2, /docs/*), A02.1, A03.1, A05.1, A07.1, A08.1 (MED-4),
 * A08.2, A09.1, and A10.1 in complete isolation (zero live DB / mail.log pollution).
 */

require_once __DIR__ . '/../src/Autoload.php';

use Convota\App;
use Convota\Auth\AuthService;
use Convota\Controllers\AuditController;
use Convota\Controllers\CsvController;
use Convota\Controllers\VoteController;
use Convota\Database\Database;
use Convota\Database\Migrations;
use Convota\Database\Seeder;
use Convota\Models\Meeting;
use Convota\Models\Proposal;
use Convota\Models\ProxyAuthorization;
use Convota\Services\AuditService;
use Convota\Services\CsvService;
use Convota\Services\MailerService;
use Convota\Services\VotingService;

/**
 * Lightweight App subclass for isolated controller-level tests.
 * Captures rendered views and HTTP error codes without emitting headers or terminating.
 */
class TestAuditApp extends App
{
    public ?int $lastErrorCode = null;
    public ?string $lastErrorMessage = null;
    public ?string $lastView = null;
    public array $lastViewData = [];
    private Database $testDb;
    private AuditService $testAudit;
    private MailerService $testMailer;
    private AuthService $testAuth;
    private array $testConfig;

    public function __construct(Database $db, AuditService $audit, MailerService $mailer, AuthService $auth, array $config)
    {
        $this->testDb = $db;
        $this->testAudit = $audit;
        $this->testMailer = $mailer;
        $this->testAuth = $auth;
        $this->testConfig = $config;
    }

    public function getDb(): Database { return $this->testDb; }
    public function getAudit(): AuditService { return $this->testAudit; }
    public function getMailer(): MailerService { return $this->testMailer; }
    public function getAuth(): AuthService { return $this->testAuth; }
    public function getConfig(): array { return $this->testConfig; }

    public function render(string $view, array $data = [], ?string $layout = 'layout'): void
    {
        $this->lastView = $view;
        $this->lastViewData = $data;
    }

    public function renderError(int $code, string $message): void
    {
        $this->lastErrorCode = $code;
        $this->lastErrorMessage = $message;
    }

    public function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'][$type] = $message;
    }

    public function resetCapture(): void
    {
        $this->lastErrorCode = null;
        $this->lastErrorMessage = null;
        $this->lastView = null;
        $this->lastViewData = [];
    }
}

$tmpDir = sys_get_temp_dir() . '/convota_p10_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0700, true);
$testDbPath = $tmpDir . '/test_p10.sqlite';
$initDbDir = $tmpDir . '/init_data';
$initDbPath = $initDbDir . '/convota.sqlite';
$testMailLog = $tmpDir . '/mail.log';

echo "=== CONVOTA TEST SUITE: PHASE 10 (OWASP AUDIT REMEDIATION) ===\n";

$passed = 0;
$failed = 0;

function assertP10(string $desc, bool $condition): void {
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
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_save_path($tmpDir);
        @session_start();
    }

    $testAppKey = bin2hex(random_bytes(32));
    $testAdminPass = 'AuditTest_' . bin2hex(random_bytes(6));
    putenv("CONVOTA_ADMIN_PASSWORD={$testAdminPass}");

    $db = new Database($testDbPath);
    Database::setInstance($db);
    (new Migrations($db))->run();
    (new Seeder($db))->seed();

    $audit = new AuditService($db);
    $mailer = new MailerService([
        'driver' => 'log',
        'from_address' => 'no-reply@email.vlsi.gr',
        'from_name' => 'Convota Audit Test',
        'log_file' => $testMailLog,
    ], $audit);
    $mailer->enableCapture(true);

    $auth = new AuthService($db, $audit);
    $testConfig = [
        'app' => [
            'name' => 'Convota',
            'version' => trim((string)file_get_contents(__DIR__ . '/../VERSION')),
            'env' => 'testing',
            'debug' => false,
            'base_url' => '',
            'app_key' => $testAppKey,
        ],
        'security' => ['session_name' => 'CONVOTA_SESSID', 'session_idle_timeout' => 1800],
        'mail' => ['driver' => 'log', 'log_file' => $testMailLog],
    ];
    $app = new TestAuditApp($db, $audit, $mailer, $auth, $testConfig);

    $uowm = $db->fetch("SELECT * FROM organizations WHERE short_name = 'UOWM'");
    $eorn = $db->fetch("SELECT * FROM organizations WHERE short_name = 'EORN'");
    $isc  = $db->fetch("SELECT * FROM organizations WHERE short_name = 'ISC'");
    $uowmUser = $db->fetch("SELECT * FROM users WHERE organization_id = ? AND is_primary = 1", [$uowm['id']]);
    $eornUser = $db->fetch("SELECT * FROM users WHERE organization_id = ? AND is_primary = 1", [$eorn['id']]);
    $iscUser  = $db->fetch("SELECT * FROM users WHERE organization_id = ? AND is_primary = 1", [$isc['id']]);
    $admin    = $db->fetch("SELECT * FROM users WHERE system_role = 'admin'");

    // ---------------------------------------------------------
    // 1. [A01.1 / CRIT-2] Real Controller Role Checks
    // ---------------------------------------------------------
    $auditCtrl = new AuditController($app);
    $csvCtrl = new CsvController($app);

    foreach (['member', 'president'] as $nonAdminRole) {
        $_SESSION['convota_user'] = [
            'id' => (int)$eornUser['id'],
            'organization_id' => (int)$eorn['id'],
            'system_role' => $nonAdminRole,
            'name' => 'Test User',
        ];
        $_SESSION['convota_last_activity'] = time();

        $app->resetCapture();
        $auditCtrl->index();
        assertP10("[A01.1] AuditController::index denies {$nonAdminRole} with 403", $app->lastErrorCode === 403 && $app->lastView === null);

        $app->resetCapture();
        $csvCtrl->exportMembers();
        assertP10("[A01.1/CRIT-2] CsvController::exportMembers denies {$nonAdminRole} with 403", $app->lastErrorCode === 403);

        $app->resetCapture();
        $csvCtrl->exportOrganizations();
        assertP10("[A01.1/CRIT-2] CsvController::exportOrganizations denies {$nonAdminRole} with 403", $app->lastErrorCode === 403);
    }

    $_SESSION['convota_user'] = [
        'id' => (int)$admin['id'],
        'organization_id' => null,
        'system_role' => 'admin',
        'name' => 'System Administrator',
    ];
    $app->resetCapture();
    $auditCtrl->index();
    assertP10("[A01.1] AuditController::index allows admin and verifies chain", $app->lastErrorCode === null && $app->lastView === 'audit/index' && ($app->lastViewData['isChainIntact'] ?? false) === true);

    // ---------------------------------------------------------
    // 2. [A01.1 / CRIT-1] Real VoteController Ignores Spoofed org_id/user_id
    // ---------------------------------------------------------
    $meetingModel = new Meeting($db, $audit);
    $proposalModel = new Proposal($db, $audit, $mailer);
    $meetingId = $meetingModel->create([
        'title' => "Συνέλευση «Δοκιμή» '26 <script>alert(1)</script>",
        'scheduled_at' => '2026-07-10 10:00:00',
        'require_quorum' => 0,
    ], (int)$admin['id']);
    $meetingModel->updateStatus($meetingId, 'in_session', (int)$admin['id']);

    $propCrit1 = $proposalModel->create([
        'meeting_id' => $meetingId,
        'title' => "Πρόταση «Έλεγχος» 'Α' & \"Β\" <tag>",
        'voting_type' => 'yes_no_abstain',
        'is_secret' => 0,
        'timing_mode' => 'manual',
    ], [], (int)$admin['id']);
    $proposalModel->updateStatus($propCrit1, 'open', (int)$admin['id']);
    $optsCrit1 = $proposalModel->getOptions($propCrit1);

    $_SESSION['convota_user'] = [
        'id' => (int)$eornUser['id'],
        'organization_id' => (int)$eorn['id'],
        'system_role' => 'member',
        'name' => $eornUser['name'] . ' ' . $eornUser['surname'],
    ];
    $_POST = [
        'proposal_id' => (string)$propCrit1,
        'option_id' => (string)$optsCrit1[0]['id'],
        'idempotency_key' => 'crit1_ctrl_nonce',
        // Attempted spoof targeting UOWM
        'organization_id' => (string)$uowm['id'],
        'user_id' => (string)$uowmUser['id'],
    ];
    $app->resetCapture();
    $voteCtrl = new VoteController($app);
    $voteCtrl->castVote();
    $eornVoted = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ? AND organization_id = ?", [$propCrit1, $eorn['id']]);
    $uowmVoted = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ? AND organization_id = ?", [$propCrit1, $uowm['id']]);
    assertP10("[A01.1/CRIT-1] VoteController::castVote ignores spoofed org_id/user_id", $app->lastView === 'proposals/vote_confirmation' && $eornVoted === 1 && $uowmVoted === 0);

    // ---------------------------------------------------------
    // 3. [A01.1] Public /docs/* Traversal & Extension Guard
    // ---------------------------------------------------------
    $app->resetCapture();
    $serveRef = new ReflectionMethod(App::class, 'servePublicDoc');
    $serveRef->setAccessible(true);
    $serveRef->invoke($app, '../config/config.php');
    assertP10("[A01.1] servePublicDoc blocks ../ path traversal", $app->lastErrorCode === 404);
    $app->resetCapture();
    $serveRef->invoke($app, "API_M2M.md\0.php");
    assertP10("[A01.1] servePublicDoc blocks null-byte paths", $app->lastErrorCode === 404);

    // ---------------------------------------------------------
    // 4. [A02.1 / A09.1] Fresh CLI init_db.php Least-Privilege Modes & Log Truncation
    // ---------------------------------------------------------
    mkdir($initDbDir, 0770, true);
    $initMailLog = $initDbDir . '/mail.log';
    file_put_contents($initMailLog, "STALE_LEGACY_BODY token=secret123\n");
    $cmd = sprintf(
        'php %s --confirm --db=%s --mail-log=%s --admin-email=%s --admin-password=%s',
        escapeshellarg(__DIR__ . '/../scripts/init_db.php'),
        escapeshellarg($initDbPath),
        escapeshellarg($initMailLog),
        escapeshellarg('adminconvota@email.vlsi.gr'),
        escapeshellarg('InitPass2026!')
    );
    exec($cmd, $initOut, $initRc);
    clearstatcache(true, $initDbPath);
    clearstatcache(true, $initDbDir);
    clearstatcache(true, $initMailLog);
    $dbMode = file_exists($initDbPath) ? (fileperms($initDbPath) & 0777) : -1;
    $dirMode = is_dir($initDbDir) ? (fileperms($initDbDir) & 0777) : -1;
    $initLogMode = file_exists($initMailLog) ? (fileperms($initMailLog) & 0777) : -1;
    $initLogSize = file_exists($initMailLog) ? filesize($initMailLog) : -1;
    assertP10("[A02.1] init_db.php sets DB mode 0660 (no world/exec bits)", $initRc === 0 && $dbMode === 0660);
    assertP10("[A02.1] init_db.php creates data dir with no world access", ($dirMode & 0007) === 0);
    assertP10("[A09.1] init_db.php truncates mail.log to 0 bytes with mode 0600", $initRc === 0 && $initLogSize === 0 && $initLogMode === 0600);

    // ---------------------------------------------------------
    // 5. [A03.1] Single Source of Truth Version Check
    // ---------------------------------------------------------
    $versionFileVal = trim((string)file_get_contents(__DIR__ . '/../VERSION'));
    $loadedConfig = require __DIR__ . '/../config/config.php';
    $changelogText = (string)file_get_contents(__DIR__ . '/../CHANGELOG.md');
    assertP10("[A03.1] config/config.php reads exact VERSION ({$versionFileVal})", ($loadedConfig['app']['version'] ?? '') === $versionFileVal && $versionFileVal !== '');
    assertP10("[A03.1] CHANGELOG.md includes release [{$versionFileVal}]", str_contains($changelogText, "## [{$versionFileVal}]"));

    // ---------------------------------------------------------
    // 6. [A05.1] Greek Special Chars Round-Trip & Stable CSV Columns
    // ---------------------------------------------------------
    $storedTitle = (string)$db->fetchColumn("SELECT title FROM proposals WHERE id = ?", [$propCrit1]);
    assertP10("[A05.1] Greek quotes/apostrophes/angle brackets stored verbatim via PDO", $storedTitle === "Πρόταση «Έλεγχος» 'Α' & \"Β\" <tag>");
    $csvSvc = new CsvService($db, $audit, $mailer);
    $orgCsv = $csvSvc->exportOrganizationsCsv();
    $csvLines = array_filter(explode("\n", trim($orgCsv)));
    $colCounts = array_unique(array_map(static fn($line) => count(str_getcsv($line)), $csvLines));
    assertP10("[A05.1] Exported organization CSV has uniform column count", count($colCounts) === 1);

    // ---------------------------------------------------------
    // 7. [A07.1] Password Reset & Deactivation Revoke Persistent Credentials
    // ---------------------------------------------------------
    $uniqueResetEmail = 'eorn.reset.p10@email.vlsi.gr';
    $db->execute("UPDATE users SET email = ? WHERE id = ?", [$uniqueResetEmail, $eornUser['id']]);
    $testMemPass = 'MemOldPass2026!';
    $db->execute("UPDATE users SET password_hash = ? WHERE id = ?", [AuthService::hashPassword($testMemPass), $eornUser['id']]);
    $auth->login($uniqueResetEmail, $testMemPass, '127.0.0.1', 'P10', true);
    $db->execute("INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)", [
        (int)$eornUser['id'], str_repeat('b', 24), hash('sha256', str_repeat('d', 64)), time() + 3600
    ]);
    $eornBearer = $auth->createApiToken((int)$eornUser['id'], 'p10-device');
    $resetTok = $auth->generateResetToken($uniqueResetEmail);
    assertP10("[A07.1] Reset token issued for active member", $resetTok !== null);
    $auth->resetPasswordWithToken((string)$resetTok, 'MemNewPass2026!');
    $remAfterReset = (int)$db->fetchColumn("SELECT COUNT(*) FROM remember_tokens WHERE user_id = ?", [$eornUser['id']]);
    assertP10("[A07.1] Password reset revokes Remember Me and Bearer API tokens", $remAfterReset === 0 && $auth->authenticateApiToken($eornBearer) === null);
    $db->execute("UPDATE users SET email = ? WHERE id = ?", [$eornUser['email'], $eornUser['id']]);

    // Deactivation check
    $iscBearer = $auth->createApiToken((int)$iscUser['id'], 'isc-device');
    $db->execute("INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)", [
        (int)$iscUser['id'], str_repeat('e', 24), hash('sha256', str_repeat('f', 64)), time() + 3600
    ]);
    $_COOKIE[AuthService::REMEMBER_COOKIE] = str_repeat('e', 24) . ':' . str_repeat('f', 64);
    $db->execute("UPDATE users SET is_active = 0 WHERE id = ?", [$iscUser['id']]);
    assertP10("[A07.1] Deactivated member rejected by Bearer API and Remember Me", $auth->authenticateApiToken($iscBearer) === null && $auth->restoreFromRememberCookie() === false);
    $db->execute("UPDATE users SET is_active = 1 WHERE id = ?", [$iscUser['id']]);

    // ---------------------------------------------------------
    // 8. [A08.1 / MED-4] Real CsvController::commit HMAC Enforcement
    // ---------------------------------------------------------
    $_SESSION['convota_user'] = [
        'id' => (int)$admin['id'],
        'organization_id' => null,
        'system_role' => 'admin',
        'name' => 'System Administrator',
    ];
    $sampleCsv = "A/a,name,surname,email,organization,telephone,weight\n"
               . "1,Maria,AuditTest,convota@email.vlsi.gr,Audit Org P10,+30 24610 00001,1\n";
    $preview = $csvSvc->previewImport($sampleCsv);
    $validJson = json_encode($preview['rows']);
    $validHmac = hash_hmac('sha256', $validJson, $testAppKey);

    $tamperedRows = $preview['rows'];
    $tamperedRows[0]['weight'] = 999.0;
    $_POST = [
        'rows_json' => json_encode($tamperedRows),
        'rows_hash' => $validHmac,
        'update_emails' => [],
    ];
    $app->resetCapture();
    $csvCtrl->commit();
    $insertedTampered = (int)$db->fetchColumn("SELECT COUNT(*) FROM organizations WHERE name = 'Audit Org P10'");
    assertP10("[A08.1/MED-4] CsvController::commit rejects tampered payload with 403 and 0 DB writes", $app->lastErrorCode === 403 && $insertedTampered === 0);

    // Confirm valid cancel (no commit) leaves 0 rows, and valid commit inserts 1 org/member
    $countBefore = (int)$db->fetchColumn("SELECT COUNT(*) FROM organizations WHERE name = 'Audit Org P10'");
    $commitRes = $csvSvc->commitImport($preview['rows'], [], (int)$admin['id'], '127.0.0.1', 'P10');
    $countAfter = (int)$db->fetchColumn("SELECT COUNT(*) FROM organizations WHERE name = 'Audit Org P10'");
    assertP10("[A08.1] Valid preview rows commit cleanly (0 -> 1 org)", $countBefore === 0 && $countAfter === 1 && $commitRes['created_members'] === 1);

    // ---------------------------------------------------------
    // 9. [A08.2] Idempotent Repeated Multi-Proxy Secret Vote
    // ---------------------------------------------------------
    $proxyModel = new ProxyAuthorization($db, $audit, $mailer);
    $proxyModel->create([
        'grantor_organization_id' => (int)$uowm['id'],
        'proxy_type' => 'member',
        'proxy_user_id' => (int)$eornUser['id'],
        'scope_type' => 'meeting',
        'meeting_id' => $meetingId,
    ], (int)$uowmUser['id'], 'member_self');
    $proxyModel->create([
        'grantor_organization_id' => (int)$isc['id'],
        'proxy_type' => 'member',
        'proxy_user_id' => (int)$eornUser['id'],
        'scope_type' => 'meeting',
        'meeting_id' => $meetingId,
    ], (int)$admin['id'], 'admin_secretary');

    $propIdemp = $proposalModel->create([
        'meeting_id' => $meetingId,
        'title' => 'Multi-proxy Idempotency Secret Vote',
        'voting_type' => 'yes_no_abstain',
        'is_secret' => 1,
        'timing_mode' => 'manual',
    ], [], (int)$admin['id']);
    $proposalModel->updateStatus($propIdemp, 'open', (int)$admin['id']);
    $optsIdemp = $proposalModel->getOptions($propIdemp);

    $votingSvc = new VotingService($db, $audit, $mailer);
    $first = $votingSvc->castVote($propIdemp, (int)$eorn['id'], (int)$eornUser['id'], (int)$optsIdemp[0]['id'], 'mp_idem_1');
    $second = $votingSvc->castVote($propIdemp, (int)$eorn['id'], (int)$eornUser['id'], (int)$optsIdemp[0]['id'], 'mp_idem_1');
    $vpCnt = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$propIdemp]);
    $abCnt = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$propIdemp]);
    $abSum = (float)$db->fetchColumn("SELECT SUM(vote_weight) FROM anonymous_ballots WHERE proposal_id = ?", [$propIdemp]);
    assertP10("[A08.2] Repeated multi-proxy submit is idempotent (3 part, 1 ballot, weight 4.0)", $first['total_weight'] === 4.0 && ($second['idempotent_replay'] ?? false) === true && $vpCnt === 3 && $abCnt === 1 && $abSum === 4.0);

    // ---------------------------------------------------------
    // 10. [A09.1] Persistent Mail Log Minimization & 0600 Mode
    // ---------------------------------------------------------
    clearstatcache(true, $testMailLog);
    $mailLogMode = file_exists($testMailLog) ? (fileperms($testMailLog) & 0777) : -1;
    $mailLogRaw = (string)file_get_contents($testMailLog);
    $auditEmailRow = $db->fetch("SELECT details FROM audit_logs WHERE action = 'email_sent' ORDER BY id DESC LIMIT 1");
    $auditEmailDetails = json_decode((string)($auditEmailRow['details'] ?? '{}'), true);
    assertP10("[A09.1] Persistent mail.log has mode 0600 and no choice/body text", $mailLogMode === 0600 && !str_contains($mailLogRaw, 'Επιλογή που καταχωρήθηκε') && str_contains($mailLogRaw, '"correlation_id"'));
    assertP10("[A09.1] audit_logs email_sent omits subject free-text and includes correlation_id", is_array($auditEmailDetails) && !isset($auditEmailDetails['subject']) && !empty($auditEmailDetails['correlation_id']));

    // ---------------------------------------------------------
    // 11. [A10.1] Debug Off, Pre-Commit Rollback & Post-Commit Mail Failure
    // ---------------------------------------------------------
    $prodDefaultDebug = (bool)(getenv('APP_DEBUG') ?: false);
    assertP10("[A10.1] Default app debug is false in config/config.php", $prodDefaultDebug === false && ($loadedConfig['app']['debug'] ?? true) === false);

    // Pre-commit failure (invalid option) leaves zero partial rows
    $propFail = $proposalModel->create([
        'meeting_id' => $meetingId,
        'title' => 'Rollback Check Proposal',
        'voting_type' => 'yes_no_abstain',
        'is_secret' => 1,
        'timing_mode' => 'manual',
    ], [], (int)$admin['id']);
    $proposalModel->updateStatus($propFail, 'open', (int)$admin['id']);
    $threwInvalidOpt = false;
    try {
        $votingSvc->castVote($propFail, (int)$eorn['id'], (int)$eornUser['id'], 999999, 'bad_opt_nonce');
    } catch (\Throwable $e) {
        $threwInvalidOpt = true;
    }
    $partialVp = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$propFail]);
    $partialAb = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$propFail]);
    assertP10("[A10.1] Failed vote before commit leaves 0 participation/ballot rows", $threwInvalidOpt && $partialVp === 0 && $partialAb === 0);

    // Post-commit mailer failure keeps vote intact & logs email_failed
    $failingMailer = new MailerService([
        'driver' => 'log',
        'from_address' => 'no-reply@email.vlsi.gr',
        'from_name' => 'Convota Fail Test',
        'log_file' => $testMailLog,
    ], $audit);
    $failSent = $failingMailer->send('not-an-email-address', 'Fail Probe', 'Body with token=supersecret123', 'probe_fail');
    $failRow = $db->fetch("SELECT details FROM audit_logs WHERE action = 'email_failed' ORDER BY id DESC LIMIT 1");
    $failDetails = json_decode((string)($failRow['details'] ?? '{}'), true);
    assertP10("[A10.1] Mailer failure logs email_failed without leaking body/secrets", $failSent === false && ($failDetails['status'] ?? '') === 'FAILED' && !str_contains((string)$failRow['details'], 'supersecret123'));

    // True mid-transaction SQLite rollback after vote_participation write
    $propTrig = $proposalModel->create([
        'meeting_id' => $meetingId,
        'title' => 'Mid-Transaction Rollback Proposal',
        'voting_type' => 'yes_no_abstain',
        'is_secret' => 1,
        'timing_mode' => 'manual',
    ], [], (int)$admin['id']);
    $proposalModel->updateStatus($propTrig, 'open', (int)$admin['id']);
    $optsTrig = $proposalModel->getOptions($propTrig);
    $db->execute("CREATE TRIGGER test_abort_ballot BEFORE INSERT ON anonymous_ballots WHEN NEW.proposal_id = {$propTrig} BEGIN SELECT RAISE(ABORT, 'simulated ballot failure'); END");
    $threwMidTx = false;
    try {
        $votingSvc->castVote($propTrig, (int)$eorn['id'], (int)$eornUser['id'], (int)$optsTrig[0]['id'], 'mid_tx_abort_1');
    } catch (\Throwable $e) {
        $threwMidTx = true;
    } finally {
        $db->execute("DROP TRIGGER IF EXISTS test_abort_ballot");
    }
    $trigVp = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$propTrig]);
    $trigAb = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$propTrig]);
    $inTxAfter = $db->getPdo()->inTransaction();
    assertP10("[A10.1] Mid-tx ballot failure rolls back participation & leaves no open tx", $threwMidTx && $trigVp === 0 && $trigAb === 0 && $inTxAfter === false);

    // Post-commit mail failure inside castVote keeps vote intact & idempotent replay does not resend
    $sendAttempts = 0;
    $mockFailMailer = new class([
        'driver' => 'log',
        'from_address' => 'no-reply@email.vlsi.gr',
        'from_name' => 'Convota Mock Fail',
        'log_file' => $testMailLog,
    ], $audit, $sendAttempts) extends MailerService {
        private int $attempts = 0;
        public function __construct(array $config, AuditService $audit, int &$ref) {
            parent::__construct($config, $audit);
            $this->ref = &$ref;
        }
        private int $ref;
        public function send(string|array $to, string $subject, string $bodyText, string $eventType = 'general_alert', ?int $actorUserId = null, ?int $orgId = null): bool {
            $this->ref++;
            $this->attempts++;
            // Delegate with intentionally invalid address to trigger genuine email_failed audit log with zero external mail
            return parent::send('invalid-recipient-no-at-sign', $subject, $bodyText, $eventType, $actorUserId, $orgId);
        }
    };
    $propPostFail = $proposalModel->create([
        'meeting_id' => $meetingId,
        'title' => 'Post-Commit Mail Failure Proposal',
        'voting_type' => 'yes_no_abstain',
        'is_secret' => 1,
        'timing_mode' => 'manual',
    ], [], (int)$admin['id']);
    $proposalModel->updateStatus($propPostFail, 'open', (int)$admin['id']);
    $optsPostFail = $proposalModel->getOptions($propPostFail);
    $failVotingSvc = new VotingService($db, $audit, $mockFailMailer);
    $failEmailBefore = (int)$db->fetchColumn("SELECT COUNT(*) FROM audit_logs WHERE action = 'email_failed'");
    $resPf1 = $failVotingSvc->castVote($propPostFail, (int)$eorn['id'], (int)$eornUser['id'], (int)$optsPostFail[0]['id'], 'post_commit_fail_1');
    $attemptsAfterFirst = $sendAttempts;
    $resPf2 = $failVotingSvc->castVote($propPostFail, (int)$eorn['id'], (int)$eornUser['id'], (int)$optsPostFail[0]['id'], 'post_commit_fail_1');
    $pfVp = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$propPostFail]);
    $pfAb = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$propPostFail]);
    $pfWeight = (float)$db->fetchColumn("SELECT SUM(vote_weight) FROM anonymous_ballots WHERE proposal_id = ?", [$propPostFail]);
    $failEmailAfter = (int)$db->fetchColumn("SELECT COUNT(*) FROM audit_logs WHERE action = 'email_failed'");
    assertP10(
        "[A10.1] Post-commit mail failure preserves multi-proxy vote & idempotent replay skips resend",
        ($resPf1['success'] ?? false) === true
        && ($resPf2['idempotent_replay'] ?? false) === true
        && $pfVp === 3 && $pfAb === 1 && $pfWeight === 4.0
        && $failEmailAfter > $failEmailBefore
        && $sendAttempts === $attemptsAfterFirst
    );

    // [A06.1] Participation-only disclosure wording matches VotingService::notifyProxyGrantor() & MailerService policy
    $proxiesViewSrc = (string)file_get_contents(__DIR__ . '/../src/Views/proxies/index.php');
    $ballotViewSrc = (string)file_get_contents(__DIR__ . '/../src/Views/proposals/ballot.php');
    $confirmViewSrc = (string)file_get_contents(__DIR__ . '/../src/Views/proposals/vote_confirmation.php');
    $guideSrc = (string)file_get_contents(__DIR__ . '/../documentation/ODIGOS_MELON_EL.md');
    $adminGuideSrc = (string)file_get_contents(__DIR__ . '/../documentation/ODIGOS_DIACHEIRISTON_EL.md');
    assertP10(
        "[A06.1] Proxy disclosure wording consistently states participation-only (never vote choice) to all active members",
        str_contains($proxiesViewSrc, 'όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα')
        && !str_contains($proxiesViewSrc, 'τι ακριβώς ψήφισε')
        && !str_contains($proxiesViewSrc, 'ποια επιλογή καταχωρήσατε')
        && !str_contains($ballotViewSrc, 'ποια επιλογή δώσατε')
        && !str_contains($ballotViewSrc, 'με την επιλογή που ψηφίσατε')
        && str_contains($confirmViewSrc, 'επιβεβαίωσης συμμετοχής (χωρίς την επιλογή ψήφου)')
        && str_contains($guideSrc, 'επιβεβαίωσης συμμετοχής')
        && !str_contains($guideSrc, 'τι ακριβώς ψήφισε')
        && str_contains($adminGuideSrc, 'επιβεβαίωσης συμμετοχής μόνο')
    );

    // [A10.1] Independent ballot-blind resend of proxy participation confirmation (zero vote/participation mutation, zero choice leak)
    $resendMailer = new MailerService([
        'driver' => 'log',
        'from_address' => 'no-reply@email.vlsi.gr',
        'from_name' => 'Convota Resend Test',
        'log_file' => $testMailLog,
    ], $audit);
    $resendMailer->enableCapture(true);
    $resendVotingSvc = new VotingService($db, $audit, $resendMailer);
    $vpBefore = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$propPostFail]);
    $abBefore = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$propPostFail]);
    $resentOk = $resendVotingSvc->resendProxyParticipationAlert($propPostFail, (int)$uowm['id'], (int)$admin['id']);
    $vpAfter = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$propPostFail]);
    $abAfter = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$propPostFail]);
    $resentMsgs = $resendMailer->getCapturedMessages();
    $resentBody = (string)($resentMsgs[0]['body'] ?? '');
    $chosenFailOptText = (string)$optsPostFail[0]['option_text'];
    assertP10(
        "[A10.1] Independent resendProxyParticipationAlert succeeds without altering ballots/participation or leaking choice",
        $resentOk === true
        && count($resentMsgs) === 1
        && $vpAfter === $vpBefore && $abAfter === $abBefore
        && str_contains($resentBody, 'καταχωρήθηκε η συμμετοχή')
        && !str_contains($resentBody, 'Επιλογή που καταχωρήθηκε')
        && !str_contains($resentBody, $chosenFailOptText)
    );

    // [A10.1] External email proxy initial vs resend parity (open & secret) — zero email leak, exact holder label
    $existingUowmProxy = $db->fetch("SELECT id FROM proxy_authorizations WHERE grantor_organization_id = ? AND status = 'active' LIMIT 1", [(int)$uowm['id']]);
    if ($existingUowmProxy) {
        $proxyModel->revoke((int)$existingUowmProxy['id'], (int)$admin['id'], 'Switch to external parity check');
    }
    $extParity = $proxyModel->create([
        'grantor_organization_id' => (int)$uowm['id'],
        'grantor_user_id' => (int)$uowmUser['id'],
        'proxy_type' => 'email',
        'proxy_email' => 'convota@email.vlsi.gr',
        'proxy_name' => 'Maria Representative',
        'scope_type' => 'meeting',
        'meeting_id' => $meetingId,
        'reference_note' => 'External resend parity',
    ], (int)$admin['id'], 'admin_secretary');

    $parityOk = true;
    $lastExtPropId = 0;
    foreach ([0 => 'Open', 1 => 'Secret'] as $isSec => $label) {
        $extPropP = $proposalModel->create([
            'meeting_id' => $meetingId,
            'title' => "External Parity {$label} Proposal",
            'voting_type' => 'yes_no_abstain',
            'is_secret' => $isSec,
            'timing_mode' => 'manual',
        ], [], (int)$admin['id']);
        $proposalModel->updateStatus($extPropP, 'open', (int)$admin['id']);
        $extOptsP = $proposalModel->getOptions($extPropP);
        $lastExtPropId = $extPropP;

        $pMail = new MailerService([
            'driver' => 'log',
            'from_address' => 'no-reply@email.vlsi.gr',
            'from_name' => 'Convota Parity Test',
            'log_file' => $testMailLog,
        ], $audit);
        $pMail->enableCapture(true);
        $pVote = new VotingService($db, $audit, $pMail);
        $pVote->castExternalProxyVote($extPropP, (int)$extParity['id'], (int)$extOptsP[0]['id'], "ext_par_{$isSec}");
        $initialMsg = $pMail->getCapturedMessages()[0] ?? ['subject' => '', 'body' => ''];

        $pMail2 = new MailerService([
            'driver' => 'log',
            'from_address' => 'no-reply@email.vlsi.gr',
            'from_name' => 'Convota Parity Resend',
            'log_file' => $testMailLog,
        ], $audit);
        $pMail2->enableCapture(true);
        $pVote2 = new VotingService($db, $audit, $pMail2);
        $pVote2->resendProxyParticipationAlert($extPropP, (int)$uowm['id'], (int)$admin['id']);
        $resentMsg = $pMail2->getCapturedMessages()[0] ?? ['subject' => '', 'body' => ''];

        $expectedHolderLine = 'Εξουσιοδοτημένος εκπρόσωπος που ψήφισε: Maria Representative (Εξωτερικός Εξουσιοδοτημένος)';
        $caseOk = ($initialMsg['subject'] === $resentMsg['subject'])
            && str_contains((string)$initialMsg['body'], $expectedHolderLine)
            && str_contains((string)$resentMsg['body'], $expectedHolderLine)
            && !str_contains((string)$resentMsg['body'], 'convota@email.vlsi.gr')
            && !str_contains((string)$resentMsg['body'], '[Εξουσιοδότηση]')
            && !str_contains((string)$resentMsg['body'], (string)$extOptsP[0]['option_text']);
        if (!$caseOk) {
            $parityOk = false;
        }
    }
    assertP10("[A06.1/A10.1] External proxy initial vs resend match exactly (open & secret, no email or choice leak)", $parityOk);

    // [A10.1] CLI tool scripts/resend_proxy_alert.php works end-to-end without touching ballots
    $cliScript = realpath(__DIR__ . '/../scripts/resend_proxy_alert.php');
    $cliLogBefore = (int)$db->fetchColumn("SELECT COUNT(*) FROM audit_logs WHERE action = 'email_sent'");
    $cliVpBefore = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$lastExtPropId]);
    $cliAbBefore = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$lastExtPropId]);
    $cliOut = [];
    $cliRc = 1;
    exec(
        'php ' . escapeshellarg((string)$cliScript)
        . ' --proposal=' . $lastExtPropId
        . ' --org=' . (int)$uowm['id']
        . ' --db=' . escapeshellarg($testDbPath)
        . ' --mail-log=' . escapeshellarg($testMailLog)
        . ' --driver=log'
        . ' --actor-user-id=' . (int)$admin['id'] . ' 2>&1',
        $cliOut,
        $cliRc
    );
    $cliLogAfter = (int)$db->fetchColumn("SELECT COUNT(*) FROM audit_logs WHERE action = 'email_sent'");
    $cliVpAfter = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$lastExtPropId]);
    $cliAbAfter = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$lastExtPropId]);
    assertP10(
        "[A10.1] CLI scripts/resend_proxy_alert.php exits 0, logs email_sent, and leaves ballots/participation unchanged",
        $cliRc === 0
        && str_contains(implode("\n", $cliOut), 'OK: Resent participation-only confirmation')
        && $cliLogAfter === ($cliLogBefore + 1)
        && $cliVpAfter === $cliVpBefore
        && $cliAbAfter === $cliAbBefore
    );

    // [A10.1] CLI scripts/resend_proxy_alert.php also works WITHOUT --db using config['database']['path']
    $cliNoDbDir = $tmpDir . '/cli_nodb';
    @mkdir($cliNoDbDir . '/scripts', 0700, true);
    @mkdir($cliNoDbDir . '/config', 0700, true);
    symlink(realpath(__DIR__ . '/../src'), $cliNoDbDir . '/src');
    copy((string)$cliScript, $cliNoDbDir . '/scripts/resend_proxy_alert.php');
    file_put_contents(
        $cliNoDbDir . '/config/config.php',
        "<?php return ['database' => ['path' => " . var_export($testDbPath, true) . ", 'timeout' => 5000], 'mail' => ['driver' => 'log', 'from_address' => 'no-reply@email.vlsi.gr', 'from_name' => 'Convota CLI Default Test', 'log_file' => " . var_export($testMailLog, true) . "]];"
    );
    $cliNoDbOut = [];
    $cliNoDbRc = 1;
    $cliLogBefore2 = (int)$db->fetchColumn("SELECT COUNT(*) FROM audit_logs WHERE action = 'email_sent'");
    $cliVpBefore2 = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$lastExtPropId]);
    $cliAbBefore2 = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$lastExtPropId]);
    exec(
        'php ' . escapeshellarg($cliNoDbDir . '/scripts/resend_proxy_alert.php')
        . ' --proposal=' . $lastExtPropId
        . ' --org=' . (int)$uowm['id']
        . ' --driver=log'
        . ' --actor-user-id=' . (int)$admin['id'] . ' 2>&1',
        $cliNoDbOut,
        $cliNoDbRc
    );
    $cliLogAfter2 = (int)$db->fetchColumn("SELECT COUNT(*) FROM audit_logs WHERE action = 'email_sent'");
    $cliVpAfter2 = (int)$db->fetchColumn("SELECT COUNT(*) FROM vote_participation WHERE proposal_id = ?", [$lastExtPropId]);
    $cliAbAfter2 = (int)$db->fetchColumn("SELECT COUNT(*) FROM anonymous_ballots WHERE proposal_id = ?", [$lastExtPropId]);
    @unlink($cliNoDbDir . '/scripts/resend_proxy_alert.php');
    @unlink($cliNoDbDir . '/config/config.php');
    @unlink($cliNoDbDir . '/src');
    @rmdir($cliNoDbDir . '/scripts');
    @rmdir($cliNoDbDir . '/config');
    @rmdir($cliNoDbDir);
    assertP10(
        "[A10.1] CLI scripts/resend_proxy_alert.php works WITHOUT --db (reads database.path), exits 0, leaves ballots unchanged",
        $cliNoDbRc === 0
        && str_contains(implode("\n", $cliNoDbOut), 'OK: Resent participation-only confirmation')
        && $cliLogAfter2 === ($cliLogBefore2 + 1)
        && $cliVpAfter2 === $cliVpBefore2
        && $cliAbAfter2 === $cliAbBefore2
    );

    // [A09.1] Watchdog handles shrink, same-size, truncate+grow, notifier failure/recovery, AND pending alerts across rotation
    $wdScript = realpath(__DIR__ . '/../scripts/mail_watchdog.sh');
    $wdDir = $tmpDir . '/wd_test';
    @mkdir($wdDir, 0700, true);
    $wdLog = $wdDir . '/mail.log';
    $wdRotated = $wdDir . '/mail.log.1';
    $wdState = $wdDir . '/watchdog.state';
    $wdCalls = $wdDir . '/notify.calls';
    $wdFailFlag = $wdDir . '/notify.fail';
    $wdNotifier = $wdDir . '/notifier.sh';
    file_put_contents($wdNotifier, "#!/usr/bin/env bash\nif [[ -f " . escapeshellarg($wdFailFlag) . " ]]; then exit 9; fi\nprintf '%s\\n' \"\$2\" >> " . escapeshellarg($wdCalls) . "\nexit 0\n");
    chmod($wdNotifier, 0700);
    $runWd = static function (string $notifierPath) use ($wdScript, $wdLog, $wdState): array {
        $out = [];
        $rc = 99;
        exec('bash ' . escapeshellarg((string)$wdScript) . ' --log=' . escapeshellarg($wdLog) . ' --state=' . escapeshellarg($wdState) . ' --notifier=' . escapeshellarg($notifierPath) . ' 2>&1', $out, $rc);
        return [$rc, implode("\n", $out)];
    };
    $getCalls = static fn(): array => is_file($wdCalls) ? (file($wdCalls, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [];
    $countCalls = static fn(): int => count($getCalls());

    // 1. Initial failure -> exit 1, 1 call; re-run -> exit 0, still 1 call
    $lineOk1 = json_encode(['status' => 'SENT', 'correlation_id' => 'ok1', 'event_type' => 't']) . "\n";
    $lineFail1 = json_encode(['status' => 'FAILED', 'correlation_id' => 'f1', 'event_type' => 'proxy_vote_alert']) . "\n";
    file_put_contents($wdLog, $lineOk1 . $lineFail1);
    [$rc1] = $runWd($wdNotifier);
    $c1 = $countCalls();
    [$rc1b] = $runWd($wdNotifier);
    $c1b = $countCalls();
    $stateMode = is_file($wdState) ? (fileperms($wdState) & 0777) : -1;

    // 2. Smaller replacement file with failure at start
    $lineFail2 = json_encode(['status' => 'FAILED', 'correlation_id' => 'f2', 'event_type' => 't']) . "\n";
    file_put_contents($wdLog, $lineFail2);
    [$rc2] = $runWd($wdNotifier);
    $c2 = $countCalls();

    // 3. Same-size replacement (copytruncate + exact same byte length, failure at start)
    $prevSize = strlen($lineFail2);
    $sameSizeContent = str_replace('f2', 'f3', $lineFail2);
    assert(strlen($sameSizeContent) === $prevSize);
    file_put_contents($wdLog, $sameSizeContent);
    [$rc3] = $runWd($wdNotifier);
    $c3 = $countCalls();

    // 4. Truncate + grow LARGER than old offset with failure at start
    $lineFail4 = json_encode(['status' => 'FAILED', 'correlation_id' => 'f4', 'event_type' => 't']) . "\n";
    file_put_contents($wdLog, $lineFail4 . $lineOk1 . $lineOk1);
    [$rc4] = $runWd($wdNotifier);
    $c4 = $countCalls();

    // 5. Notifier failure -> exit 3, queued in pending_alerts -> recovery -> exit 1 (+1 call) -> re-run exit 0 (no duplicate)
    file_put_contents($wdFailFlag, '1');
    file_put_contents($wdLog, json_encode(['status' => 'FAILED', 'correlation_id' => 'f5', 'event_type' => 't']) . "\n", FILE_APPEND);
    [$rc5Fail, $out5Fail] = $runWd($wdNotifier);
    $c5Fail = $countCalls();
    @unlink($wdFailFlag);
    [$rc5Recover] = $runWd($wdNotifier);
    $c5Recover = $countCalls();
    [$rc5Again] = $runWd($wdNotifier);
    $c5Again = $countCalls();

    // 6. Missing notifier -> exit 3, queued -> recovery delivers once
    file_put_contents($wdLog, json_encode(['status' => 'FAILED', 'correlation_id' => 'f6', 'event_type' => 't']) . "\n", FILE_APPEND);
    [$rc6Miss] = $runWd($wdDir . '/does_not_exist.sh');
    $c6Miss = $countCalls();
    [$rc6Fix] = $runWd($wdNotifier);
    $c6Fix = $countCalls();

    // 7. Pending alert + RENAME rotation to new file containing only SENT -> old alert f7_old still delivered ONCE
    file_put_contents($wdFailFlag, '1');
    file_put_contents($wdLog, json_encode(['status' => 'FAILED', 'correlation_id' => 'f7_old', 'event_type' => 'proxy_vote_alert']) . "\n", FILE_APPEND);
    [$rc7Fail] = $runWd($wdNotifier);
    $c7Fail = $countCalls();
    @rename($wdLog, $wdRotated);
    file_put_contents($wdLog, $lineOk1); // brand-new inode with SENT only
    @unlink($wdFailFlag);
    [$rc7Recover] = $runWd($wdNotifier);
    $calls7 = $getCalls();
    $c7Recover = count($calls7);
    $msg7 = $calls7[$c7Recover - 1] ?? '';
    [$rc7Again] = $runWd($wdNotifier);
    $c7Again = $countCalls();

    // 8. Pending alert + copytruncate + new failure f8_new -> BOTH f8_old AND f8_new delivered ONCE
    file_put_contents($wdFailFlag, '1');
    file_put_contents($wdLog, json_encode(['status' => 'FAILED', 'correlation_id' => 'f8_old', 'event_type' => 'proxy_vote_alert']) . "\n", FILE_APPEND);
    [$rc8Fail] = $runWd($wdNotifier);
    $c8Fail = $countCalls();
    // Simulate copytruncate on same inode + new distinct failure
    file_put_contents($wdLog, json_encode(['status' => 'FAILED', 'correlation_id' => 'f8_new', 'event_type' => 'reset_pw']) . "\n");
    @unlink($wdFailFlag);
    [$rc8Recover] = $runWd($wdNotifier);
    $calls8 = $getCalls();
    $c8Recover = count($calls8);
    $msg8 = $calls8[$c8Recover - 1] ?? '';
    [$rc8Again] = $runWd($wdNotifier);
    $c8Again = $countCalls();

    $stateFinal = json_decode((string)file_get_contents($wdState), true);
    $pendingEmpty = is_array($stateFinal) && ($stateFinal['pending_alerts'] ?? null) === [];

    foreach (glob($wdDir . '/*') ?: [] as $f) { @unlink($f); }
    @rmdir($wdDir);

    assertP10(
        "[A09.1] Watchdog v3 handles shrink/same-size/truncate+grow, notifier outage, 0600 state & pending_alerts across rename+copytruncate",
        $stateMode === 0600
        && $rc1 === 1 && $c1 === 1 && $rc1b === 0 && $c1b === 1
        && $rc2 === 1 && $c2 === 2
        && $rc3 === 1 && $c3 === 3
        && $rc4 === 1 && $c4 === 4
        && $rc5Fail === 3 && str_contains($out5Fail, 'ALERT_DELIVERY_FAILED') && $c5Fail === 4
        && $rc5Recover === 1 && $c5Recover === 5 && $rc5Again === 0 && $c5Again === 5
        && $rc6Miss === 3 && $c6Miss === 5 && $rc6Fix === 1 && $c6Fix === 6
        && $rc7Fail === 3 && $c7Fail === 6 && $rc7Recover === 1 && $c7Recover === 7
        && str_contains($msg7, 'f7_old') && !str_contains($msg7, 'f6')
        && $rc7Again === 0 && $c7Again === 7
        && $rc8Fail === 3 && $c8Fail === 7 && $rc8Recover === 1 && $c8Recover === 8
        && str_contains($msg8, 'f8_old') && str_contains($msg8, 'f8_new')
        && $rc8Again === 0 && $c8Again === 8
        && $pendingEmpty
    );

    // [A07.1] Authenticated changePassword: wrong/short/same/4-Greek-char rejected, 8-Greek-char & valid revoke tokens
    $cpUser = $eornUser;
    $cpId = (int)$cpUser['id'];
    $cpCurrent = 'TempCpPass!123';
    $cpGreekShort = 'αβγδ';        // 4 chars, 8 bytes -> MUST FAIL under mb_strlen
    $cpGreekOk = 'αβγδεζηθ';       // 8 chars, 16 bytes -> MUST PASS under mb_strlen
    $cpNext = 'NewCpPass!4567';
    $db->execute("UPDATE users SET password_hash = ? WHERE id = ?", [AuthService::hashPassword($cpCurrent), $cpId]);
    $auth->issueRememberCookie($cpId, '127.0.0.1', 'cp-test');
    $auth->createApiToken($cpId, 'cp-device');
    $badCur = $auth->changePassword($cpId, 'WrongCurrent!1', $cpNext);
    $shortNew = $auth->changePassword($cpId, $cpCurrent, 'short');
    $greekShortRes = $auth->changePassword($cpId, $cpCurrent, $cpGreekShort);
    $sameNew = $auth->changePassword($cpId, $cpCurrent, $cpCurrent);
    $greekOkRes = $auth->changePassword($cpId, $cpCurrent, $cpGreekOk);
    $goodChange = $auth->changePassword($cpId, $cpGreekOk, $cpNext);
    $cpRemLeft = (int)$db->fetchColumn("SELECT COUNT(*) FROM remember_tokens WHERE user_id = ?", [$cpId]);
    $cpApiLeft = (int)$db->fetchColumn("SELECT COUNT(*) FROM api_tokens WHERE user_id = ?", [$cpId]);
    $cpAuditOk = (int)$db->fetchColumn("SELECT COUNT(*) FROM audit_logs WHERE action = 'password_changed' AND user_id = ?", [$cpId]);
    $cpHashRow = $db->fetch("SELECT password_hash FROM users WHERE id = ?", [$cpId]);
    assertP10(
        "[A07.1] changePassword enforces Unicode mb_strlen >= 8, rejects wrong/short/same, revokes tokens & logs password_changed",
        $badCur['success'] === false
        && $shortNew['success'] === false
        && $greekShortRes['success'] === false
        && $sameNew['success'] === false
        && $greekOkRes['success'] === true
        && $goodChange['success'] === true
        && $cpRemLeft === 0 && $cpApiLeft === 0
        && $cpAuditOk >= 2
        && password_verify($cpNext, (string)($cpHashRow['password_hash'] ?? ''))
        && !password_verify($cpCurrent, (string)($cpHashRow['password_hash'] ?? ''))
    );

    // [A01/A02] SecurityHeaders::isSameOrigin checks full scheme + host + effective port
    $savedServer = [
        'HTTPS' => $_SERVER['HTTPS'] ?? null,
        'HTTP_HOST' => $_SERVER['HTTP_HOST'] ?? null,
        'HTTP_X_FORWARDED_HOST' => $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null,
        'HTTP_X_FORWARDED_PROTO' => $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null,
        'HTTP_X_FORWARDED_PORT' => $_SERVER['HTTP_X_FORWARDED_PORT'] ?? null,
        'SERVER_PORT' => $_SERVER['SERVER_PORT'] ?? null,
    ];
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['HTTP_HOST'] = 'convota.example';
    unset($_SERVER['HTTP_X_FORWARDED_HOST'], $_SERVER['HTTP_X_FORWARDED_PROTO'], $_SERVER['HTTP_X_FORWARDED_PORT']);
    $_SERVER['SERVER_PORT'] = '443';
    $soOk = \Convota\Security\SecurityHeaders::isSameOrigin('https://convota.example/convota/proxies')
        && \Convota\Security\SecurityHeaders::isSameOrigin('https://convota.example:443/convota/proxies')
        && \Convota\Security\SecurityHeaders::isSameOrigin('/convota/proxies');
    $soBad = !\Convota\Security\SecurityHeaders::isSameOrigin('http://convota.example/convota/proxies')
        && !\Convota\Security\SecurityHeaders::isSameOrigin('https://convota.example:8443/convota/proxies')
        && !\Convota\Security\SecurityHeaders::isSameOrigin('https://evil.example/convota/proxies');
    foreach ($savedServer as $k => $v) {
        if ($v === null) { unset($_SERVER[$k]); } else { $_SERVER[$k] = $v; }
    }
    assertP10("[A01/A02] SecurityHeaders::isSameOrigin enforces scheme, host, and effective port", $soOk && $soBad);

    // [i18n] Bilingual EL/EN helpers: default 'el', session switch 'en', invalid ignored, unset resets to 'el'
    require_once __DIR__ . '/../src/helpers.php';
    unset($_SESSION['convota_lang']);
    $defLang = current_lang();
    $defStr = t('Ελληνικά', 'English');
    $_SESSION['convota_lang'] = 'en';
    $enLang = current_lang();
    $enStr = t('Ελληνικά', 'English');
    $_SESSION['convota_lang'] = 'fr';
    $invLang = current_lang();
    $switcherHtml = lang_switcher_html('nav');
    unset($_SESSION['convota_lang']);
    assertP10(
        "[i18n] Session language defaults to el, switches to en, ignores invalid, resets to el when unset",
        $defLang === 'el' && $defStr === 'Ελληνικά'
        && $enLang === 'en' && $enStr === 'English'
        && $invLang === 'el'
        && str_contains($switcherHtml, '/lang?set=el')
        && str_contains($switcherHtml, '/lang?set=en')
        && str_contains($switcherHtml, '<svg class="lang-flag"')
    );

    // [No-Local-Paths] Active README/docs/config contain zero /projects/ or LLM.Minas references
    $scanTargets = [
        __DIR__ . '/../README.md',
        __DIR__ . '/../README-GR.md',
        __DIR__ . '/../documentation/ADMINISTRATOR_GUIDE.md',
        __DIR__ . '/../config/config.php',
        __DIR__ . '/../AGENTS.md',
    ];
    $noLeak = true;
    foreach ($scanTargets as $st) {
        $txt = (string)file_get_contents($st);
        if (str_contains($txt, '/projects/') || str_contains($txt, 'LLM.Minas')) {
            $noLeak = false;
        }
    }
    assertP10("[Hygiene] Active README/docs/config/AGENTS contain zero local /projects/ or LLM.Minas paths", $noLeak);

    // Audit chain intact across all operations
    assertP10("[A09.1/Chain] SHA-256 audit chain intact after Phase 10 checks", $audit->verifyChain() === true);

} catch (\Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        @session_destroy();
    }
    foreach (glob($tmpDir . '/init_data/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($initDbDir);
    foreach (glob($tmpDir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($tmpDir);
}

echo "\n----------------------------------------\n";
echo "PHASE 10 SUMMARY: Passed: {$passed}, Failed: {$failed}\n";
echo "----------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
