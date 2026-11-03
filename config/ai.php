<?php
// config/ai.php
// AI settings for the public chatbot. Keep API keys out of browser code.

$config = [
    'provider' => 'openai',
    'api_key' => '',
    'model' => 'gpt-5-mini',
    'timeout' => 25,
    'max_output_tokens' => 450,
];

$local_paths = [
    '/opt/lampp/etc/mgu_library_ai.php',
    __DIR__ . '/ai.local.php',
    dirname(__DIR__) . '/ai.local.php',
    rtrim((string) getenv('HOME'), '/\\') . '/.mgu_library_ai.php',
];

foreach ($local_paths as $local_path) {
    if ($local_path && is_file($local_path)) {
        $local_config = require $local_path;
        if (is_array($local_config)) {
            $config = array_merge($config, array_filter($local_config, static function ($value) {
                return $value !== null && $value !== '';
            }));
        }
        break;
    }
}

$env_overrides = [
    'api_key' => getenv('OPENAI_API_KEY') ?: null,
    'model' => getenv('OPENAI_MODEL') ?: null,
    'timeout' => getenv('OPENAI_TIMEOUT') !== false && getenv('OPENAI_TIMEOUT') !== '' ? (int) getenv('OPENAI_TIMEOUT') : null,
    'max_output_tokens' => getenv('OPENAI_MAX_OUTPUT_TOKENS') !== false && getenv('OPENAI_MAX_OUTPUT_TOKENS') !== '' ? (int) getenv('OPENAI_MAX_OUTPUT_TOKENS') : null,
];

foreach ($env_overrides as $key => $value) {
    if ($value !== null && $value !== '') {
        $config[$key] = $value;
    }
}

return $config;
