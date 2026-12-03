<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - HTTP Router
 * Maps incoming GET/POST URLs (including dynamic route parameters) to controller actions.
 */
class Router
{
    /** @var array<string, array<int, array{pattern: string, regex: string, handler: array|callable}>> */
    private array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    /**
     * Register a GET route.
     */
    public function get(string $path, array|callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * Register a POST route.
     */
    public function post(string $path, array|callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * Compile a route pattern (e.g., /courses/{slug}) into a regex and store it.
     */
    private function addRoute(string $method, string $path, array|callable $handler): void
    {
        $normalizedPath = $this->normalizePath($path);

        // Convert placeholders like {id} or {slug} into named regex capture groups
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static fn(array $matches): string => '(?P<' . $matches[1] . '>[^/]+)',
            $normalizedPath
        );

        $this->routes[$method][] = [
            'pattern' => $normalizedPath,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    /**
     * Dispatch the current HTTP request to the matching route handler.
     */
    public function dispatch(?string $requestUri = null, ?string $requestMethod = null): void
    {
        $method = strtoupper($requestMethod ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $path = $this->resolvePath($requestUri);

        if (!isset($this->routes[$method])) {
            $this->renderErrorPage(405, 'Method Not Allowed', 'The requested HTTP method is not supported.');
            return;
        }

        foreach ($this->routes[$method] as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = urldecode((string) $value);
                    }
                }

                $this->invokeHandler($route['handler'], $params);
                return;
            }
        }

        $this->renderErrorPage(404, 'Page Not Found', 'The page you are looking for could not be found.');
    }

    /**
     * Extract clean application route path relative to public/index.php.
     */
    public function resolvePath(?string $requestUri = null): string
    {
        $uri = $requestUri ?? ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = (string) (parse_url($uri, PHP_URL_PATH) ?? '/');

        // Strip base directory (e.g., /studybridge/public) automatically
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $baseDir = rtrim(dirname($scriptName), '/');

        if ($baseDir !== '' && $baseDir !== '/' && str_starts_with($rawPath, $baseDir)) {
            $rawPath = substr($rawPath, strlen($baseDir));
        }

        // Strip /index.php if accessed directly without mod_rewrite
        if (str_starts_with($rawPath, '/index.php')) {
            $rawPath = substr($rawPath, strlen('/index.php'));
        }

        return $this->normalizePath($rawPath);
    }

    /**
     * Normalize path to start with "/" and omit trailing slashes (except root "/").
     */
    private function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '//' ? '/' : $trimmed;
    }

    /**
     * Invoke either a [ControllerClass, method] pair or a closure handler.
     */
    private function invokeHandler(array|callable $handler, array $params): void
    {
        if (is_callable($handler)) {
            $handler(...array_values($params));
            return;
        }

        if (count($handler) !== 2) {
            throw new RuntimeException('Invalid route handler format.');
        }

        [$controllerClass, $method] = $handler;

        if (!class_exists($controllerClass)) {
            throw new RuntimeException('Controller class not found: ' . $controllerClass);
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $method)) {
            throw new RuntimeException("Controller method {$controllerClass}::{$method}() does not exist.");
        }

        // Safely map and type-cast route parameters (e.g., int $id)
        $reflection = new ReflectionMethod($controller, $method);
        $orderedArgs = [];

        foreach ($reflection->getParameters() as $reflectionParam) {
            $paramName = $reflectionParam->getName();

            if (array_key_exists($paramName, $params)) {
                $value = $params[$paramName];
            } elseif (!empty($params)) {
                $value = array_shift($params);
            } elseif ($reflectionParam->isDefaultValueAvailable()) {
                $value = $reflectionParam->getDefaultValue();
            } else {
                throw new RuntimeException("Missing required route parameter: {$paramName}");
            }

            $type = $reflectionParam->getType();
            if ($type instanceof ReflectionNamedType && $type->getName() === 'int') {
                if (!ctype_digit((string) $value)) {
                    $this->renderErrorPage(404, 'Page Not Found', 'Invalid resource identifier.');
                    return;
                }
                $value = (int) $value;
            }

            $orderedArgs[] = $value;
        }

        $controller->{$method}(...$orderedArgs);
    }

    /**
     * Render an error view if available, or a clean fallback HTML response.
     */
    public function renderErrorPage(int $statusCode, string $title, string $message): void
    {
        http_response_code($statusCode);

        $errorView = defined('APP_PATH')
            ? APP_PATH . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'errors' . DIRECTORY_SEPARATOR . $statusCode . '.php'
            : '';

        if ($errorView !== '' && is_file($errorView)) {
            $errorTitle = $title;
            $errorMessage = $message;
            require $errorView;
            return;
        }

        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $homeUrl = defined('BASE_URL') ? htmlspecialchars(BASE_URL . '/', ENT_QUOTES, 'UTF-8') : '/';

        echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$statusCode} - {$safeTitle} | STUDYBRIDGE</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: #ffffff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08); max-width: 460px; text-align: center; }
        .code { font-size: 3rem; font-weight: 700; color: #14532d; margin: 0; }
        h1 { font-size: 1.35rem; margin: 0.5rem 0; }
        p { color: #475569; line-height: 1.5; margin-bottom: 1.5rem; }
        a { display: inline-block; background: #0f172a; color: #ffffff; text-decoration: none; padding: 0.65rem 1.25rem; border-radius: 8px; font-weight: 600; }
        a:hover { background: #14532d; }
    </style>
</head>
<body>
    <div class="card">
        <p class="code">{$statusCode}</p>
        <h1>{$safeTitle}</h1>
        <p>{$safeMessage}</p>
        <a href="{$homeUrl}">Return to Home</a>
    </div>
</body>
</html>
HTML;
    }
}