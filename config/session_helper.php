<?php

if (!function_exists('mgu_normalize_session_save_path')) {
    function mgu_normalize_session_save_path($path)
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        $semicolon_position = strrpos($path, ';');
        if ($semicolon_position !== false) {
            $path = substr($path, $semicolon_position + 1);
        }

        return trim($path);
    }
}

if (!function_exists('mgu_start_session')) {
    function mgu_start_session()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return true;
        }

        // Keep authentication cookies out of JavaScript and prevent an
        // attacker supplied session id from being accepted. These settings
        // have to be applied before session_start().
        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        if ($is_https) {
            ini_set('session.cookie_secure', '1');
        }

        $candidate_paths = [
            '/Applications/XAMPP/xamppfiles/temp',
            mgu_normalize_session_save_path((string) session_save_path()),
            sys_get_temp_dir(),
            '/tmp',
        ];

        $seen_paths = [];

        foreach ($candidate_paths as $candidate_path) {
            $candidate_path = mgu_normalize_session_save_path($candidate_path);

            if ($candidate_path === '' || isset($seen_paths[$candidate_path])) {
                continue;
            }

            $seen_paths[$candidate_path] = true;

            if (!is_dir($candidate_path) || !is_writable($candidate_path)) {
                continue;
            }

            ini_set('session.save_path', $candidate_path);

            if (@session_start()) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('mgu_require_session')) {
    function mgu_require_session()
    {
        if (mgu_start_session()) {
            return;
        }

        http_response_code(500);
        exit('Unable to start session.');
    }
}
