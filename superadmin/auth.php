<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db_connect.php';

/**
 * Super Admin guard and lifecycle helpers.
 * Suggested location long-term: superadmin/services/superadmin_service.php
 */
function requireSuperAdmin(): void
{
    if (($_SESSION['role'] ?? '') !== 'super_admin') {
        header('Location: ../html/login.php');
        exit;
    }
}

function usersHasIsActiveColumn(mysqli $conn): bool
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

function ensureOrganizerStatusColumn(mysqli $conn): void
{
    if (!usersHasIsActiveColumn($conn)) {
        $conn->query('ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1');
        usersHasIsActiveColumn($conn);
    }
}

function getPageantLifecycleStatus(mysqli $conn, int $pageantId): string
{
    $stmt = $conn->prepare('SELECT status FROM pageant_status WHERE pageant_id = ? ORDER BY updated_at DESC LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $status = $stmt->get_result()->fetch_assoc()['status'] ?? 'setup';
    $stmt->close();

    return $status;
}

function setPageantLifecycleStatus(mysqli $conn, int $pageantId, string $status): bool
{
    $checkStmt = $conn->prepare('SELECT id FROM pageant_status WHERE pageant_id = ? LIMIT 1');
    $checkStmt->bind_param('i', $pageantId);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($existing) {
        $stmt = $conn->prepare('UPDATE pageant_status SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE pageant_id = ?');
        $stmt->bind_param('si', $status, $pageantId);
    } else {
        $stmt = $conn->prepare('INSERT INTO pageant_status (pageant_id, status) VALUES (?, ?)');
        $stmt->bind_param('is', $pageantId, $status);
    }

    $success = $stmt->execute();
    $stmt->close();

    return $success;
}
?>