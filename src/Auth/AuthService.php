<?php
declare(strict_types=1);

namespace Convota\Auth;

use Convota\Database\Database;
use Convota\Services\AuditService;

/**
 * Core User Authentication & Session Security Service
 */
class AuthService
{
    private Database $db;
    private ?AuditService $audit;
    private array $securityConfig;
    private bool $isLoggingOut = false;

    public function __construct(Database $db, ?AuditService $audit = null)
    {
        $this->db = $db;
        $this->audit = $audit;
        $config = require __DIR__ . '/../../config/config.php';
        $this->securityConfig = $config['security'];
    }

    /**
     * Start secure session if not already active
     */
    public function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->checkIdleTimeout();
            return;
        }

        if (!headers_sent()) {
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.use_only_cookies', '1');
            @ini_set('session.cookie_httponly', '1');

            $isHttps = \Convota\Security\SecurityHeaders::isHttps();
            $samesite = $this->securityConfig['cookie_samesite'] ?? 'Strict';

            @session_set_cookie_params([
                'lifetime' => $this->securityConfig['session_lifetime'] ?? 7200,
                'path' => '/',
                'domain' => '',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => $samesite
            ]);

            @session_name($this->securityConfig['session_name'] ?? 'CONVOTA_SESSID');
        }

        @session_start();

        // Check idle timeout
        $this->checkIdleTimeout();
    }

    private function checkIdleTimeout(): void
    {
        if ($this->isLoggingOut) {
            return;
        }
        $timeout = $this->securityConfig['session_idle_timeout'] ?? 1800;
        $now = time();

        if (isset($_SESSION['convota_last_activity'])) {
            if ($now - $_SESSION['convota_last_activity'] > $timeout) {
                $this->logout();
                return;
            }
        }
        $_SESSION['convota_last_activity'] = $now;
    }

    /**
     * Rate limiting check
     */
    public function isRateLimited(string $key): bool
    {
        $now = time();
        $maxAttempts = $this->securityConfig['rate_limit_max_attempts'] ?? 5;
        $decay = $this->securityConfig['rate_limit_decay_seconds'] ?? 900;

        $row = $this->db->fetch("SELECT attempts, last_attempt_at FROM rate_limits WHERE key = ?", [$key]);
        if (!$row) {
            return false;
        }

        if ($now - (int)$row['last_attempt_at'] > $decay) {
            // Expired lockout window
            $this->db->execute("DELETE FROM rate_limits WHERE key = ?", [$key]);
            return false;
        }

        return (int)$row['attempts'] >= $maxAttempts;
    }

    public function recordFailedAttempt(string $key): void
    {
        $now = time();
        $this->db->execute("
            INSERT INTO rate_limits (key, attempts, last_attempt_at)
            VALUES (?, 1, ?)
            ON CONFLICT(key) DO UPDATE SET
                attempts = attempts + 1,
                last_attempt_at = excluded.last_attempt_at
        ", [$key, $now]);
    }

    public function clearRateLimit(string $key): void
    {
        $this->db->execute("DELETE FROM rate_limits WHERE key = ?", [$key]);
    }

    public const REMEMBER_COOKIE = 'CONVOTA_REMEMBER';
    public const REMEMBER_LIFETIME = 2592000; // 30 days

    /**
     * Authenticate user with email and password (supports optional Remember Me cookie)
     */
    public function login(string $email, string $password, ?string $ip = null, ?string $ua = null, bool $rememberMe = false): array
    {
        $this->startSession();
        $ip = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $email = strtolower(trim($email));
        $rateLimitKey = 'login:' . md5($email . '|' . $ip);

        if ($this->isRateLimited($rateLimitKey)) {
            return [
                'success' => false,
                'error' => 'Too many failed login attempts. Please wait 15 minutes before trying again.'
            ];
        }

        // Query all matching active users to resolve password authentication unambiguously even on shared institutional mailboxes
        $candidates = $this->db->fetchAll("
            SELECT u.*, o.name as organization_name, o.is_observer, o.voting_weight, o.is_president
            FROM users u
            LEFT JOIN organizations o ON u.organization_id = o.id
            WHERE LOWER(u.email) = ? AND u.is_active = 1
        ", [$email]);

        if (empty($candidates)) {
            $this->recordFailedAttempt($rateLimitKey);
            return ['success' => false, 'error' => 'Invalid email or password.'];
        }

        $user = null;
        foreach ($candidates as $candidate) {
            if (!empty($candidate['password_hash']) && password_verify($password, $candidate['password_hash'])) {
                $user = $candidate;
                break;
            }
        }

        if (!$user) {
            $this->recordFailedAttempt($rateLimitKey);
            return ['success' => false, 'error' => 'Invalid email or password.'];
        }

        // Check if password needs rehash
        if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID)) {
            $newHash = self::hashPassword($password);
            $this->db->execute("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $user['id']]);
        }

        // Clear rate limit
        $this->clearRateLimit($rateLimitKey);

        // Regenerate session ID to prevent session fixation
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_regenerate_id(true);
        }

        $_SESSION['convota_user'] = [
            'id' => (int)$user['id'],
            'email' => $user['email'],
            'name' => $user['name'] . ' ' . $user['surname'],
            'first_name' => $user['name'],
            'surname' => $user['surname'],
            'system_role' => $user['system_role'],
            'organization_id' => $user['organization_id'] ? (int)$user['organization_id'] : null,
            'organization_name' => $user['organization_name'],
            'is_primary' => (bool)$user['is_primary'],
            'is_observer' => (bool)($user['is_observer'] ?? false),
            'auth_type' => 'user'
        ];
        $_SESSION['convota_last_activity'] = time();

        if ($this->audit) {
            $this->audit->log('user_login', (int)$user['id'], $user['organization_id'] ? (int)$user['organization_id'] : null, ['email' => $email, 'remember_me' => $rememberMe], $ip, $ua);
        }

        if ($rememberMe) {
            $this->issueRememberCookie((int)$user['id'], $ip, $ua);
        }

        return ['success' => true, 'user' => $_SESSION['convota_user']];
    }

    /**
     * Issue a hardened split-token Remember Me cookie (selector:validator, SHA-256 stored)
     */
    public function issueRememberCookie(int $userId, ?string $ip = null, ?string $ua = null): string
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $validator);
        $expiresAt = time() + self::REMEMBER_LIFETIME;

        // Clean expired tokens opportunistically
        $this->db->execute("DELETE FROM remember_tokens WHERE expires_at < ?", [time()]);

        $this->db->execute("
            INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ", [$userId, $selector, $tokenHash, $expiresAt, $ip, substr((string)$ua, 0, 250)]);

        $cookieVal = $selector . ':' . $validator;
        if (!headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, $cookieVal, [
                'expires' => $expiresAt,
                'path' => '/',
                'secure' => \Convota\Security\SecurityHeaders::isHttps(),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }
        $_COOKIE[self::REMEMBER_COOKIE] = $cookieVal;
        return $cookieVal;
    }

    /**
     * Attempt to restore a session from the Remember Me cookie (rotates validator on success)
     */
    public function restoreFromRememberCookie(): bool
    {
        $raw = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (!is_string($raw) || !str_contains($raw, ':')) {
            return false;
        }
        [$selector, $validator] = explode(':', $raw, 2);
        if (strlen($selector) !== 24 || strlen($validator) !== 64) {
            $this->clearRememberCookie();
            return false;
        }

        $hasTable = $this->db->fetch("SELECT name FROM sqlite_master WHERE type='table' AND name='remember_tokens'");
        if (!$hasTable) {
            return false;
        }

        $row = $this->db->fetch("SELECT * FROM remember_tokens WHERE selector = ?", [$selector]);
        if (!$row || (int)$row['expires_at'] < time()) {
            if ($row) {
                $this->db->execute("DELETE FROM remember_tokens WHERE id = ?", [(int)$row['id']]);
            }
            $this->clearRememberCookie();
            return false;
        }

        if (!hash_equals((string)$row['token_hash'], hash('sha256', $validator))) {
            // Possible token theft: revoke this selector immediately
            $this->db->execute("DELETE FROM remember_tokens WHERE id = ?", [(int)$row['id']]);
            $this->clearRememberCookie();
            return false;
        }

        $user = $this->db->fetch("
            SELECT u.*, o.name as organization_name, o.is_observer, o.voting_weight, o.is_president
            FROM users u
            LEFT JOIN organizations o ON u.organization_id = o.id
            WHERE u.id = ? AND u.is_active = 1
        ", [(int)$row['user_id']]);

        if (!$user) {
            $this->db->execute("DELETE FROM remember_tokens WHERE id = ?", [(int)$row['id']]);
            $this->clearRememberCookie();
            return false;
        }

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_regenerate_id(true);
        }

        $_SESSION['convota_user'] = [
            'id' => (int)$user['id'],
            'email' => $user['email'],
            'name' => $user['name'] . ' ' . $user['surname'],
            'first_name' => $user['name'],
            'surname' => $user['surname'],
            'system_role' => $user['system_role'],
            'organization_id' => $user['organization_id'] ? (int)$user['organization_id'] : null,
            'organization_name' => $user['organization_name'],
            'is_primary' => (bool)$user['is_primary'],
            'is_observer' => (bool)($user['is_observer'] ?? false),
            'auth_type' => 'user_remember'
        ];
        $_SESSION['convota_last_activity'] = time();

        // Rotate validator for defense against replay
        $newValidator = bin2hex(random_bytes(32));
        $newExpires = time() + self::REMEMBER_LIFETIME;
        $this->db->execute("
            UPDATE remember_tokens SET token_hash = ?, expires_at = ? WHERE id = ?
        ", [hash('sha256', $newValidator), $newExpires, (int)$row['id']]);

        $newCookieVal = $selector . ':' . $newValidator;
        if (!headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, $newCookieVal, [
                'expires' => $newExpires,
                'path' => '/',
                'secure' => \Convota\Security\SecurityHeaders::isHttps(),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }
        $_COOKIE[self::REMEMBER_COOKIE] = $newCookieVal;

        if ($this->audit) {
            $this->audit->log('user_login_remember_me', (int)$user['id'], $user['organization_id'] ? (int)$user['organization_id'] : null);
        }

        return true;
    }

    /**
     * Delete DB Remember Me record (if present) and expire the cookie
     */
    public function clearRememberCookie(): void
    {
        $raw = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (is_string($raw) && str_contains($raw, ':')) {
            [$selector] = explode(':', $raw, 2);
            $hasTable = $this->db->fetch("SELECT name FROM sqlite_master WHERE type='table' AND name='remember_tokens'");
            if ($hasTable && $selector !== '') {
                $this->db->execute("DELETE FROM remember_tokens WHERE selector = ?", [$selector]);
            }
        }
        if (!headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, '', [
                'expires' => time() - 42000,
                'path' => '/',
                'secure' => \Convota\Security\SecurityHeaders::isHttps(),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }
        unset($_COOKIE[self::REMEMBER_COOKIE]);
    }

    /**
     * Issue a Bearer API token for M2M / mobile clients
     */
    public function createApiToken(int $userId, string $label = 'mobile', int $lifetimeSeconds = 2592000): string
    {
        $raw = 'cvt_' . bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $raw);
        $expiresAt = time() + $lifetimeSeconds;
        $this->db->execute("DELETE FROM api_tokens WHERE expires_at < ?", [time()]);
        $this->db->execute("
            INSERT INTO api_tokens (user_id, label, token_hash, expires_at)
            VALUES (?, ?, ?, ?)
        ", [$userId, substr($label, 0, 100), $tokenHash, $expiresAt]);
        return $raw;
    }

    /**
     * Authenticate an API Bearer token and return the associated user row
     */
    public function authenticateApiToken(string $rawToken): ?array
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '' || !str_starts_with($rawToken, 'cvt_')) {
            return null;
        }
        $hasTable = $this->db->fetch("SELECT name FROM sqlite_master WHERE type='table' AND name='api_tokens'");
        if (!$hasTable) {
            return null;
        }
        $tokenHash = hash('sha256', $rawToken);
        $row = $this->db->fetch("
            SELECT t.id as token_id, t.expires_at, u.*, o.name as organization_name, o.is_observer, o.voting_weight, o.is_president
            FROM api_tokens t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN organizations o ON u.organization_id = o.id
            WHERE t.token_hash = ? AND u.is_active = 1
        ", [$tokenHash]);

        if (!$row || (int)$row['expires_at'] < time()) {
            return null;
        }
        $this->db->execute("UPDATE api_tokens SET last_used_at = CURRENT_TIMESTAMP WHERE id = ?", [(int)$row['token_id']]);
        return $row;
    }

    public function revokeApiToken(string $rawToken): bool
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '') return false;
        $hasTable = $this->db->fetch("SELECT name FROM sqlite_master WHERE type='table' AND name='api_tokens'");
        if (!$hasTable) return false;
        $this->db->execute("DELETE FROM api_tokens WHERE token_hash = ?", [hash('sha256', $rawToken)]);
        return true;
    }

    /**
     * Terminate the session and delete Remember Me cookie & DB token
     */
    public function logout(): void
    {
        if ($this->isLoggingOut) {
            return;
        }
        $this->isLoggingOut = true;

        try {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                if (!headers_sent()) {
                    @session_name($this->securityConfig['session_name'] ?? 'CONVOTA_SESSID');
                }
                @session_start();
            }

            $user = $_SESSION['convota_user'] ?? null;
            if ($user && $this->audit) {
                $this->audit->log('user_logout', $user['id'] ?? null, $user['organization_id'] ?? null);
            }

            // Always delete Remember Me DB token and expire cookie on logout
            $this->clearRememberCookie();

            $_SESSION = [];
            if (ini_get("session.use_cookies") && !headers_sent()) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_destroy();
            }
        } finally {
            $this->isLoggingOut = false;
        }
    }

    /**
     * Get current authenticated user session data (auto-restoring Remember Me cookie if present)
     */
    public function user(): ?array
    {
        $this->startSession();
        if (empty($_SESSION['convota_user']) && empty($_SESSION['convota_org_auth']) && empty($_SESSION['convota_proxy_auth'])) {
            $this->restoreFromRememberCookie();
        }
        return $_SESSION['convota_user'] ?? null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function isAdmin(): bool
    {
        $u = $this->user();
        return $u && $u['system_role'] === 'admin';
    }

    public function isPresident(): bool
    {
        $u = $this->user();
        return $u && ($u['system_role'] === 'admin' || $u['system_role'] === 'president');
    }

    /**
     * Hash password with Argon2id or fallback
     */
    public static function hashPassword(string $password): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash($password, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost' => 4,
                'threads' => 2
            ]);
        }
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Generate password reset token
     */
    public function generateResetToken(string $email): ?string
    {
        $user = $this->db->fetch("SELECT id FROM users WHERE LOWER(email) = ? AND is_active = 1", [strtolower(trim($email))]);
        if (!$user) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $expires = gmdate('Y-m-d H:i:s', time() + 86400); // 24 hours

        $this->db->execute("
            UPDATE users SET reset_token = ?, reset_token_expires_at = ? WHERE id = ?
        ", [$token, $expires, $user['id']]);

        return $token;
    }

    /**
     * Reset password using a valid reset token
     */
    public function resetPasswordWithToken(string $token, string $newPassword): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $user = $this->db->fetch("
            SELECT id, email, organization_id FROM users
            WHERE reset_token = ? AND reset_token_expires_at > ? AND is_active = 1
        ", [$token, $now]);

        if (!$user) {
            return false;
        }

        $newHash = self::hashPassword($newPassword);
        $this->db->execute("
            UPDATE users
            SET password_hash = ?, reset_token = NULL, reset_token_expires_at = NULL, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ", [$newHash, $user['id']]);

        // Revoke all persistent credentials on password reset (OWASP A07.1)
        $hasRemember = $this->db->fetch("SELECT name FROM sqlite_master WHERE type='table' AND name='remember_tokens'");
        if ($hasRemember) {
            $this->db->execute("DELETE FROM remember_tokens WHERE user_id = ?", [(int)$user['id']]);
        }
        $hasApiTokens = $this->db->fetch("SELECT name FROM sqlite_master WHERE type='table' AND name='api_tokens'");
        if ($hasApiTokens) {
            $this->db->execute("DELETE FROM api_tokens WHERE user_id = ?", [(int)$user['id']]);
        }

        if ($this->audit) {
            $this->audit->log('password_reset_completed', (int)$user['id'], $user['organization_id'] ? (int)$user['organization_id'] : null);
        }

        return true;
    }

    /**
     * Change password for an authenticated user after verifying their current password.
     * Revokes all persistent credentials (Remember Me & Bearer API tokens) per OWASP A07.1.
     *
     * @return array{success: bool, error: string}
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        if ($userId <= 0) {
            return ['success' => false, 'error' => 'Δεν βρέθηκε συνδεδεμένος λογαριασμός χρήστη.'];
        }

        $user = $this->db->fetch("
            SELECT id, organization_id, password_hash FROM users
            WHERE id = ? AND is_active = 1
            LIMIT 1
        ", [$userId]);

        if (!$user) {
            return ['success' => false, 'error' => 'Ο λογαριασμός χρήστη δεν είναι ενεργός.'];
        }

        if ($currentPassword === '' || !password_verify($currentPassword, (string)$user['password_hash'])) {
            return ['success' => false, 'error' => 'Ο τρέχων κωδικός πρόσβασης δεν είναι σωστός.'];
        }

        if (mb_strlen($newPassword, 'UTF-8') < 8) {
            return ['success' => false, 'error' => 'Ο νέος κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.'];
        }

        if (hash_equals($currentPassword, $newPassword)) {
            return ['success' => false, 'error' => 'Ο νέος κωδικός πρέπει να διαφέρει από τον τρέχοντα.'];
        }

        $newHash = self::hashPassword($newPassword);
        $this->db->execute("
            UPDATE users
            SET password_hash = ?, reset_token = NULL, reset_token_expires_at = NULL, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ", [$newHash, $userId]);

        // Revoke all persistent credentials on password change (OWASP A07.1)
        $hasRemember = $this->db->fetch("SELECT name FROM sqlite_master WHERE type='table' AND name='remember_tokens'");
        if ($hasRemember) {
            $this->db->execute("DELETE FROM remember_tokens WHERE user_id = ?", [$userId]);
        }
        $hasApiTokens = $this->db->fetch("SELECT name FROM sqlite_master WHERE type='table' AND name='api_tokens'");
        if ($hasApiTokens) {
            $this->db->execute("DELETE FROM api_tokens WHERE user_id = ?", [$userId]);
        }

        if ($this->audit) {
            $this->audit->log('password_changed', $userId, $user['organization_id'] ? (int)$user['organization_id'] : null);
        }

        return ['success' => true, 'error' => ''];
    }
}
