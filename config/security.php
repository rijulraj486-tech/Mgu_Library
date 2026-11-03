<?php

require_once __DIR__ . '/session_helper.php';

if (!function_exists('mgu_form_csrf_token')) {
    function mgu_form_csrf_token(): string
    {
        mgu_require_session();

        if (empty($_SESSION['mgu_form_csrf_token'])) {
            $_SESSION['mgu_form_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['mgu_form_csrf_token'];
    }
}

if (!function_exists('mgu_require_form_csrf')) {
    function mgu_require_form_csrf(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['mgu_form_csrf_token']) || !hash_equals($_SESSION['mgu_form_csrf_token'], $token)) {
            http_response_code(403);
            exit('Invalid form request. Please refresh the page and try again.');
        }
    }
}

if (!function_exists('mgu_absolute_url')) {
    function mgu_absolute_url(string $path): string
    {
        $configured_url = rtrim((string) getenv('APP_URL'), '/');
        if ($configured_url !== '' && filter_var($configured_url, FILTER_VALIDATE_URL)) {
            return $configured_url . '/' . ltrim($path, '/');
        }

        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        // Never reflect invalid host-header characters into emailed links.
        if (!preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $host)) {
            $host = 'localhost';
        }

        return ($is_https ? 'https' : 'http') . '://' . $host . '/' . ltrim($path, '/');
    }
}
