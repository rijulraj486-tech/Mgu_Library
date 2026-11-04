<?php

require_once __DIR__ . '/app_security.php';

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
        if (strtolower((string) getenv('APP_ENV')) === 'production' && !$is_https) {
            http_response_code(400);
            exit('A secure HTTPS connection is required.');
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_lifetime', '0');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $is_https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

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
                mgu_validate_authenticated_session();
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('mgu_end_session')) {
    function mgu_end_session(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?? '/',
                'domain' => $params['domain'] ?? '',
                'secure' => !empty($params['secure']),
                'httponly' => !empty($params['httponly']),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
}

if (!function_exists('mgu_validate_authenticated_session')) {
    function mgu_validate_authenticated_session(): void
    {
        $authenticated = !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['staff_logged_in']);
        if (!$authenticated) {
            return;
        }

        $now = time();
        $idle_timeout = max(300, (int) (getenv('SESSION_IDLE_TIMEOUT') ?: 1800));
        $absolute_timeout = max($idle_timeout, (int) (getenv('SESSION_ABSOLUTE_TIMEOUT') ?: 28800));
        $started_at = (int) ($_SESSION['auth_started_at'] ?? 0);
        $last_activity = (int) ($_SESSION['auth_last_activity'] ?? 0);

        if ($started_at === 0 || $last_activity === 0 || ($now - $started_at) > $absolute_timeout || ($now - $last_activity) > $idle_timeout) {
            mgu_end_session();
            return;
        }

        $user_agent_hash = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if (!empty($_SESSION['auth_user_agent_hash']) && !hash_equals((string) $_SESSION['auth_user_agent_hash'], $user_agent_hash)) {
            mgu_end_session();
            return;
        }

        $_SESSION['auth_last_activity'] = $now;
    }
}

if (!function_exists('mgu_mark_authenticated_session')) {
    function mgu_mark_authenticated_session(): void
    {
        $_SESSION['auth_started_at'] = time();
        $_SESSION['auth_last_activity'] = time();
        $_SESSION['auth_user_agent_hash'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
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
