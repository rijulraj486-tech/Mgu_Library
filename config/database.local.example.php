<?php

// Copy to config/database.local.php for local development only. This file is
// ignored by Git. Production must use DB_* environment variables and a
// dedicated least-privilege MySQL account.
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'dbname' => 'mgu_library',
    'username' => 'mgu_library_app',
    'password' => 'replace-with-a-strong-local-password',
];
