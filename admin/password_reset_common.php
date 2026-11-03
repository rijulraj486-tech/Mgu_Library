<?php

require_once dirname(__DIR__) . '/config/session_helper.php';
require_once dirname(__DIR__) . '/config/security.php';

mgu_require_session();

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/mail_helper.php';

if (!function_exists('password_reset_csrf_token')) {
    function password_reset_csrf_token()
    {
        if (empty($_SESSION['password_reset_csrf_token'])) {
            $_SESSION['password_reset_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['password_reset_csrf_token'];
    }
}

if (!function_exists('password_reset_require_csrf')) {
    function password_reset_require_csrf()
    {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['password_reset_csrf_token']) || !hash_equals($_SESSION['password_reset_csrf_token'], $token)) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
    }
}

if (!function_exists('password_reset_build_url')) {
    function password_reset_build_url($path)
    {
        $admin_path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin')), '/');
        return mgu_absolute_url(ltrim($admin_path . '/' . ltrim((string) $path, '/'), '/'));
    }
}

if (!function_exists('ensure_admin_password_reset_tokens_table')) {
    function ensure_admin_password_reset_tokens_table(PDO $pdo)
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS admin_password_reset_tokens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                admin_id INT NOT NULL,
                selector VARCHAR(32) NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                request_ip VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_admin_password_reset_selector (selector),
                KEY idx_admin_password_reset_admin (admin_id),
                KEY idx_admin_password_reset_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

if (!function_exists('prune_admin_password_reset_tokens')) {
    function prune_admin_password_reset_tokens(PDO $pdo)
    {
        $pdo->prepare(
            'DELETE FROM admin_password_reset_tokens
             WHERE expires_at <= NOW()
                OR (used_at IS NOT NULL AND used_at <= DATE_SUB(NOW(), INTERVAL 7 DAY))'
        )->execute();
    }
}
