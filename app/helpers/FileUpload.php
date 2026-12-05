<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Secure File Upload & Protected Download Helper
 */
class FileUpload
{
    /**
     * Allowed MIME types mapped by lowercase file extension.
     * Note: OpenXML formats (.docx, .pptx, .xlsx) may be detected by PHP fileinfo
     * either as specific OOXML MIME types or as application/zip / application/octet-stream.
     */
    private const EXTENSION_MIME_MAP = [
        'pdf'  => ['application/pdf'],
        'txt'  => ['text/plain'],
        'doc'  => ['application/msword', 'application/CDFV2', 'application/octet-stream'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/CDFV2', 'application/octet-stream'],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ],
        'xls'  => ['application/vnd.ms-excel', 'application/CDFV2', 'application/octet-stream'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ],
        'zip'  => ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /**
     * Validate and store an uploaded file safely outside the public web root.
     */
    public static function upload(
        array $file,
        string $destinationDir,
        array $allowedExtensions,
        int $maxBytes
    ): array {
        $validation = self::validateUploadPayload($file, $allowedExtensions, $maxBytes);
        if (!$validation['success']) {
            return $validation;
        }

        if (!self::ensureDirectory($destinationDir)) {
            return ['success' => false, 'error' => 'Server upload directory could not be created or is not writable. Check the storage/uploads folder permissions.'];
        }

        $extension = $validation['extension'];
        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $targetPath = rtrim($destinationDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
            return ['success' => false, 'error' => 'Failed to save uploaded file.'];
        }

        // Store path relative to UPLOAD_PATH for portability
        $relativePath = ltrim(str_replace(UPLOAD_PATH, '', $targetPath), DIRECTORY_SEPARATOR);
        $relativePath = str_replace('\\', '/', $relativePath);

        return [
            'success'       => true,
            'original_name' => $validation['original_name'],
            'stored_name'   => $storedName,
            'file_path'     => $relativePath,
            'extension'     => $extension,
            'mime_type'     => $validation['mime_type'],
            'file_size'     => $validation['file_size'],
        ];
    }

    /**
     * Validate and save a user profile picture inside public/uploads/profiles/.
     */
    public static function uploadProfileImage(array $file): array
    {
        $validation = self::validateUploadPayload($file, ALLOWED_IMAGE_EXTENSIONS, MAX_AVATAR_SIZE);
        if (!$validation['success']) {
            return $validation;
        }

        $destinationDir = PROFILE_UPLOAD_PATH;
        if (!self::ensureDirectory($destinationDir)) {
            return ['success' => false, 'error' => 'Profile upload directory (public/uploads/profiles/) could not be created or is not writable.'];
        }

        $extension = $validation['extension'];
        $storedName = 'profile_' . bin2hex(random_bytes(12)) . '.' . $extension;
        $targetPath = rtrim($destinationDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
            return ['success' => false, 'error' => 'Failed to save uploaded profile picture.'];
        }

        return [
            'success'       => true,
            'original_name' => $validation['original_name'],
            'stored_name'   => $storedName,
            'file_path'     => 'uploads/profiles/' . $storedName,
            'extension'     => $extension,
            'mime_type'     => $validation['mime_type'],
            'file_size'     => $validation['file_size'],
        ];
    }

    /** Validate and store a public course cover image. */
    public static function uploadCourseCover(array $file): array
    {
        $validation = self::validateUploadPayload($file, ['jpg', 'jpeg', 'png', 'webp'], MAX_COURSE_COVER_SIZE);
        if (!$validation['success']) return $validation;

        $imageInfo = @getimagesize((string) ($file['tmp_name'] ?? ''));
        if ($imageInfo === false || !in_array($imageInfo['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return ['success' => false, 'error' => 'The uploaded file is not a valid JPG, PNG, or WebP image.'];
        }

        if (!self::ensureDirectory(COURSE_COVER_UPLOAD_PATH)) {
            return ['success' => false, 'error' => 'The course cover upload folder could not be created or is not writable.'];
        }

        $extension = $validation['extension'];
        $storedName = 'course_' . bin2hex(random_bytes(16)) . '.' . $extension;
        $targetPath = COURSE_COVER_UPLOAD_PATH . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
            return ['success' => false, 'error' => 'Failed to save the course cover image.'];
        }

        return [
            'success' => true,
            'file_path' => 'uploads/course-covers/' . $storedName,
            'stored_name' => $storedName,
            'extension' => $extension,
            'mime_type' => $validation['mime_type'],
            'file_size' => $validation['file_size'],
        ];
    }

    /** Remove a course cover previously stored in the public cover folder. */
    public static function deleteCourseCover(?string $relativePath): void
    {
        if ($relativePath === null || !str_starts_with($relativePath, 'uploads/course-covers/')) return;
        $base = realpath(COURSE_COVER_UPLOAD_PATH);
        if ($base === false) return;
        $candidate = realpath($base . DIRECTORY_SEPARATOR . basename($relativePath));
        if ($candidate !== false && str_starts_with($candidate, $base . DIRECTORY_SEPARATOR) && is_file($candidate)) {
            @unlink($candidate);
        }
    }

    /**
     * Safely remove an old profile picture from public/uploads/profiles/ (or legacy storage/uploads/avatars/).
     */
    public static function deleteProfileImage(?string $relativePath): void
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return;
        }

        $cleanRelative = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');

        if (str_starts_with($cleanRelative, 'uploads/profiles/')) {
            $uploadsBase = realpath(PUBLIC_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profiles');
            if ($uploadsBase === false) {
                return;
            }

            $fileName = basename($cleanRelative);
            $candidate = realpath($uploadsBase . DIRECTORY_SEPARATOR . $fileName);
            if ($candidate !== false && str_starts_with($candidate, $uploadsBase) && is_file($candidate)) {
                @unlink($candidate);
            }
            return;
        }

        self::delete($cleanRelative);
    }

    /**
     * Resolve the public URL for a stored user avatar path.
     */
    public static function profileImageUrl(?string $avatarPath, ?int $userId = null): ?string
    {
        if ($avatarPath === null || trim($avatarPath) === '') {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', $avatarPath), '/');

        if (str_starts_with($clean, 'uploads/')) {
            return url($clean);
        }

        return $userId !== null ? url('/media/avatar/' . $userId) : null;
    }

    /**
     * Resolve a relative path under storage/uploads/ safely (prevents directory traversal).
     */
    public static function resolveStoragePath(?string $relativePath): ?string
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return null;
        }

        $baseReal = realpath(UPLOAD_PATH);
        if ($baseReal === false) {
            return null;
        }

        $cleanRelative = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        $candidate = $baseReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRelative);
        $realCandidate = realpath($candidate);

        if ($realCandidate === false || !str_starts_with($realCandidate, $baseReal) || !is_file($realCandidate)) {
            return null;
        }

        return $realCandidate;
    }

    /**
     * Stream a protected file as a forced attachment download.
     */
    public static function streamDownload(
        string $relativePath,
        string $downloadFilename,
        string $mimeType = 'application/octet-stream'
    ): void {
        $fullPath = self::resolveStoragePath($relativePath);
        if ($fullPath === null) {
            (new Router())->renderErrorPage(404, 'File Not Found', 'The requested file is unavailable on the server.');
            exit;
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $safeFilename = preg_replace('/[^a-zA-Z0-9._ -]/', '_', basename($downloadFilename)) ?: 'download';
        $size = filesize($fullPath);

        header('X-Content-Type-Options: nosniff');
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        header('Cache-Control: private, must-revalidate');
        header('Pragma: public');
        if ($size !== false) {
            header('Content-Length: ' . $size);
        }

        readfile($fullPath);
        exit;
    }

    /**
     * Stream an image stored under storage/uploads/ safely for inline display (e.g., legacy avatars).
     */
    public static function streamInlineImage(string $relativePath): void
    {
        $fullPath = self::resolveStoragePath($relativePath);
        if ($fullPath === null) {
            http_response_code(404);
            exit;
        }

        $mime = self::detectMimeType($fullPath);
        if (!str_starts_with($mime, 'image/')) {
            http_response_code(403);
            exit;
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Cache-Control: private, max-age=3600');
        $size = filesize($fullPath);
        if ($size !== false) {
            header('Content-Length: ' . $size);
        }

        readfile($fullPath);
        exit;
    }

    /**
     * Safely delete a stored file by its relative path inside storage/uploads/.
     */
    public static function delete(?string $relativePath): void
    {
        $fullPath = self::resolveStoragePath($relativePath);
        if ($fullPath !== null && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * Shared upload payload validation (error code, size, extension, and finfo MIME type).
     */
    private static function ensureDirectory(string $directory): bool
    {
        if (is_dir($directory)) {
            return is_writable($directory);
        }

        if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
            return false;
        }

        return is_writable($directory);
    }

    private static function validateUploadPayload(array $file, array $allowedExtensions, int $maxBytes): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['success' => false, 'error' => 'Invalid file upload payload.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => self::translateUploadError((int) $file['error'])];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['success' => false, 'error' => 'Uploaded file could not be verified.'];
        }

        $fileSize = (int) ($file['size'] ?? 0);
        if ($fileSize <= 0) {
            return ['success' => false, 'error' => 'Uploaded file cannot be empty.'];
        }

        if ($fileSize > $maxBytes) {
            return [
                'success' => false,
                'error'   => 'File exceeds the maximum allowed size of ' . format_bytes($maxBytes) . '.',
            ];
        }

        $originalName = basename((string) ($file['name'] ?? 'file'));
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));

        if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
            return [
                'success' => false,
                'error'   => 'Unsupported file type. Allowed formats: ' . strtoupper(implode(', ', $allowedExtensions)) . '.',
            ];
        }

        $detectedMime = self::detectMimeType($tmpPath);
        $allowedMimes = self::EXTENSION_MIME_MAP[$extension] ?? [];

        if ($detectedMime === '' || (!empty($allowedMimes) && !in_array($detectedMime, $allowedMimes, true))) {
            return [
                'success' => false,
                'error'   => 'File content does not match the allowed .' . $extension . ' format.',
            ];
        }

        return [
            'success'       => true,
            'original_name' => $originalName,
            'extension'     => $extension,
            'mime_type'     => $detectedMime,
            'file_size'     => $fileSize,
        ];
    }

    /**
     * Detect actual MIME type using PHP fileinfo.
     */
    private static function detectMimeType(string $filePath): string
    {
        if (!function_exists('finfo_open')) {
            return (string) (@mime_content_type($filePath) ?: '');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return '';
        }

        $mime = (string) (finfo_file($finfo, $filePath) ?: '');
        finfo_close($finfo);
        return $mime;
    }

    /**
     * Translate PHP file upload error codes into readable messages.
     */
    private static function translateUploadError(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the server upload size limit.',
            UPLOAD_ERR_PARTIAL                        => 'The file was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE                        => 'Please select a file to upload.',
            UPLOAD_ERR_NO_TMP_DIR                     => 'Server temporary upload folder is missing.',
            UPLOAD_ERR_CANT_WRITE                     => 'Server failed to write uploaded file to disk.',
            default                                   => 'An unexpected file upload error occurred.',
        };
    }
}
