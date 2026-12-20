<?php
declare(strict_types=1);

namespace Convota\Controllers;

use Convota\App;
use Convota\Security\Validator;

/**
 * Authentication Controller (Email/Password, Shared Hash, Password Reset)
 */
class AuthController
{
    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    /**
     * Show login page with dual tabs (Member Login & Common Organization Key)
     */
    public function login(): void
    {
        if ($this->app->getAuth()->check()) {
            redirect('/dashboard');
        }

        $activeTab = $_GET['tab'] ?? 'member';
        $this->app->render('auth/login', [
            'activeTab' => $activeTab
        ], 'auth_layout');
    }

    /**
     * Process standard user email + password login
     */
    public function processUserLogin(): void
    {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $rememberMe = !empty($_POST['remember_me']);

        $res = $this->app->getAuth()->login($email, $password, null, null, $rememberMe);

        if (!$res['success']) {
            $this->app->setFlash('danger', $res['error']);
            redirect('/login?tab=member');
        }

        $this->app->setFlash('success', "Καλώς ήρθατε, {$res['user']['name']}!");
        redirect('/dashboard');
    }

    /**
     * Process organization login via Common Access Hash
     * Hardened against URL credential leakage and session fixation
     */
    public function processHashLogin(): void
    {
        // Enforce strict anti-caching & zero-referrer leakage headers
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Referrer-Policy: no-referrer');
        }

        $hash = $_POST['hash'] ?? ($_GET['hash'] ?? '');
        if (empty($hash) && !empty($_SERVER['REQUEST_URI'])) {
            if (preg_match('#[?&]hash=([a-zA-Z0-9_-]+)#i', $_SERVER['REQUEST_URI'], $m)) {
                $hash = $m[1];
            } elseif (preg_match('#member_login\.sh&hash=([a-zA-Z0-9_-]+)#i', $_SERVER['REQUEST_URI'], $m)) {
                $hash = $m[1];
            }
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Web';
        $res = $this->app->getHashAuth()->loginWithHash($hash, $ip, $ua);

        if (!$res['success']) {
            $this->app->setFlash('danger', $res['error']);
            redirect('/login?tab=hash');
        }

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_regenerate_id(true);
        }

        $orgName = $res['organization']['organization_name'];
        $this->app->setFlash('success', "Authenticated as delegation for '{$orgName}'.");
        redirect('/organizations/portal');
    }


    /**
     * Password reset request (Forgot Password)
     */
    public function forgotPassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            if (Validator::isValidEmail($email)) {
                $token = $this->app->getAuth()->generateResetToken($email);
                if ($token) {
                    $user = $this->app->getDb()->fetch("SELECT id, organization_id, name, surname FROM users WHERE LOWER(email) = ?", [strtolower($email)]);
                    $name = $user ? "{$user['name']} {$user['surname']}" : 'Member';
                    $baseUrl = \Convota\App::discoverBaseUrl();
                    $userId = $user ? (int)$user['id'] : null;
                    $orgId = ($user && $user['organization_id']) ? (int)$user['organization_id'] : null;
                    $this->app->getMailer()->sendPasswordReset($email, $name, $token, $baseUrl, $userId, $orgId);
                }
            }
            // Always show friendly message to prevent email enumeration
            $this->app->setFlash('info', 'If an active account exists for that email, a password reset link has been dispatched.');
            redirect('/login');
        }

        $this->app->render('auth/forgot_password', [], 'auth_layout');
    }

    /**
     * Reset password using token
     */
    public function resetPassword(): void
    {
        $token = $_GET['token'] ?? ($_POST['token'] ?? '');
        if (empty($token)) {
            $this->app->setFlash('danger', 'Invalid or missing password reset token.');
            redirect('/login');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? '';

            if (mb_strlen($password, 'UTF-8') < 8) {
                $this->app->setFlash('danger', 'Password must be at least 8 characters long.');
                $this->app->render('auth/reset_password', ['token' => $token], 'auth_layout');
                return;
            }

            if ($password !== $passwordConfirm) {
                $this->app->setFlash('danger', 'Passwords do not match.');
                $this->app->render('auth/reset_password', ['token' => $token], 'auth_layout');
                return;
            }

            $success = $this->app->getAuth()->resetPasswordWithToken($token, $password);
            if (!$success) {
                $this->app->setFlash('danger', 'This password reset link has expired or is invalid.');
                redirect('/login');
            }

            $this->app->setFlash('success', 'Your password has been successfully updated. You may now sign in.');
            redirect('/login');
        }

        $this->app->render('auth/reset_password', ['token' => $token], 'auth_layout');
    }

    /**
     * Change password for a logged-in personal user account (verifies current password)
     */
    public function changePassword(): void
    {
        $user = $this->app->getAuth()->user();
        if (!$user) {
            $this->app->setFlash('warning', 'Η αλλαγή κωδικού είναι διαθέσιμη μόνο για συνδεδεμένους προσωπικούς λογαριασμούς.');
            redirect('/login');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $currentPassword = (string)($_POST['current_password'] ?? '');
            $newPassword = (string)($_POST['password'] ?? '');
            $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

            if ($currentPassword === '') {
                $this->app->setFlash('danger', 'Παρακαλούμε εισάγετε τον τρέχοντα κωδικό σας.');
                $this->app->render('auth/change_password', ['title' => 'Αλλαγή κωδικού'], 'layout');
                return;
            }

            if (mb_strlen($newPassword, 'UTF-8') < 8) {
                $this->app->setFlash('danger', 'Ο νέος κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.');
                $this->app->render('auth/change_password', ['title' => 'Αλλαγή κωδικού'], 'layout');
                return;
            }

            if ($newPassword !== $passwordConfirm) {
                $this->app->setFlash('danger', 'Ο νέος κωδικός και η επιβεβαίωση δεν ταιριάζουν.');
                $this->app->render('auth/change_password', ['title' => 'Αλλαγή κωδικού'], 'layout');
                return;
            }

            $auth = $this->app->getAuth();
            $result = $auth->changePassword((int)$user['id'], $currentPassword, $newPassword);
            if (!$result['success']) {
                $this->app->setFlash('danger', $result['error']);
                $this->app->render('auth/change_password', ['title' => 'Αλλαγή κωδικού'], 'layout');
                return;
            }

            $auth->clearRememberCookie();
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                session_regenerate_id(true);
            }

            $this->app->setFlash('success', 'Ο κωδικός πρόσβασης ενημερώθηκε με επιτυχία. Όλα τα αποθηκευμένα tokens και συσκευές «Να παραμείνω συνδεδεμένος» ανακλήθηκαν για λόγους ασφάλειας.');
            redirect('/dashboard');
        }

        $this->app->render('auth/change_password', ['title' => 'Αλλαγή κωδικού'], 'layout');
    }

    /**
     * Terminate user session
     */
    public function logout(): void
    {
        $this->app->getAuth()->logout();
        unset($_SESSION['convota_org_auth']);
        $this->app->setFlash('info', 'You have been safely signed out.');
        redirect('/login');
    }
}

