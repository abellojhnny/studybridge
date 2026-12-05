<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Base Controller
 * Provides view rendering, redirects, request input handling, CSRF checks, and audit logging.
 */
abstract class Controller
{
    /**
     * Render a view inside an optional layout template.
     *
     * @param string      $view   Relative view path inside app/views/ (e.g., 'public/home')
     * @param array       $data   Variables passed to the view and layout
     * @param string|null $layout Layout name inside app/views/layouts/ (or null for no layout)
     */
    protected function view(string $view, array $data = [], ?string $layout = 'public'): void
    {
        $normalizedView = str_replace(['..', '\\'], ['', '/'], ltrim($view, '/'));
        $viewFile = APP_PATH . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $normalizedView) . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException('View not found: ' . $normalizedView);
        }

        $authUser = Auth::user();
        $flashMessages = Auth::getFlash();

        $viewData = array_merge([
            'authUser'      => $authUser,
            'flashMessages' => $flashMessages,
            'pageTitle'     => APP_NAME . ' - ' . APP_TAGLINE,
        ], $data);

        $siteName = app_setting('site_name', APP_NAME);
        $siteTagline = app_setting('site_tagline', APP_TAGLINE);
        $viewData['siteName'] = $siteName;
        $viewData['siteTagline'] = $siteTagline;
        $viewData['siteSubtitle'] = app_setting('site_subtitle', APP_SUBTITLE);
        $viewData['pageTitle'] = str_replace(
            [APP_NAME, APP_TAGLINE],
            [$siteName, $siteTagline],
            (string) $viewData['pageTitle']
        );

        extract($viewData, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout !== null) {
            $normalizedLayout = str_replace(['..', '\\', '/'], '', $layout);
            $layoutFile = APP_PATH . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR
                . 'layouts' . DIRECTORY_SEPARATOR . $normalizedLayout . '.php';

            if (!is_file($layoutFile)) {
                throw new RuntimeException('Layout not found: ' . $normalizedLayout);
            }

            require $layoutFile;
            return;
        }

        echo $content;
    }

    /**
     * Return a JSON response with an HTTP status code.
     */
    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Redirect to an internal application path.
     */
    protected function redirect(string $path): void
    {
        $baseUrl = rtrim(BASE_URL, '/');
        $target = $baseUrl . '/' . ltrim($path, '/');
        header('Location: ' . $target);
        exit;
    }

    /**
     * Redirect back to the referring internal page or a fallback route.
     */
    protected function back(string $fallback = '/'): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $baseUrl = rtrim(BASE_URL, '/');

        if ($referer !== '' && str_starts_with($referer, $baseUrl)) {
            header('Location: ' . $referer);
            exit;
        }

        $this->redirect($fallback);
    }

    /**
     * Check request HTTP method.
     */
    protected function isPost(): bool
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function isGet(): bool
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
    }

    /**
     * Retrieve a trimmed POST input value.
     */
    protected function post(string $key, mixed $default = ''): mixed
    {
        if (!isset($_POST[$key])) {
            return $default;
        }

        $value = $_POST[$key];
        return is_string($value) ? trim($value) : $value;
    }

    /**
     * Retrieve a raw POST input value without trimming (useful for passwords).
     */
    protected function rawPost(string $key, string $default = ''): string
    {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
            return $default;
        }

        return $_POST[$key];
    }

    /**
     * Retrieve a trimmed GET query value.
     */
    protected function query(string $key, mixed $default = ''): mixed
    {
        if (!isset($_GET[$key])) {
            return $default;
        }

        $value = $_GET[$key];
        return is_string($value) ? trim($value) : $value;
    }

    /**
     * Validate CSRF token on state-changing requests.
     */
    protected function requireCsrf(): void
    {
        $tokenName = defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : '_csrf_token';
        $submittedToken = $_POST[$tokenName] ?? null;

        if (!Auth::verifyCsrf(is_string($submittedToken) ? $submittedToken : null)) {
            Auth::setFlash('danger', 'Your security token is invalid or expired. Please try again.');
            $this->back('/');
        }
    }

    /**
     * Save safe form input in session so forms can repopulate after validation errors.
     */
    protected function setOldInput(array $data): void
    {
        Auth::initSession();
        $excluded = ['password', 'confirm_password', 'current_password', 'new_password', CSRF_TOKEN_NAME];
        $safeData = [];

        foreach ($data as $key => $value) {
            if (!in_array((string) $key, $excluded, true) && (is_scalar($value) || $value === null)) {
                $safeData[$key] = (string) $value;
            }
        }

        $_SESSION['_old_input'] = $safeData;
    }

    /**
     * Clear saved old input from session.
     */
    protected function clearOldInput(): void
    {
        Auth::initSession();
        unset($_SESSION['_old_input']);
    }

    /**
     * Record an audit event in activity_logs.
     */
    protected function logActivity(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $description = null
    ): void {
        try {
            $db = Database::getInstance();
            $db->execute(
                'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent)
                 VALUES (:user_id, :action, :entity_type, :entity_id, :description, :ip_address, :user_agent)',
                [
                    'user_id'     => Auth::id(),
                    'action'      => mb_substr($action, 0, 100),
                    'entity_type' => $entityType !== null ? mb_substr($entityType, 0, 60) : null,
                    'entity_id'   => $entityId,
                    'description' => $description,
                    'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
                    'user_agent'  => isset($_SERVER['HTTP_USER_AGENT'])
                        ? mb_substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255)
                        : null,
                ]
            );
        } catch (Throwable $e) {
            // Keep primary application flow safe if audit logging fails
            if (defined('LOG_PATH')) {
                @file_put_contents(
                    LOG_PATH . DIRECTORY_SEPARATOR . 'error.log',
                    sprintf("[%s] Activity log error: %s%s", date('Y-m-d H:i:s'), $e->getMessage(), PHP_EOL),
                    FILE_APPEND | LOCK_EX
                );
            }
        }
    }
}
