<?php

if (!function_exists('mgu_upload_file')) {
    /**
     * Validate an uploaded file by its detected MIME type and store it using
     * a server-generated name. Returns the filename, an empty string when no
     * file was provided, or false when validation/storage fails.
     */
    function mgu_upload_file(array $file, string $directory, array $mime_extensions, int $max_bytes = 5242880)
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
        if (!isset($mime_extensions[$mime])) {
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
    function mgu_uploaded_file_is_allowed(array $file, array $mime_extensions, int $max_bytes = 5242880): bool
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
        return isset($mime_extensions[(string) $finfo->file($file['tmp_name'])]);
    }
}

if (!function_exists('mgu_upload_image_file')) {
    /**
     * Store a real raster image under a random server-side filename. File
     * extensions supplied by a browser are never trusted.
     */
    function mgu_upload_image_file(array $file, string $directory, int $max_bytes = 2097152)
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
