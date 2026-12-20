<?php
declare(strict_types=1);

/**
 * Convota Phase 9 Test Suite — Remember Me, M2M Bearer Tokens & CLI DB Init Tool
 */

require_once __DIR__ . '/../src/Autoload.php';

use Convota\Database\Database;
use Convota\Database\Migrations;
use Convota\Database\Seeder;
use Convota\Auth\AuthService;
use Convota\Services\AuditService;

$testDbPath = __DIR__ . '/test_phase9_' . time() . '.sqlite';
$initDbPath = __DIR__ . '/test_phase9_init_' . time() . '.sqlite';
@unlink($testDbPath);
@unlink($initDbPath);

echo "=== CONVOTA TEST SUITE: PHASE 9 (REMEMBER ME, API TOKENS, CLI INIT) ===\n";

$passed = 0;
$failed = 0;

function assertP9(string $desc, bool $condition): void {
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
    $testAdminPass = getenv('CONVOTA_ADMIN_PASSWORD') ?: '';
    if ($testAdminPass === '') {
        $testAdminPass = 'TestAdmin_' . bin2hex(random_bytes(8));
        putenv("CONVOTA_ADMIN_PASSWORD={$testAdminPass}");
    }

    $db = new Database($testDbPath);
    Database::setInstance($db);
    (new Migrations($db))->run();
    (new Seeder($db))->seed();

    $audit = new AuditService($db);
    $auth = new AuthService($db, $audit);

    // 1. Login with Remember Me enabled
    $loginRes = $auth->login('adminconvota@email.vlsi.gr', $testAdminPass, '127.0.0.1', 'PHPUnit', true);
    assertP9("Login with remember_me=true succeeds", $loginRes['success'] === true);
    assertP9("CONVOTA_REMEMBER cookie value issued", !empty($_COOKIE[AuthService::REMEMBER_COOKIE]));

    $tokenCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM remember_tokens");
    assertP9("remember_tokens table stores 1 hashed token", $tokenCount === 1);

    $origCookie = $_COOKIE[AuthService::REMEMBER_COOKIE];
    [$selector, $validator] = explode(':', $origCookie, 2);
    $storedHash = (string)$db->fetchColumn("SELECT token_hash FROM remember_tokens WHERE selector = ?", [$selector]);
    assertP9("Raw validator is NOT stored in DB (SHA-256 hashed)", $storedHash !== $validator && $storedHash === hash('sha256', $validator));

    // 2. Simulate session expiry & restore via Remember Me cookie (validator rotates!)
    unset($_SESSION['convota_user']);
    $restored = $auth->restoreFromRememberCookie();
    assertP9("Session restored cleanly from Remember Me cookie", $restored === true && !empty($_SESSION['convota_user']));
    assertP9("Remember Me validator rotated on reuse", $_COOKIE[AuthService::REMEMBER_COOKIE] !== $origCookie);

    // 3. Logout MUST delete remember_tokens row and clear cookie
    $auth->logout();
    $tokenCountAfterLogout = (int)$db->fetchColumn("SELECT COUNT(*) FROM remember_tokens");
    assertP9("Logout deletes Remember Me token from DB", $tokenCountAfterLogout === 0);
    assertP9("Logout clears CONVOTA_REMEMBER cookie", empty($_COOKIE[AuthService::REMEMBER_COOKIE]));

    // 4. Tampered Remember Me cookie is rejected and purged
    $db->execute("INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (1, ?, ?, ?)", [
        str_repeat('a', 24),
        hash('sha256', str_repeat('b', 64)),
        time() + 3600
    ]);
    $_COOKIE[AuthService::REMEMBER_COOKIE] = str_repeat('a', 24) . ':' . str_repeat('c', 64);
    assertP9("Tampered Remember Me validator rejected", $auth->restoreFromRememberCookie() === false);
    assertP9("Tampered selector immediately revoked from DB", (int)$db->fetchColumn("SELECT COUNT(*) FROM remember_tokens WHERE selector = ?", [str_repeat('a', 24)]) === 0);

    // 4b. Regression test: expired idle session timeout MUST NOT cause infinite recursion in logout()
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $_SESSION['convota_user'] = ['id' => 1, 'organization_id' => null];
    $_SESSION['convota_last_activity'] = time() - 7200; // 2 hours idle (> 30m limit)
    $auth->startSession();
    assertP9("Expired idle session logs out cleanly without recursion", empty($_SESSION['convota_user']));

    // 5. M2M Bearer API token lifecycle
    $apiToken = $auth->createApiToken(1, 'test-mobile');
    assertP9("Bearer API token issued with cvt_ prefix", str_starts_with($apiToken, 'cvt_'));
    $tokUser = $auth->authenticateApiToken($apiToken);
    assertP9("Bearer API token authenticates valid user", $tokUser !== null && (int)$tokUser['id'] === 1);
    $auth->revokeApiToken($apiToken);
    assertP9("Revoked Bearer API token is rejected", $auth->authenticateApiToken($apiToken) === null);

    // 6. CLI scripts/init_db.php fresh reset tool
    $cmd = sprintf(
        'php %s --confirm --db=%s --admin-email=%s --admin-password=%s',
        escapeshellarg(__DIR__ . '/../scripts/init_db.php'),
        escapeshellarg($initDbPath),
        escapeshellarg('adminconvota@email.vlsi.gr'),
        escapeshellarg('FreshAdminPass2026!')
    );
    exec($cmd, $out, $rc);
    assertP9("CLI scripts/init_db.php exits 0", $rc === 0 && file_exists($initDbPath));

    $freshDb = new Database($initDbPath);
    $freshUsers = (int)$freshDb->fetchColumn("SELECT COUNT(*) FROM users");
    $freshOrgs = (int)$freshDb->fetchColumn("SELECT COUNT(*) FROM organizations");
    $freshMeetings = (int)$freshDb->fetchColumn("SELECT COUNT(*) FROM meetings");
    $freshProposals = (int)$freshDb->fetchColumn("SELECT COUNT(*) FROM proposals");
    $freshAudit = new AuditService($freshDb);
    assertP9("Fresh DB has ONLY 1 admin user and 0 sample orgs/meetings/proposals", $freshUsers === 1 && $freshOrgs === 0 && $freshMeetings === 0 && $freshProposals === 0);
    assertP9("Fresh DB SHA-256 audit chain is intact", $freshAudit->verifyChain() === true);

} catch (\Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    foreach ([$testDbPath, "$testDbPath-wal", "$testDbPath-shm", $initDbPath, "$initDbPath-wal", "$initDbPath-shm"] as $f) {
        @unlink($f);
    }
}

echo "\n----------------------------------------\n";
echo "PHASE 9 SUMMARY: Passed: {$passed}, Failed: {$failed}\n";
echo "----------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
