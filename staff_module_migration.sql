ALTER TABLE library_membership
    MODIFY status VARCHAR(40) DEFAULT 'Pending';

CREATE TABLE IF NOT EXISTS staff (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS application_review (
    review_id INT(11) NOT NULL AUTO_INCREMENT,
    application_id INT(11) NOT NULL,
    staff_id INT(11) NOT NULL,
    recommendation VARCHAR(40) NOT NULL,
    remarks TEXT DEFAULT NULL,
    review_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id),
    KEY app_review_application_idx (application_id),
    KEY app_review_staff_idx (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS messages (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE activity_logs
    ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) DEFAULT NULL AFTER description,
    ADD COLUMN IF NOT EXISTS user_agent VARCHAR(255) DEFAULT NULL AFTER ip_address,
    ADD KEY IF NOT EXISTS activity_ip_idx (ip_address);

CREATE TABLE IF NOT EXISTS document_verification (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
