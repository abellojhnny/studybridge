<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Global Helper Functions
 * Shared utilities for XSS-safe output, URLs, form repopulation, formatting, and pagination.
 */

if (!function_exists('e')) {
    /**
     * Escape output safely for HTML rendering (XSS prevention).
     */
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /**
     * Generate a full application URL from a relative route path.
     */
    function url(string $path = '/'): string
    {
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        $trimmed = ltrim($path, '/');
        return $trimmed === '' ? $baseUrl . '/' : $baseUrl . '/' . $trimmed;
    }
}

if (!function_exists('asset')) {
    /**
     * Generate a URL for a file inside public/assets/.
     */
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('app_setting')) {
    /** Read a persisted platform setting once per request, falling back to its config default. */
    function app_setting(string $key, string $default = ''): string
    {
        static $settings = null;
        if ($settings === null) {
            $settings = [];
            try {
                foreach (Database::getInstance()->fetchAll('SELECT setting_key, setting_value FROM system_settings') as $row) {
                    $settings[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
                }
            } catch (Throwable) {
                // The config constants remain available when settings storage is unavailable.
            }
        }

        $value = trim((string) ($settings[$key] ?? ''));
        return $value !== '' ? $value : $default;
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Return a hidden CSRF token HTML input field.
     */
    function csrf_field(): string
    {
        return Auth::csrfField();
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Return the current CSRF token string.
     */
    function csrf_token(): string
    {
        return Auth::csrfToken();
    }
}

if (!function_exists('old')) {
    /**
     * Retrieve previously submitted form input after a validation redirect.
     */
    function old(string $key, string $default = ''): string
    {
        if (isset($_SESSION['_old_input'][$key])) {
            return (string) $_SESSION['_old_input'][$key];
        }
        return $default;
    }
}

if (!function_exists('clear_old_input')) {
    /**
     * Clear saved old form input from session after rendering a view.
     */
    function clear_old_input(): void
    {
        unset($_SESSION['_old_input']);
    }
}

if (!function_exists('current_path')) {
    /**
     * Get the current normalized application route path.
     */
    function current_path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $rawPath = (string) (parse_url($uri, PHP_URL_PATH) ?? '/');
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $baseDir = rtrim(dirname($scriptName), '/');

        if ($baseDir !== '' && $baseDir !== '/' && str_starts_with($rawPath, $baseDir)) {
            $rawPath = substr($rawPath, strlen($baseDir));
        }

        if (str_starts_with($rawPath, '/index.php')) {
            $rawPath = substr($rawPath, strlen('/index.php'));
        }

        $normalized = '/' . trim($rawPath, '/');
        return $normalized === '//' ? '/' : $normalized;
    }
}

if (!function_exists('is_active_route')) {
    /**
     * Check if the current route matches a given path or prefix (for active nav links).
     */
    function is_active_route(string $path, bool $exact = false): bool
    {
        $current = current_path();
        $target = '/' . trim($path, '/');
        if ($target === '//') {
            $target = '/';
        }

        if ($exact || $target === '/') {
            return $current === $target;
        }

        return $current === $target || str_starts_with($current, $target . '/');
    }
}

if (!function_exists('format_date')) {
    /**
     * Format a date or datetime string safely.
     */
    function format_date(?string $datetime, string $format = 'M d, Y'): string
    {
        if ($datetime === null || trim($datetime) === '') {
            return '—';
        }

        $timestamp = strtotime($datetime);
        return $timestamp === false ? '—' : date($format, $timestamp);
    }
}

if (!function_exists('format_datetime')) {
    /**
     * Format a datetime string with time safely.
     */
    function format_datetime(?string $datetime, string $format = 'M d, Y g:i A'): string
    {
        return format_date($datetime, $format);
    }
}

if (!function_exists('format_bytes')) {
    /**
     * Convert a file size in bytes into a human-readable string.
     */
    function format_bytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        $units = ['KB', 'MB', 'GB'];
        $size = $bytes / 1024;
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 2) . ' ' . $units[$unitIndex];
    }
}

if (!function_exists('slugify')) {
    /**
     * Convert text into a URL-friendly slug.
     */
    function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return $slug !== '' ? $slug : 'item';
    }
}

if (!function_exists('paginate_meta')) {
    /**
     * Calculate safe pagination metadata (offset, total pages, bounds).
     */
    function paginate_meta(int $totalItems, int $currentPage, int $perPage = 12): array
    {
        $perPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = max(1, min($currentPage, $totalPages));
        $offset = ($currentPage - 1) * $perPage;

        return [
            'total_items'  => $totalItems,
            'per_page'     => $perPage,
            'current_page' => $currentPage,
            'total_pages'  => $totalPages,
            'offset'       => $offset,
            'has_prev'     => $currentPage > 1,
            'has_next'     => $currentPage < $totalPages,
        ];
    }
}
