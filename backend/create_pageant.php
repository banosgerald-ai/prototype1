<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once '../config/mail.php';
require_once 'pageant_access.php';
require_once 'organizer_notifications.php';

header('Content-Type: application/json');

/**
 * Pageant creation controller helpers.
 * Suggested location long-term: backend/controllers/pageant/create_pageant_controller.php
 */
function createPageantResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function isValidFutureOrTodayDate(string $date): bool
{
    $pageantDate = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    if (!$pageantDate || $pageantDate->format('Y-m-d') !== $date) {
        return false;
    }

    $today = new DateTimeImmutable('today');
    return $pageantDate >= $today;
}

function uploadPageantBanner(array $file): ?string
{
    if (empty($file['name'])) {
        return null;
    }

    $uploadDir = '../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = time() . '_' . basename($file['name']);
    $targetFile = $uploadDir . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
        return null;
    }

    return 'uploads/' . $fileName;
}

$organizer_id = requireOrganizerSession();
$title = trim($_POST['title'] ?? '');
$event_date = trim($_POST['event_date'] ?? '');
$event_time = trim($_POST['event_time'] ?? '');
$location = trim($_POST['location'] ?? '');
$description = trim($_POST['description'] ?? '');

if ($title === '' || $event_date === '' || $event_time === '' || $location === '' || $description === '') {
    createPageantResponse([
        'success' => false,
        'message' => 'Missing required fields.',
    ]);
}

if (!isValidFutureOrTodayDate($event_date)) {
    createPageantResponse([
        'success' => false,
        'message' => 'Event date cannot be yesterday or any past date.',
    ]);
}

$bannerPath = uploadPageantBanner($_FILES['banner'] ?? []);

$stmt = $conn->prepare(
    'INSERT INTO pageants
    (title, event_date, event_time, location, description, banner, organizer_id)
    VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$stmt->bind_param(
    'ssssssi',
    $title,
    $event_date,
    $event_time,
    $location,
    $description,
    $bannerPath,
    $organizer_id
);

if ($stmt->execute()) {
    $pageantId = (int) $conn->insert_id;
    $stmt->close();

    if ($pageantId > 0) {
        $organizerStmt = $conn->prepare('SELECT username, email FROM users WHERE id = ? LIMIT 1');
        $organizerStmt->bind_param('i', $organizer_id);
        $organizerStmt->execute();
        $organizer = $organizerStmt->get_result()->fetch_assoc();
        $organizerStmt->close();

        $notificationTitle = 'Finish setting up ' . $title;
        $notificationMessage = 'Your pageant was created. Add contestants, judges, rounds, and criteria before starting judging.';
        $notificationLink = '../html/pageant-dashboard.php?pageant_id=' . $pageantId;
        $notificationEventKey = 'setup_incomplete_' . $pageantId;

        createOrganizerNotification(
            $conn,
            $organizer_id,
            'setup',
            $notificationTitle,
            $notificationMessage,
            $notificationLink,
            $notificationEventKey
        );

        if ($organizer) {
            sendOrganizerNotificationEmailOnce(
                $conn,
                $organizer_id,
                $notificationEventKey,
                $organizer['email'],
                $organizer['username'],
                $notificationTitle,
                $notificationMessage,
                $notificationLink
            );
        }
    }

    createPageantResponse([
        'success' => true,
        'pageant_id' => $pageantId ?: null,
    ]);
}

createPageantResponse([
    'success' => false,
    'message' => 'Database error: ' . $conn->error,
]);
?>
