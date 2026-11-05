<?php

if (!function_exists('ensure_quillbot_applications_table')) {
    function ensure_quillbot_applications_table(PDO $pdo): void
    {
        $table_exists = $pdo->query("SHOW TABLES LIKE 'quillbot_applications'")->fetchColumn();
        if ($table_exists !== false) {
            return;
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS quillbot_applications (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) NOT NULL,
            department VARCHAR(255) NOT NULL,
            institution VARCHAR(255) NOT NULL,
            research_centre VARCHAR(255) NOT NULL,
            address TEXT NOT NULL,
            email VARCHAR(190) NOT NULL,
            mobile VARCHAR(40) NOT NULL,
            membership VARCHAR(100) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY quillbot_status_created_idx (status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
