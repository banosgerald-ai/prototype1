CREATE TABLE IF NOT EXISTS organizer_password_reset_requests (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT(11) NOT NULL,
    organizer_name VARCHAR(100) NOT NULL,
    organizer_email VARCHAR(150) NOT NULL,
    reason TEXT DEFAULT NULL,
    status ENUM('pending','completed','rejected') NOT NULL DEFAULT 'pending',
    admin_notes VARCHAR(255) DEFAULT NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME DEFAULT NULL,
    INDEX idx_oprr_organizer (organizer_id),
    INDEX idx_oprr_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
