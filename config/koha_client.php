<?php

require_once __DIR__ . '/session_helper.php';

if (!function_exists('koha_config')) {
    function koha_config()
    {
        static $config = null;
        if ($config === null) {
            $config = require __DIR__ . '/koha.php';
        }
        return $config;
    }
}

if (!function_exists('koha_is_configured')) {
    function koha_is_configured()
    {
        $config = koha_config();
        return trim((string) ($config['base_url'] ?? '')) !== ''
            && trim((string) ($config['client_id'] ?? '')) !== ''
            && trim((string) ($config['client_secret'] ?? '')) !== '';
    }
}

if (!function_exists('koha_build_url')) {
    function koha_build_url($path)
    {
        $config = koha_config();
        $base_url = rtrim((string) ($config['base_url'] ?? ''), '/');
        $path = '/' . ltrim((string) $path, '/');

        if (strpos($path, '/api/v1/') !== 0 && $path !== '/api/v1') {
            $path = '/api/v1' . $path;
        }

        return $base_url . $path;
    }
}

if (!function_exists('koha_json_decode')) {
    function koha_json_decode($body)
    {
        $decoded = json_decode((string) $body, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }
}

if (!function_exists('koha_token')) {
    function koha_token($force_refresh = false)
    {
        mgu_require_session();

        if (!$force_refresh && !empty($_SESSION['koha_access_token']) && !empty($_SESSION['koha_access_token_expires_at'])) {
            if ((int) $_SESSION['koha_access_token_expires_at'] > time() + 60) {
                return $_SESSION['koha_access_token'];
            }
        }

        $config = koha_config();
        if (!koha_is_configured()) {
            throw new RuntimeException('Koha integration is not configured.');
        }

        $ch = curl_init(koha_build_url('/oauth/token'));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['grant_type' => 'client_credentials']),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => max(5, (int) ($config['timeout'] ?? 20)),
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/x-www-form-urlencoded',
                'Authorization: Basic ' . base64_encode($config['client_id'] . ':' . $config['client_secret']),
            ],
            CURLOPT_SSL_VERIFYPEER => !empty($config['verify_tls']),
            CURLOPT_SSL_VERIFYHOST => !empty($config['verify_tls']) ? 2 : 0,
        ]);

        $body = curl_exec($ch);
        $curl_error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($body === false || $status < 200 || $status >= 300) {
            throw new RuntimeException('Unable to authenticate with Koha. HTTP ' . $status . ($curl_error ? ': ' . $curl_error : ''));
        }

        $payload = koha_json_decode($body);
        if (empty($payload['access_token'])) {
            throw new RuntimeException('Koha did not return an access token.');
        }

        $_SESSION['koha_access_token'] = $payload['access_token'];
        $_SESSION['koha_access_token_expires_at'] = time() + (int) ($payload['expires_in'] ?? 3600);

        return $_SESSION['koha_access_token'];
    }
}

if (!function_exists('koha_request')) {
    function koha_request($method, $path, array $payload = null, array $headers = [], $retry = true)
    {
        $config = koha_config();
        $method = strtoupper((string) $method);
        $request_headers = array_merge([
            'Accept: application/json',
            'Authorization: Bearer ' . koha_token(false),
        ], $headers);

        if (!empty($config['library_id'])) {
            $request_headers[] = 'x-koha-library: ' . $config['library_id'];
        }

        $ch = curl_init(koha_build_url($path));
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => max(5, (int) ($config['timeout'] ?? 20)),
            CURLOPT_HTTPHEADER => $request_headers,
            CURLOPT_SSL_VERIFYPEER => !empty($config['verify_tls']),
            CURLOPT_SSL_VERIFYHOST => !empty($config['verify_tls']) ? 2 : 0,
        ]);

        if ($payload !== null) {
            $request_headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_HTTPHEADER, $request_headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $body = curl_exec($ch);
        $curl_error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($status === 401 && $retry) {
            koha_token(true);
            return koha_request($method, $path, $payload, $headers, false);
        }

        $decoded = koha_json_decode($body);
        if ($body === false || $status < 200 || $status >= 300) {
            $message = is_array($decoded) && !empty($decoded['error']) ? $decoded['error'] : trim((string) $body);
            throw new RuntimeException('Koha request failed. HTTP ' . $status . ($message !== '' ? ': ' . $message : ($curl_error ? ': ' . $curl_error : '')));
        }

        return $decoded;
    }
}

if (!function_exists('koha_validate_password')) {
    function koha_validate_password($identifier, $password)
    {
        $identifier = trim((string) $identifier);
        $payload = [
            'identifier' => $identifier,
            'userid' => $identifier,
            'password' => (string) $password,
        ];

        return koha_request('POST', '/auth/password/validation', $payload);
    }
}

if (!function_exists('koha_get_patron')) {
    function koha_get_patron($patron_id)
    {
        return koha_request('GET', '/patrons/' . rawurlencode((string) $patron_id));
    }
}

if (!function_exists('koha_find_patron_by_cardnumber')) {
    function koha_find_patron_by_cardnumber($cardnumber)
    {
        $cardnumber = trim((string) $cardnumber);
        if ($cardnumber === '') {
            return null;
        }

        $query = rawurlencode(json_encode(['cardnumber' => $cardnumber]));
        $result = koha_request('GET', '/patrons?q=' . $query);

        if (is_array($result) && isset($result[0]) && is_array($result[0])) {
            return $result[0];
        }

        return null;
    }
}

if (!function_exists('koha_get_patron_checkouts')) {
    function koha_get_patron_checkouts($patron_id)
    {
        $headers = ['x-koha-embed: item,biblio,library'];
        $result = koha_request('GET', '/patrons/' . rawurlencode((string) $patron_id) . '/checkouts', null, $headers);
        return is_array($result) ? $result : [];
    }
}

if (!function_exists('koha_get_patron_account')) {
    function koha_get_patron_account($patron_id)
    {
        $result = koha_request('GET', '/patrons/' . rawurlencode((string) $patron_id) . '/account');
        return is_array($result) ? $result : [];
    }
}

if (!function_exists('koha_account_balance')) {
    function koha_account_balance(array $account)
    {
        foreach (['balance', 'outstanding_balance', 'total_outstanding', 'amountoutstanding'] as $key) {
            if (isset($account[$key]) && is_numeric($account[$key])) {
                return (float) $account[$key];
            }
        }

        $sum = 0.0;
        foreach (['debits', 'outstanding_debits', 'lines'] as $list_key) {
            if (empty($account[$list_key]) || !is_array($account[$list_key])) {
                continue;
            }
            foreach ($account[$list_key] as $line) {
                if (is_array($line) && isset($line['amountoutstanding']) && is_numeric($line['amountoutstanding'])) {
                    $sum += (float) $line['amountoutstanding'];
                }
            }
        }
        return $sum;
    }
}

if (!function_exists('koha_checkout_title')) {
    function koha_checkout_title(array $checkout)
    {
        foreach ([
            ['item', 'biblio', 'title'],
            ['item', 'title'],
            ['biblio', 'title'],
        ] as $path) {
            $value = $checkout;
            foreach ($path as $part) {
                if (!is_array($value) || !array_key_exists($part, $value)) {
                    $value = null;
                    break;
                }
                $value = $value[$part];
            }
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return 'Library item #' . (string) ($checkout['item_id'] ?? $checkout['checkout_id'] ?? '');
    }
}

if (!function_exists('koha_no_due_summary')) {
    function koha_no_due_summary($patron_id)
    {
        $patron = koha_get_patron($patron_id);
        $checkouts = koha_get_patron_checkouts($patron_id);
        $account = koha_get_patron_account($patron_id);
        $balance = koha_account_balance($account);

        return [
            'patron' => $patron,
            'checkouts' => $checkouts,
            'account' => $account,
            'balance' => $balance,
            'eligible' => count($checkouts) === 0 && $balance <= 0.0,
        ];
    }
}

if (!function_exists('koha_no_due_summary_by_cardnumber')) {
    function koha_no_due_summary_by_cardnumber($cardnumber)
    {
        $patron = koha_find_patron_by_cardnumber($cardnumber);
        if (!$patron || empty($patron['patron_id'])) {
            return [
                'patron' => null,
                'checkouts' => [],
                'account' => [],
                'balance' => 0.0,
                'eligible' => false,
                'not_found' => true,
            ];
        }

        return koha_no_due_summary($patron['patron_id']);
    }
}
