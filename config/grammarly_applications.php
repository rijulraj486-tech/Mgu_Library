<?php

function ensure_grammarly_applications_table(PDO $pdo): void
{
    $table_exists = $pdo->query("SHOW TABLES LIKE 'grammarly_applications'")->fetchColumn();
    if ($table_exists !== false) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS grammarly_applications (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            department VARCHAR(200) NOT NULL,
            institution VARCHAR(200) NOT NULL,
            programme VARCHAR(120) NOT NULL,
            address TEXT NOT NULL,
            mobile VARCHAR(20) NOT NULL,
            membership VARCHAR(100) NOT NULL,
            signature VARCHAR(255) NOT NULL,
            recommendation VARCHAR(255) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    $required_columns = [
        'email' => "ALTER TABLE grammarly_applications ADD COLUMN email VARCHAR(150) NOT NULL DEFAULT '' AFTER name",
        'status' => "ALTER TABLE grammarly_applications ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Pending' AFTER recommendation",
        'created_at' => "ALTER TABLE grammarly_applications ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER status",
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM grammarly_applications LIKE ?");
        $stmt->execute([$column_name]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->exec($alter_sql);
        }
    }
}
?>
