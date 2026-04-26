<?php

function ensureOrganizerPasswordResetRequestsTable(mysqli $conn): void
{
    $conn->query("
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
}

function usersHasIsActiveColumnForPasswordReset(mysqli $conn): bool
{
    static $checked = false;
    static $exists = false;

    if ($checked) {
        return $exists;
    }

    $checked = true;
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'is_active'");
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    return $exists;
}

function fetchPendingOrganizerPasswordRequest(mysqli $conn, int $organizerId): ?array
{
    ensureOrganizerPasswordResetRequestsTable($conn);

    $stmt = $conn->prepare("
        SELECT id
        FROM organizer_password_reset_requests
        WHERE organizer_id = ? AND status = 'pending'
        LIMIT 1
    ");
    $stmt->bind_param('i', $organizerId);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $request ?: null;
}

function generateTemporaryPassword(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $password = 'Cs1!';

    for ($i = 0; $i < 8; $i++) {
        $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    return str_shuffle($password);
}
?>
