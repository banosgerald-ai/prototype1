<?php
require_once __DIR__ . '/../config/session.php';

/**
 * Ownership and organizer access helpers for API controllers.
 * Suggested location long-term: backend/middleware/ownership_guard.php
 */
function respondJsonAndExit(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function requireOrganizerSession(): int
{
    $userId = intval($_SESSION['user_id'] ?? 0);
    $role = trim(strtolower($_SESSION['role'] ?? ''));
    $temporaryPasswordRequired = (int) ($_SESSION['temporary_password_required'] ?? 0);

    if ($userId <= 0) {
        respondJsonAndExit(401, [
            'success' => false,
            'message' => 'Not logged in',
        ]);
    }

    if ($role !== 'organizer') {
        respondJsonAndExit(403, [
            'success' => false,
            'message' => 'Organizer access only',
        ]);
    }

    if ($temporaryPasswordRequired === 1) {
        respondJsonAndExit(403, [
            'success' => false,
            'message' => 'Please change your temporary password before continuing.',
            'redirect' => '../html/change-password.php',
        ]);
    }

    return $userId;
}

function organizerOwnsPageant(mysqli $conn, int $pageantId, int $organizerId): bool
{
    $stmt = $conn->prepare('SELECT 1 FROM pageants WHERE id = ? AND organizer_id = ? LIMIT 1');
    $stmt->bind_param('ii', $pageantId, $organizerId);
    $stmt->execute();
    $owned = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $owned;
}

function requirePageantOwnership(mysqli $conn, int $pageantId, int $organizerId): void
{
    if (!organizerOwnsPageant($conn, $pageantId, $organizerId)) {
        respondJsonAndExit(403, [
            'success' => false,
            'message' => 'You do not have access to this pageant.',
        ]);
    }
}

function requireRoundOwnership(mysqli $conn, int $roundId, int $organizerId): int
{
    $stmt = $conn->prepare('
        SELECT r.pageant_id
        FROM rounds r
        INNER JOIN pageants p ON p.id = r.pageant_id
        WHERE r.id = ? AND p.organizer_id = ?
        LIMIT 1
    ');
    $stmt->bind_param('ii', $roundId, $organizerId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        respondJsonAndExit(403, [
            'success' => false,
            'message' => 'You do not have access to this round.',
        ]);
    }

    return (int) $row['pageant_id'];
}

function requireCriteriaOwnership(mysqli $conn, int $criteriaId, int $organizerId): int
{
    $stmt = $conn->prepare('
        SELECT r.pageant_id
        FROM criteria c
        INNER JOIN rounds r ON r.id = c.round_id
        INNER JOIN pageants p ON p.id = r.pageant_id
        WHERE c.id = ? AND p.organizer_id = ?
        LIMIT 1
    ');
    $stmt->bind_param('ii', $criteriaId, $organizerId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        respondJsonAndExit(403, [
            'success' => false,
            'message' => 'You do not have access to this criteria item.',
        ]);
    }

    return (int) $row['pageant_id'];
}
?>
