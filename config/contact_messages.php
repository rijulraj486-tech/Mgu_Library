<?php
// config/contact_messages.php

if (!function_exists('ensure_contact_messages_table')) {
    function ensure_contact_messages_table(PDO $pdo)
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS contact_messages (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                email VARCHAR(190) NOT NULL,
                department VARCHAR(150) DEFAULT NULL,
                library_number VARCHAR(100) DEFAULT NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                reply_subject VARCHAR(255) DEFAULT NULL,
                reply_message TEXT DEFAULT NULL,
                replied_at DATETIME DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        $pdo->exec("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS reply_subject VARCHAR(255) DEFAULT NULL AFTER is_read");
        $pdo->exec("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS reply_message TEXT DEFAULT NULL AFTER reply_subject");
        $pdo->exec("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS replied_at DATETIME DEFAULT NULL AFTER reply_message");
    }
}

if (!function_exists('store_contact_message')) {
    function store_contact_message(PDO $pdo, array $payload)
    {
        ensure_contact_messages_table($pdo);

        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (name, email, department, library_number, subject, message) VALUES (?, ?, ?, ?, ?, ?)'
        );

        return $stmt->execute([
            $payload['name'] ?? '',
            $payload['email'] ?? '',
            $payload['department'] ?? '',
            $payload['library_number'] ?? '',
            $payload['subject'] ?? '',
            $payload['message'] ?? '',
        ]);
    }
}
