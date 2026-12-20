#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Convota CLI Database Initialization / Factory Reset Tool
 *
 * Wipes ALL existing data (organizations, members, meetings, proposals, ballots,
 * proxies, audit logs, tokens, rate limits), runs all schema migrations, and creates
 * ONLY the initial Super Administrator account so a fresh organization can deploy
 * Convota with its own real data.
 *
 * USAGE (CLI only — web access is strictly refused):
 *   php scripts/init_db.php --confirm [--admin-email=admin@domain.gr] [--admin-password=...] [--db=/path/to.sqlite]
 *
 * Alternatively supply credentials via environment variables:
 *   CONVOTA_ADMIN_EMAIL / CONVOTA_ADMIN_PASSWORD
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI execution only.\n");
}

require_once __DIR__ . '/../src/Autoload.php';

use Convota\Database\Database;
use Convota\Database\Migrations;
use Convota\Auth\AuthService;
use Convota\Services\AuditService;

$config = require __DIR__ . '/../config/config.php';
$options = getopt('', ['confirm', 'admin-email:', 'admin-password:', 'admin-name:', 'admin-surname:', 'db:', 'help']);

if (isset($options['help'])) {
    echo "Convota CLI Database Reset Tool\n";
    echo "Usage:\n";
    echo "  php scripts/init_db.php --confirm [--admin-email=...] [--admin-password=...] [--db=...]\n\n";
    echo "Options:\n";
    echo "  --confirm              Required safety flag confirming ALL data will be wiped.\n";
    echo "  --admin-email=EMAIL    Admin email (default: env CONVOTA_ADMIN_EMAIL or adminconvota@email.vlsi.gr).\n";
    echo "  --admin-password=PASS  Admin password (default: env CONVOTA_ADMIN_PASSWORD or generated securely).\n";
    echo "  --admin-name=NAME      Admin first name (default: System).\n";
    echo "  --admin-surname=SUR    Admin surname (default: Administrator).\n";
    echo "  --db=PATH              Override SQLite database path (default: config/config.php path).\n";
    exit(0);
}

$dbPath = isset($options['db']) ? (string)$options['db'] : (string)$config['database']['path'];
$adminEmail = strtolower(trim((string)($options['admin-email'] ?? (getenv('CONVOTA_ADMIN_EMAIL') ?: 'adminconvota@email.vlsi.gr'))));
$adminName = trim((string)($options['admin-name'] ?? 'System'));
$adminSurname = trim((string)($options['admin-surname'] ?? 'Administrator'));
$adminPassword = (string)($options['admin-password'] ?? (getenv('CONVOTA_ADMIN_PASSWORD') ?: ''));
$generated = false;

if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "[ERROR] Invalid --admin-email address: {$adminEmail}\n");
    exit(1);
}

if (!isset($options['confirm'])) {
    echo "WARNING: This will permanently DELETE ALL data in:\n  {$dbPath}\n";
    echo "and create ONLY the administrator account ({$adminEmail}).\n";
    echo "Type RESET to continue (or pass --confirm): ";
    $answer = trim((string)fgets(STDIN));
    if ($answer !== 'RESET') {
        echo "Aborted. No changes were made.\n";
        exit(0);
    }
}

if ($adminPassword === '') {
    $adminPassword = bin2hex(random_bytes(12));
    $generated = true;
}

if (strlen($adminPassword) < 8) {
    fwrite(STDERR, "[ERROR] Admin password must be at least 8 characters long.\n");
    exit(1);
}

// 1. Remove existing database files cleanly
foreach ([$dbPath, "{$dbPath}-wal", "{$dbPath}-shm"] as $f) {
    if (file_exists($f)) {
        if (!@unlink($f)) {
            fwrite(STDERR, "[ERROR] Could not delete {$f}\n");
            exit(1);
        }
    }
}

// Ensure data directory exists with least-privilege permissions (no world access)
$dir = dirname($dbPath);
$dirCreated = false;
if (!is_dir($dir)) {
    mkdir($dir, 0770, true);
    $dirCreated = true;
}

// 2. Run all schema migrations fresh
$db = new Database($dbPath);
Database::setInstance($db);
(new Migrations($db))->run();

// 3. Insert ONLY the Super Administrator account (no sample orgs, meetings, or votes)
$passwordHash = AuthService::hashPassword($adminPassword);
$db->execute("
    INSERT INTO users (email, password_hash, name, surname, telephone, system_role, is_active)
    VALUES (?, ?, ?, ?, NULL, 'admin', 1)
", [$adminEmail, $passwordHash, $adminName, $adminSurname]);
$adminId = (int)$db->lastInsertId();

$audit = new AuditService($db);
$audit->log('system_initialized', $adminId, null, [
    'method' => 'cli_init_db',
    'admin_email' => $adminEmail,
    'sample_data' => false
], '127.0.0.1', 'CLI');

// 4. Match www-data ownership & enforce least-privilege permissions (no execute bits, no world access)
$isRoot = function_exists('posix_geteuid') && posix_geteuid() === 0;
$defaultDataDir = realpath(__DIR__ . '/../data');
$resolvedDir = realpath($dir);
$manageDirPerms = $dirCreated || ($defaultDataDir !== false && $resolvedDir === $defaultDataDir);

if ($isRoot) {
    if ($manageDirPerms) {
        @chown($dir, 'www-data');
        @chgrp($dir, 'www-data');
        @chmod($dir, 02770);
    }
    foreach ([$dbPath, "{$dbPath}-wal", "{$dbPath}-shm"] as $dbFile) {
        if (file_exists($dbFile)) {
            @chown($dbFile, 'www-data');
            @chgrp($dbFile, 'www-data');
            @chmod($dbFile, 0660);
        }
    }
} else {
    foreach ([$dbPath, "{$dbPath}-wal", "{$dbPath}-shm"] as $dbFile) {
        if (file_exists($dbFile)) {
            @chmod($dbFile, 0660);
        }
    }
}

echo "[OK] Convota database initialized cleanly at: {$dbPath}\n";
echo "[OK] Admin account created: {$adminEmail} (id={$adminId})\n";
if ($generated) {
    echo "[OK] Generated one-time admin password (save it now): {$adminPassword}\n";
}
echo "[OK] Audit chain initialized.\n";
