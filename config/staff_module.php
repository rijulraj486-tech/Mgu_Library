<?php

require_once __DIR__ . '/session_helper.php';
require_once __DIR__ . '/database.php';

if (!function_exists('staff_module_ensure_schema')) {
    function staff_module_ensure_schema(PDO $pdo)
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS staff (
            staff_id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            phone VARCHAR(30) DEFAULT NULL,
            username VARCHAR(80) NOT NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL DEFAULT 'Staff',
            status VARCHAR(20) NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (staff_id),
            UNIQUE KEY staff_username_unique (username),
            UNIQUE KEY staff_email_unique (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS application_review (
            review_id INT(11) NOT NULL AUTO_INCREMENT,
            application_id INT(11) NOT NULL,
            staff_id INT(11) NOT NULL,
            recommendation VARCHAR(40) NOT NULL,
            remarks TEXT DEFAULT NULL,
            review_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (review_id),
            KEY app_review_application_idx (application_id),
            KEY app_review_staff_idx (staff_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
            message_id INT(11) NOT NULL AUTO_INCREMENT,
            sender_type VARCHAR(20) NOT NULL,
            sender_id INT(11) NOT NULL,
            receiver_type VARCHAR(20) NOT NULL,
            receiver_id INT(11) NOT NULL,
            subject VARCHAR(180) NOT NULL,
            message TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Unread',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (message_id),
            KEY messages_sender_idx (sender_type, sender_id),
            KEY messages_receiver_idx (receiver_type, receiver_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
            log_id INT(11) NOT NULL AUTO_INCREMENT,
            staff_id INT(11) DEFAULT NULL,
            application_id INT(11) DEFAULT NULL,
            action VARCHAR(80) NOT NULL,
            description TEXT DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (log_id),
            KEY activity_staff_idx (staff_id),
            KEY activity_application_idx (application_id),
            KEY activity_ip_idx (ip_address)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        try {
            $pdo->exec("ALTER TABLE activity_logs ADD COLUMN ip_address VARCHAR(45) DEFAULT NULL AFTER description");
        } catch (PDOException $e) {
            // Column already exists or the database user cannot alter from the web process.
        }

        try {
            $pdo->exec("ALTER TABLE activity_logs ADD COLUMN user_agent VARCHAR(255) DEFAULT NULL AFTER ip_address");
        } catch (PDOException $e) {
            // Column already exists or the database user cannot alter from the web process.
        }

        try {
            $pdo->exec("ALTER TABLE activity_logs ADD KEY activity_ip_idx (ip_address)");
        } catch (PDOException $e) {
            // Index already exists or the database user cannot alter from the web process.
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS document_verification (
            verification_id INT(11) NOT NULL AUTO_INCREMENT,
            application_id INT(11) NOT NULL,
            staff_id INT(11) NOT NULL,
            document_type VARCHAR(80) NOT NULL,
            verification_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
            remarks TEXT DEFAULT NULL,
            verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (verification_id),
            UNIQUE KEY doc_verification_unique (application_id, document_type),
            KEY doc_verification_staff_idx (staff_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        try {
            $pdo->exec("ALTER TABLE library_membership MODIFY status VARCHAR(40) DEFAULT 'Pending'");
        } catch (PDOException $e) {
            // Some MySQL accounts cannot ALTER from the web user. The migration SQL contains the same change.
        }
    }
}

if (!function_exists('staff_h')) {
    function staff_h($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('staff_ensure_csrf')) {
    function staff_ensure_csrf()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

if (!function_exists('staff_require_csrf')) {
    function staff_require_csrf()
    {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
    }
}

if (!function_exists('staff_redirect')) {
    function staff_redirect($url)
    {
        if (!headers_sent()) {
            header('Location: ' . $url);
        } else {
            echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
        }
        exit;
    }
}

if (!function_exists('staff_require_login')) {
    function staff_require_login()
    {
        mgu_require_session();
        if (empty($_SESSION['staff_logged_in']) || empty($_SESSION['staff_id'])) {
            staff_redirect('login.php');
        }
    }
}

if (!function_exists('staff_current_id')) {
    function staff_current_id()
    {
        return (int) ($_SESSION['staff_id'] ?? 0);
    }
}

if (!function_exists('staff_current_name')) {
    function staff_current_name()
    {
        return (string) ($_SESSION['staff_name'] ?? $_SESSION['staff_username'] ?? 'Staff');
    }
}

if (!function_exists('staff_statuses')) {
    function staff_statuses()
    {
        return [
            'Pending',
            'Under Review',
            'Need Correction',
            'Recommended Approval',
            'Recommended Rejection',
            'Approved',
            'Rejected',
            'Declined',
            'Closed',
        ];
    }
}

if (!function_exists('staff_review_statuses')) {
    function staff_review_statuses()
    {
        return ['Pending', 'Under Review', 'Need Correction', 'Recommended Approval', 'Recommended Rejection'];
    }
}

if (!function_exists('staff_recommendations')) {
    function staff_recommendations()
    {
        return ['Recommend Approval', 'Recommend Rejection', 'Need Correction'];
    }
}

if (!function_exists('staff_status_class')) {
    function staff_status_class($status)
    {
        $status = strtolower(trim((string) $status));
        $status = str_replace(' ', '-', $status);
        if ($status === 'recommended-approval') {
            return 'recommended-approval';
        }
        if ($status === 'recommended-rejection' || $status === 'rejected' || $status === 'declined') {
            return 'recommended-rejection';
        }
        if ($status === 'approved') {
            return 'approved';
        }
        if ($status === 'under-review') {
            return 'under-review';
        }
        if ($status === 'need-correction') {
            return 'need-correction';
        }
        if ($status === 'closed') {
            return 'closed';
        }
        return 'pending';
    }
}

if (!function_exists('staff_log_action')) {
    function staff_log_action(PDO $pdo, $staff_id, $application_id, $action, $description = '')
    {
        $ip_address = staff_client_ip();
        $user_agent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

        $stmt = $pdo->prepare('INSERT INTO activity_logs (staff_id, application_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $staff_id ? (int) $staff_id : null,
            $application_id ? (int) $application_id : null,
            (string) $action,
            (string) $description,
            $ip_address,
            $user_agent,
        ]);
    }
}

if (!function_exists('staff_client_ip')) {
    function staff_client_ip()
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $forwarded_ip = trim($parts[0] ?? '');
            if (filter_var($forwarded_ip, FILTER_VALIDATE_IP)) {
                $ip = $forwarded_ip;
            }
        }

        return filter_var($ip, FILTER_VALIDATE_IP) ? substr($ip, 0, 45) : '';
    }
}

if (!function_exists('staff_fetch_application')) {
    function staff_fetch_application(PDO $pdo, $id)
    {
        $stmt = $pdo->prepare('SELECT * FROM library_membership WHERE id = ?');
        $stmt->execute([(int) $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

if (!function_exists('staff_latest_review')) {
    function staff_latest_review(PDO $pdo, $application_id)
    {
        $stmt = $pdo->prepare('SELECT ar.*, s.name AS staff_name FROM application_review ar LEFT JOIN staff s ON s.staff_id = ar.staff_id WHERE ar.application_id = ? ORDER BY ar.review_date DESC, ar.review_id DESC LIMIT 1');
        $stmt->execute([(int) $application_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

if (!function_exists('staff_document_types')) {
    function staff_document_types()
    {
        return [
            'photo' => 'Photo',
            'signature' => 'Signature',
            'recommendation' => 'Recommendation / ID Proof',
        ];
    }
}

if (!function_exists('staff_document_statuses')) {
    function staff_document_statuses()
    {
        return ['Pending', 'Verified', 'Invalid', 'Missing', 'Needs Correction'];
    }
}

if (!function_exists('staff_fetch_document_verifications')) {
    function staff_fetch_document_verifications(PDO $pdo, $application_id)
    {
        $stmt = $pdo->prepare('SELECT * FROM document_verification WHERE application_id = ?');
        $stmt->execute([(int) $application_id]);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[$row['document_type']] = $row;
        }
        return $rows;
    }
}

mgu_require_session();
try {
    staff_module_ensure_schema($pdo);
} catch (PDOException $exception) {
    error_log('Staff module schema check failed: ' . $exception->getMessage());
}
staff_ensure_csrf();
