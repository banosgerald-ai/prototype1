<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/organizer_notifications.php';

header('Content-Type: application/json');

$organizerId = (int) ($_SESSION['user_id'] ?? 0);
$role = $_SESSION['role'] ?? '';
$payload = json_decode(file_get_contents('php://input'), true);
$notificationId = (int) ($payload['notification_id'] ?? 0);

if ($organizerId <= 0 || $role !== 'organizer') {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

ensureOrganizerNotificationsTable($conn);

if ($notificationId > 0) {
    $stmt = $conn->prepare('UPDATE organizer_notifications SET is_read = 1 WHERE id = ? AND organizer_id = ?');
    $stmt->bind_param('ii', $notificationId, $organizerId);
} else {
    $stmt = $conn->prepare('UPDATE organizer_notifications SET is_read = 1 WHERE organizer_id = ?');
    $stmt->bind_param('i', $organizerId);
}

$ok = $stmt->execute();
$stmt->close();

echo json_encode([
    'success' => $ok,
    'unread_count' => getOrganizerUnreadNotificationCount($conn, $organizerId),
]);
?>
