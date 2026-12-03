<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Authentication Controller
 * Handles login, student registration, password reset, and secure logout.
 */
class AuthController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Display Login Form (GET /login)
     */
    public function showLogin(): void
    {
        Auth::requireGuest();

        $this->view('auth/login', [
            'pageTitle' => 'Log In | ' . APP_NAME,
        ], 'public');
    }

    /**
     * Process Login Submission (POST /login)
     */
    public function login(): void
    {
        Auth::requireGuest();
        $this->requireCsrf();

        $email = strtolower((string) $this->post('email', ''));
        $password = $this->rawPost('password');

        $this->setOldInput(['email' => $email]);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            Auth::setFlash('danger', 'Please enter a valid email address and password.');
            $this->redirect('/login');
        }

        $user = $this->userModel->verifyCredentials($email, $password);

        if ($user === null) {
            $this->logActivity('login_failed', 'users', null, 'Failed login attempt for email: ' . $email);
            Auth::setFlash('danger', 'Invalid email address or password.');
            $this->redirect('/login');
        }

        if (($user['status'] ?? '') !== 'active') {
            $this->logActivity('login_blocked', 'users', (int) $user['id'], 'Blocked login for non-active account: ' . $user['status']);
            Auth::setFlash('warning', 'Your account is currently ' . $user['status'] . '. Please contact the system administrator.');
            $this->redirect('/login');
        }

        $this->clearOldInput();
        $this->userModel->updateLastLogin((int) $user['id']);
        Auth::login($user);

        $this->logActivity('login_success', 'users', (int) $user['id'], 'User logged in with role: ' . $user['role']);
        Auth::setFlash('success', 'Welcome back, ' . ($user['first_name'] ?: 'User') . '!');

        $this->redirect(Auth::dashboardPathForRole((string) $user['role']));
    }

    /**
     * Display Student Registration Form (GET /register)
     */
    public function showRegister(): void
    {
        Auth::requireGuest();

        if (!$this->isRegistrationAllowed()) {
            Auth::setFlash('warning', 'Public student registration is currently closed by the administrator.');
            $this->redirect('/login');
        }

        $this->view('auth/register', [
            'pageTitle' => 'Create Student Account | ' . APP_NAME,
        ], 'public');
    }

    /**
     * Process Student Registration (POST /register)
     */
    public function register(): void
    {
        Auth::requireGuest();
        $this->requireCsrf();

        if (!$this->isRegistrationAllowed()) {
            Auth::setFlash('warning', 'Public student registration is currently closed.');
            $this->redirect('/login');
        }

        $firstName = (string) $this->post('first_name', '');
        $lastName = (string) $this->post('last_name', '');
        $email = strtolower((string) $this->post('email', ''));
        $studentId = (string) $this->post('student_or_employee_id', '');
        $department = (string) $this->post('department', '');
        $password = $this->rawPost('password');
        $confirmPassword = $this->rawPost('confirm_password');

        $this->setOldInput([
            'first_name'             => $firstName,
            'last_name'              => $lastName,
            'email'                  => $email,
            'student_or_employee_id' => $studentId,
            'department'             => $department,
        ]);

        $errors = [];

        if (mb_strlen($firstName) < 2 || mb_strlen($firstName) > 80) {
            $errors[] = 'First name must be between 2 and 80 characters.';
        }
        if (mb_strlen($lastName) < 2 || mb_strlen($lastName) > 80) {
            $errors[] = 'Last name must be between 2 and 80 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid email address.';
        } elseif ($this->userModel->emailExists($email)) {
            $errors[] = 'An account with that email address already exists.';
        }
        if ($studentId !== '' && $this->userModel->idNumberExists($studentId)) {
            $errors[] = 'That Student ID number is already registered.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (!empty($errors)) {
            Auth::setFlash('danger', implode(' ', $errors));
            $this->redirect('/register');
        }

        $newUserId = $this->userModel->createWithProfile([
            'first_name'             => $firstName,
            'last_name'              => $lastName,
            'email'                  => $email,
            'student_or_employee_id' => $studentId,
            'department'             => $department,
            'password'               => $password,
            'role'                   => 'student', // Enforce student role on self-registration
            'status'                 => 'active',
        ]);

        $this->clearOldInput();
        $this->logActivity('user_registered', 'users', $newUserId, 'New student registered: ' . $email);

        Auth::setFlash('success', 'Your student account has been created! Please sign in.');
        $this->redirect('/login');
    }

    /**
     * Display Forgot Password Page (GET /forgot-password)
     */
    public function showForgotPassword(): void
    {
        Auth::requireGuest();

        $devResetUrl = $_SESSION['_dev_reset_url'] ?? null;
        unset($_SESSION['_dev_reset_url']);

        $this->view('auth/forgot-password', [
            'pageTitle'   => 'Forgot Password | ' . APP_NAME,
            'devResetUrl' => $devResetUrl,
        ], 'public');
    }

    /**
     * Generate a Password Reset Token (POST /forgot-password)
     */
    public function sendResetLink(): void
    {
        Auth::requireGuest();
        $this->requireCsrf();

        $email = strtolower((string) $this->post('email', ''));
        $this->setOldInput(['email' => $email]);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Auth::setFlash('danger', 'Please enter a valid email address.');
            $this->redirect('/forgot-password');
        }

        $user = $this->userModel->findByEmail($email);

        if ($user !== null && ($user['status'] ?? '') === 'active') {
            $rawToken = bin2hex(random_bytes(32));
            $expiry = defined('PASSWORD_RESET_EXPIRY_MINUTES') ? PASSWORD_RESET_EXPIRY_MINUTES : 60;
            $this->userModel->createPasswordReset((int) $user['id'], $rawToken, $expiry);

            $resetUrl = url('/reset-password/' . $rawToken);
            $this->logPasswordResetMail($email, $resetUrl);
            $this->logActivity('password_reset_requested', 'users', (int) $user['id'], 'Password reset token generated.');

            // In local development (XAMPP without SMTP), expose the local reset link cleanly for testing
            if (defined('APP_ENV') && APP_ENV === 'development') {
                $_SESSION['_dev_reset_url'] = $resetUrl;
            }
        }

        $this->clearOldInput();
        Auth::setFlash('info', 'If an active account matches that email, a password reset link has been generated.');
        $this->redirect('/forgot-password');
    }

    /**
     * Display Reset Password Form (GET /reset-password/{token})
     */
    public function showResetPassword(string $token): void
    {
        Auth::requireGuest();

        $resetRecord = $this->userModel->findValidPasswordReset($token);
        if ($resetRecord === null) {
            Auth::setFlash('danger', 'This password reset link is invalid or has expired.');
            $this->redirect('/forgot-password');
        }

        $this->view('auth/reset-password', [
            'pageTitle' => 'Set New Password | ' . APP_NAME,
            'token'     => $token,
            'email'     => $resetRecord['email'],
        ], 'public');
    }

    /**
     * Process Password Reset (POST /reset-password)
     */
    public function resetPassword(): void
    {
        Auth::requireGuest();
        $this->requireCsrf();

        $token = (string) $this->post('token', '');
        $password = $this->rawPost('password');
        $confirmPassword = $this->rawPost('confirm_password');

        $resetRecord = $this->userModel->findValidPasswordReset($token);
        if ($resetRecord === null) {
            Auth::setFlash('danger', 'This password reset link is invalid or has expired.');
            $this->redirect('/forgot-password');
        }

        if (strlen($password) < 8) {
            Auth::setFlash('danger', 'New password must be at least 8 characters long.');
            $this->redirect('/reset-password/' . urlencode($token));
        }

        if ($password !== $confirmPassword) {
            Auth::setFlash('danger', 'Passwords do not match.');
            $this->redirect('/reset-password/' . urlencode($token));
        }

        $this->userModel->consumePasswordReset(
            (int) $resetRecord['id'],
            (int) $resetRecord['user_id'],
            $password
        );

        $this->logActivity('password_reset_completed', 'users', (int) $resetRecord['user_id'], 'Password updated via reset token.');

        Auth::setFlash('success', 'Your password has been reset successfully. You may now log in.');
        $this->redirect('/login');
    }

    /**
     * Secure Logout (POST /logout)
     */
    public function logout(): void
    {
        if ($this->isPost()) {
            $this->requireCsrf();
        }

        $userId = Auth::id();
        if ($userId !== null) {
            $this->logActivity('logout', 'users', $userId, 'User logged out.');
        }

        Auth::logout();
        Auth::initSession();
        Auth::setFlash('info', 'You have been securely logged out.');
        $this->redirect('/login');
    }

    /**
     * Check system_settings to see if public registration is enabled.
     */
    private function isRegistrationAllowed(): bool
    {
        $row = Database::getInstance()->fetch(
            'SELECT setting_value FROM system_settings WHERE setting_key = \'allow_registration\' LIMIT 1'
        );

        if ($row === null) {
            return true;
        }

        return (string) $row['setting_value'] === '1';
    }

    /**
     * Log generated password reset links to storage/logs/mail.log for local XAMPP verification.
     */
    private function logPasswordResetMail(string $email, string $resetUrl): void
    {
        if (!defined('LOG_PATH')) {
            return;
        }

        if (!is_dir(LOG_PATH)) {
            @mkdir(LOG_PATH, 0755, true);
        }

        $entry = sprintf("[%s] Password Reset for %s => %s%s", date('Y-m-d H:i:s'), $email, $resetUrl, PHP_EOL);
        @file_put_contents(LOG_PATH . DIRECTORY_SEPARATOR . 'mail.log', $entry, FILE_APPEND | LOCK_EX);
    }
}