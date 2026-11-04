<?php

/**
 * Application-wide HTTP and request safeguards. This file intentionally has
 * no database or session dependency so it can be loaded at the very start of
 * every PHP request.
 */
if (!function_exists('mgu_send_security_headers')) {
    function mgu_send_security_headers(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), geolocation=(), microphone=()');

        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        if ($is_https) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}

if (!function_exists('mgu_rate_limit_key')) {
    function mgu_rate_limit_key(string $scope): string
    {
        // REMOTE_ADDR is used deliberately. X-Forwarded-For must only be
        // trusted after a proxy is explicitly configured as trusted.
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return hash('sha256', $scope . '|' . $ip);
    }
}

if (!function_exists('mgu_rate_limit_file')) {
    function mgu_rate_limit_file(string $scope): string
    {
        $directory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'mgu-library-rate-limits';
        if (!is_dir($directory)) {
            @mkdir($directory, 0700, true);
        }

        return $directory . DIRECTORY_SEPARATOR . hash('sha256', $scope) . '-' . mgu_rate_limit_key($scope) . '.json';
    }
}

if (!function_exists('mgu_rate_limit_read')) {
    function mgu_rate_limit_read($handle, int $window): array
    {
        rewind($handle);
        $raw = stream_get_contents($handle);
        $attempts = json_decode((string) $raw, true);
        $attempts = is_array($attempts) ? $attempts : [];
        $cutoff = time() - $window;

        return array_values(array_filter($attempts, static function ($attempt) use ($cutoff): bool {
            return is_int($attempt) && $attempt > $cutoff;
        }));
    }
}

if (!function_exists('mgu_rate_limit_retry_after')) {
    function mgu_rate_limit_retry_after(string $scope, int $maximum_attempts = 5, int $window = 900): int
    {
        $handle = @fopen(mgu_rate_limit_file($scope), 'c+');
        if (!$handle || !flock($handle, LOCK_EX)) {
            return 0; // Do not block legitimate users if local storage is unavailable.
        }

        $attempts = mgu_rate_limit_read($handle, $window);
        $retry_after = count($attempts) >= $maximum_attempts ? max(1, ($attempts[0] + $window) - time()) : 0;
        flock($handle, LOCK_UN);
        fclose($handle);
        return $retry_after;
    }
}

if (!function_exists('mgu_rate_limit_record_failure')) {
    function mgu_rate_limit_record_failure(string $scope, int $window = 900): void
    {
        $handle = @fopen(mgu_rate_limit_file($scope), 'c+');
        if (!$handle || !flock($handle, LOCK_EX)) {
            return;
        }

        $attempts = mgu_rate_limit_read($handle, $window);
        $attempts[] = time();
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($attempts));
        fflush($handle);
        @chmod(mgu_rate_limit_file($scope), 0600);
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

if (!function_exists('mgu_rate_limit_record_attempt')) {
    function mgu_rate_limit_record_attempt(string $scope, int $window = 900): void
    {
        mgu_rate_limit_record_failure($scope, $window);
    }
}

if (!function_exists('mgu_rate_limit_clear')) {
    function mgu_rate_limit_clear(string $scope): void
    {
        $file = mgu_rate_limit_file($scope);
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

mgu_send_security_headers();
