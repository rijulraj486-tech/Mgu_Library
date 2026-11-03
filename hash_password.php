<?php
// hash_password.php
// CLI-only helper. Do not expose password helpers via the web.

if (php_sapi_name() !== 'cli') {
    http_response_code(404);
    exit;
}

$passwordToHash = $argv[1] ?? '';
if ($passwordToHash === '') {
    fwrite(STDERR, "Usage: php hash_password.php 'new-password'\n");
    exit(1);
}
$hashedPassword = password_hash($passwordToHash, PASSWORD_DEFAULT);

echo "Your new hashed password is:\n\n";
echo $hashedPassword . "\n";
