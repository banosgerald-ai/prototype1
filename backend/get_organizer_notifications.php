<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/organizer_notifications.php';

header('Content-Type: application/json');

$organizerId = (int) ($_SESSION['user_id'] ?? 0);
$role = $_SESSION['role'] ?? '';

if ($organizerId <= 0 || $role !== 'organizer') {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$notifications = fetchOrganizerNotifications($conn, $organizerId, 30);

echo json_encode([
    'success' => true,
    'unread_count' => getOrganizerUnreadNotificationCount($conn, $organizerId),
    'notifications' => $notifications,
]);
?>
