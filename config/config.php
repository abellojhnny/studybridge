<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Central Application & Database Configuration
 * Tagline: Connect. Learn. Grow.
 */

// Prevent direct access if invoked outside the application bootstrap
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'config.php') {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

// -----------------------------------------------------------------------------
// Environment & Error Reporting
// -----------------------------------------------------------------------------
define('APP_ENV', 'development'); // Change to 'production' before live deployment

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

date_default_timezone_set('Asia/Manila');

// -----------------------------------------------------------------------------
// Application Identity & URLs
// -----------------------------------------------------------------------------
define('APP_NAME', 'STUDYBRIDGE');
define('APP_SUBTITLE', 'Smart Academic Learning and Resource Management System');
define('APP_TAGLINE', 'Connect. Learn. Grow.');
define('APP_VERSION', '1.0.0');

// Update BASE_URL if your folder name or virtual host differs
define('BASE_URL', 'http://localhost/studybridge/public');

// -----------------------------------------------------------------------------
// Filesystem Paths
// -----------------------------------------------------------------------------
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');
define('CONFIG_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'config');
define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');
define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
define('LOG_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs');
define('UPLOAD_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Protected upload subdirectories (outside public web root)
define('MATERIAL_UPLOAD_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'materials');
define('SUBMISSION_UPLOAD_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'submissions');
define('AVATAR_UPLOAD_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'avatars');
define('COURSE_THUMB_UPLOAD_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'courses');

// Public profile picture upload folder (public/uploads/profiles/)
define('PROFILE_UPLOAD_PATH', PUBLIC_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profiles');
define('COURSE_COVER_UPLOAD_PATH', PUBLIC_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'course-covers');

// -----------------------------------------------------------------------------
// Database Configuration (MySQL / MariaDB via PDO)
// -----------------------------------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'studybridge_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP MySQL password is empty
define('DB_CHARSET', 'utf8mb4');

// -----------------------------------------------------------------------------
// Security & Session Settings
// -----------------------------------------------------------------------------
define('SESSION_NAME', 'STUDYBRIDGE_SESSID');
define('SESSION_LIFETIME', 7200); // 2 hours in seconds
define('CSRF_TOKEN_NAME', '_csrf_token');
define('PASSWORD_RESET_EXPIRY_MINUTES', 60);

// -----------------------------------------------------------------------------
// File Upload Constraints
// -----------------------------------------------------------------------------
define('MAX_MATERIAL_SIZE', 10 * 1024 * 1024);   // 10 MB
define('MAX_SUBMISSION_SIZE', 10 * 1024 * 1024); // 10 MB
define('MAX_AVATAR_SIZE', 2 * 1024 * 1024);      // 2 MB
define('MAX_COURSE_COVER_SIZE', 5 * 1024 * 1024); // 5 MB

define('ALLOWED_MATERIAL_EXTENSIONS', [
    'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip'
]);

define('ALLOWED_SUBMISSION_EXTENSIONS', [
    'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip'
]);

define('ALLOWED_IMAGE_EXTENSIONS', [
    'jpg', 'jpeg', 'png', 'webp'
]);

// -----------------------------------------------------------------------------
// Pagination Settings
// -----------------------------------------------------------------------------
define('ITEMS_PER_PAGE', 12);
define('ADMIN_ITEMS_PER_PAGE', 15);

// -----------------------------------------------------------------------------
// Future AI Integration Configuration (Disabled by Default)
// Keeps core PHP MVC system 100% functional without an external AI API key.
// -----------------------------------------------------------------------------
define('AI_ENABLED', false);
define('AI_PROVIDER', '');
define('AI_API_KEY', '');
define('AI_ENDPOINT', '');
