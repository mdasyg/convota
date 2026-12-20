#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Convota CLI Proxy Participation Alert Resend Tool (A10.1 / A06.1)
 *
 * Independently resends a participation-only confirmation email to all active members
 * of an authorizing organization after a transient mail delivery failure (email_failed).
 * NEVER reads anonymous_ballots or open_ballots, NEVER alters participation/votes,
 * and NEVER includes any vote choice in the notification.
 *
 * USAGE (CLI only — web access is strictly refused):
 *   php scripts/resend_proxy_alert.php --proposal=ID --org=ID [--db=PATH] [--mail-log=PATH] [--driver=log|mail] [--actor-user-id=ID]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI execution only.\n");
}

require_once __DIR__ . '/../src/Autoload.php';

use Convota\Database\Database;
use Convota\Services\AuditService;
use Convota\Services\MailerService;
use Convota\Services\VotingService;

$config = require __DIR__ . '/../config/config.php';
$options = getopt('', ['proposal:', 'org:', 'db:', 'mail-log:', 'driver:', 'actor-user-id:', 'help']);

if (isset($options['help'])) {
    echo "Convota CLI Proxy Participation Alert Resend Tool\n";
    echo "Usage:\n";
    echo "  php scripts/resend_proxy_alert.php --proposal=ID --org=ID [options]\n\n";
    echo "Options:\n";
    echo "  --proposal=ID        Proposal ID (required).\n";
    echo "  --org=ID             Authorizing organization ID (required).\n";
    echo "  --db=PATH            Override SQLite database path (default: config/config.php path).\n";
    echo "  --mail-log=PATH      Override mail log path (default: config/config.php path).\n";
    echo "  --driver=log|mail    Override mail driver (default: env MAIL_DRIVER or config).\n";
    echo "  --actor-user-id=ID   Optional admin user ID recorded in audit metadata.\n";
    echo "  --help               Show this help.\n";
    exit(0);
}

$proposalId = isset($options['proposal']) && ctype_digit((string)$options['proposal']) ? (int)$options['proposal'] : 0;
$orgId = isset($options['org']) && ctype_digit((string)$options['org']) ? (int)$options['org'] : 0;
if ($proposalId <= 0 || $orgId <= 0) {
    fwrite(STDERR, "ERROR: Both --proposal=ID and --org=ID must be positive integers. Use --help.\n");
    exit(2);
}

$defaultDbPath = (string)($config['database']['path'] ?? '');
$dbPath = isset($options['db']) && is_string($options['db']) && trim($options['db']) !== ''
    ? trim($options['db'])
    : $defaultDbPath;

if ($dbPath === '' || !is_file($dbPath)) {
    fwrite(STDERR, "ERROR: Database file not found: {$dbPath}\n");
    exit(3);
}

$mailConfig = $config['mail'] ?? [];
if (isset($options['mail-log']) && is_string($options['mail-log']) && trim($options['mail-log']) !== '') {
    $mailConfig['log_file'] = trim($options['mail-log']);
}
if (isset($options['driver']) && is_string($options['driver'])) {
    $drv = trim($options['driver']);
    if (!in_array($drv, ['log', 'mail'], true)) {
        fwrite(STDERR, "ERROR: Invalid --driver value. Allowed: log, mail.\n");
        exit(2);
    }
    $mailConfig['driver'] = $drv;
}

$actorUserId = isset($options['actor-user-id']) && ctype_digit((string)$options['actor-user-id'])
    ? (int)$options['actor-user-id']
    : null;

try {
    $db = Database::getInstance($dbPath);
    $audit = new AuditService($db);
    $mailer = new MailerService($mailConfig, $audit);
    $voting = new VotingService($db, $audit, $mailer);

    $ok = $voting->resendProxyParticipationAlert($proposalId, $orgId, $actorUserId);
    if (!$ok) {
        fwrite(STDERR, "FAILED: Mail dispatch returned false for proposal={$proposalId}, org={$orgId}. Check audit_logs (email_failed).\n");
        exit(1);
    }

    echo "OK: Resent participation-only confirmation for proposal={$proposalId}, org={$orgId} (driver=" . ($mailConfig['driver'] ?? 'mail') . ").\n";
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, "ERROR: " . $e->getMessage() . "\n");
    exit(1);
}
