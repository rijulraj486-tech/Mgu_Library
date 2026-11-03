<?php

// Copy this file to config/koha.local.php and fill in the values from MG Library Koha.
return [
    'base_url' => 'https://YOUR-KOHA-HOST',
    'client_id' => 'YOUR_KOHA_API_CLIENT_ID',
    'client_secret' => 'YOUR_KOHA_API_CLIENT_SECRET',
    'library_id' => '', // Optional Koha branch/library code.
    'verify_tls' => true,
    'timeout' => 20,
];
