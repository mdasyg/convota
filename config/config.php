<?php
declare(strict_types=1);

/**
 * Convota - Core Application Configuration
 * Real secrets (CONVOTA_APP_KEY, CONVOTA_ADMIN_PASSWORD, CONVOTA_MEMBER_PASSWORD)
 * live in /projects/LLM.Minas.ToolsMethods/.secrets.env and are supplied via
 * environment variables or the git-ignored config/config.local.php file.
 */

$appVersionFile = __DIR__ . '/../VERSION';
$appVersion = is_file($appVersionFile) ? trim((string)file_get_contents($appVersionFile)) : '';
if ($appVersion === '') {
    $appVersion = '1.8.1';
}

$config = [
    'app' => [
        'name' => 'Convota',
        'title' => 'Convota — Σύστημα Γενικής Συνέλευσης, Εξουσιοδοτήσεων & Ψηφοφοριών',
        'version' => $appVersion,
        'env' => getenv('APP_ENV') ?: 'production', // 'production', 'development', 'testing'
        'debug' => (bool)(getenv('APP_DEBUG') ?: false),
        'base_url' => getenv('APP_BASE_URL') ?: '',
        'force_https' => (bool)(getenv('APP_FORCE_HTTPS') ?: false),
        'app_key' => getenv('CONVOTA_APP_KEY') ?: (getenv('APP_KEY') ?: ''),
    ],

    'security' => [
        'session_name' => 'CONVOTA_SESSID',
        'session_lifetime' => 3600 * 2, // 2 hours
        'session_idle_timeout' => 1800, // 30 minutes
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'argon_memory_cost' => 65536, // 64 MB
        'argon_time_cost' => 4,
        'argon_threads' => 2,
        'rate_limit_max_attempts' => 5,
        'rate_limit_decay_seconds' => 900, // 15 minutes lockout
    ],

    'database' => [
        'path' => __DIR__ . '/../data/convota.sqlite',
        'timeout' => 5000, // 5 seconds busy timeout
    ],

    'mail' => [
        'driver' => getenv('MAIL_DRIVER') ?: 'mail', // 'mail', 'log', 'smtp'
        'from_address' => getenv('MAIL_FROM_ADDRESS') ?: 'no-reply@email.vlsi.gr',
        'from_name' => getenv('MAIL_FROM_NAME') ?: 'Convota Assembly System',
        'log_file' => __DIR__ . '/../data/mail.log',
    ],

    'audit' => [
        'enabled' => true,
        'hash_algorithm' => 'sha256',
    ]
];

$localConfigFile = __DIR__ . '/config.local.php';
if (is_file($localConfigFile)) {
    $local = require $localConfigFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;
