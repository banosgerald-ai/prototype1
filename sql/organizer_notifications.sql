CREATE TABLE IF NOT EXISTS organizer_notifications (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT(11) NOT NULL,
    type VARCHAR(40) NOT NULL DEFAULT 'info',
    title VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    link_url VARCHAR(255) DEFAULT NULL,
    event_key VARCHAR(120) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    emailed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_org_notifications_user (organizer_id),
    INDEX idx_org_notifications_read (is_read),
    UNIQUE KEY uq_org_notification_event (organizer_id, event_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
