<?php

/** Maximum permitted size for every uploaded image or document (5 MB). */
if (!defined('MGU_UPLOAD_MAX_BYTES')) {
    define('MGU_UPLOAD_MAX_BYTES', 5 * 1024 * 1024);
}

if (!function_exists('mgu_private_upload_directory')) {
    /**
     * New sensitive uploads belong outside the document root. Set
     * MGU_PRIVATE_STORAGE_PATH in production; the fallback suits XAMPP where
     * the project lives under xamppfiles/htdocs.
     */
    function mgu_private_upload_directory(string $namespace = 'memberships'): string
    {
        $root = rtrim((string) getenv('MGU_PRIVATE_STORAGE_PATH'), '/\\');
        if ($root === '') {
            $root = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'mgu-library';
        }
        return $root . DIRECTORY_SEPARATOR . trim($namespace, '/\\');
    }
}

if (!function_exists('mgu_upload_has_valid_signature')) {
    /** Verify magic bytes as well as the MIME type supplied by fileinfo. */
    function mgu_upload_has_valid_signature(string $path, string $mime): bool
    {
        $header = @file_get_contents($path, false, null, 0, 1024);
        if (!is_string($header)) {
            return false;
        }
        if ($mime === 'image/jpeg') {
            return strncmp($header, "\xFF\xD8\xFF", 3) === 0 && @getimagesize($path) !== false;
        }
        if ($mime === 'image/png') {
            return strncmp($header, "\x89PNG\r\n\x1A\n", 8) === 0 && @getimagesize($path) !== false;
        }
        if ($mime === 'application/pdf') {
            return strpos($header, '%PDF-') !== false;
        }
        return false;
    }
}

if (!function_exists('mgu_upload_file')) {
    /**
     * Validate an uploaded file by its detected MIME type and store it using
     * a server-generated name. Returns the filename, an empty string when no
     * file was provided, or false when validation/storage fails.
     */
    function mgu_upload_file(array $file, string $directory, array $mime_extensions, int $max_bytes = MGU_UPLOAD_MAX_BYTES)
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK
            || empty($file['tmp_name'])
            || !is_uploaded_file($file['tmp_name'])
            || (int) ($file['size'] ?? 0) < 1
            || (int) ($file['size'] ?? 0) > $max_bytes) {
            return false;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        if (!isset($mime_extensions[$mime]) || !mgu_upload_has_valid_signature((string) $file['tmp_name'], $mime)) {
            return false;
        }

        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            return false;
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $mime_extensions[$mime];
        if (!move_uploaded_file($file['tmp_name'], rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $filename)) {
            return false;
        }

        return $filename;
    }
}

if (!function_exists('mgu_uploaded_file_is_allowed')) {
    function mgu_uploaded_file_is_allowed(array $file, array $mime_extensions, int $max_bytes = MGU_UPLOAD_MAX_BYTES): bool
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return true;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK
            || empty($file['tmp_name'])
            || !is_uploaded_file($file['tmp_name'])
            || (int) ($file['size'] ?? 0) < 1
            || (int) ($file['size'] ?? 0) > $max_bytes) {
            return false;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        return isset($mime_extensions[$mime]) && mgu_upload_has_valid_signature((string) $file['tmp_name'], $mime);
    }
}

if (!function_exists('mgu_upload_image_file')) {
    /**
     * Store a real raster image under a random server-side filename. File
     * extensions supplied by a browser are never trusted.
     */
    function mgu_upload_image_file(array $file, string $directory, int $max_bytes = MGU_UPLOAD_MAX_BYTES)
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }

        $image_mimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        if (!mgu_uploaded_file_is_allowed($file, $image_mimes, $max_bytes)) {
            return false;
        }

        $image_info = @getimagesize((string) $file['tmp_name']);
        if ($image_info === false || !isset($image_mimes[$image_info['mime'] ?? ''])) {
            return false;
        }

        return mgu_upload_file($file, $directory, $image_mimes, $max_bytes);
    }
}

if (!function_exists('mgu_private_upload_key')) {
    /**
     * Returns the AES-256 key used for sensitive applicant documents. In
     * production MGU_UPLOAD_ENCRYPTION_KEY must be a base64-encoded 32-byte
     * secret supplied by the host environment. A local file is accepted only
     * for the XAMPP development installation and is ignored by Git.
     */
    function mgu_private_upload_key(): ?string
    {
        $encoded_key = trim((string) getenv('MGU_UPLOAD_ENCRYPTION_KEY'));
        if ($encoded_key === '') {
            $local_key_file = __DIR__ . '/upload_encryption_key.local.php';
            if (is_readable($local_key_file)) {
                $encoded_key = trim((string) require $local_key_file);
            }
        }

        $key = base64_decode($encoded_key, true);
        return is_string($key) && strlen($key) === 32 ? $key : null;
    }
}

if (!function_exists('mgu_upload_private_file')) {
    /**
     * Validates and encrypts a sensitive upload using AES-256-GCM. The
     * encrypted .enc object is safe to keep under a web root only because the
     * private directory is denied by Apache; it is served after decryption by
     * the authenticated document_download.php endpoint.
     */
    function mgu_upload_private_file(array $file, string $directory, array $mime_extensions, int $max_bytes = MGU_UPLOAD_MAX_BYTES)
    {
        if (!mgu_uploaded_file_is_allowed($file, $mime_extensions, $max_bytes)) {
            return false;
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }

        $key = mgu_private_upload_key();
        if ($key === null || !function_exists('openssl_encrypt')) {
            error_log('MGU private upload rejected: encryption key or OpenSSL is unavailable.');
            return false;
        }

        $plaintext = @file_get_contents((string) $file['tmp_name']);
        if ($plaintext === false) {
            return false;
        }

        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false || strlen($tag) !== 16) {
            return false;
        }

        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            return false;
        }
        $filename = bin2hex(random_bytes(16)) . '.enc';
        $path = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $filename;
        $payload = "MGUENC1" . $iv . $tag . $ciphertext;
        if (@file_put_contents($path, $payload, LOCK_EX) === false) {
            return false;
        }
        @chmod($path, 0600);
        return $filename;
    }
}

if (!function_exists('mgu_decrypt_private_file')) {
    /** Return decrypted content and its validated MIME type, or false. */
    function mgu_decrypt_private_file(string $path, array $allowed_mimes)
    {
        $key = mgu_private_upload_key();
        $payload = @file_get_contents($path);
        if ($key === null || $payload === false || strlen($payload) < 35 || substr($payload, 0, 7) !== 'MGUENC1') {
            return false;
        }

        $iv = substr($payload, 7, 12);
        $tag = substr($payload, 19, 16);
        $ciphertext = substr($payload, 35);
        $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            return false;
        }
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($plaintext);
        if (!in_array($mime, $allowed_mimes, true)) {
            return false;
        }
        return ['content' => $plaintext, 'mime' => $mime];
    }
}
