<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'pageant_archive.php';

header('Content-Type: application/json');

/**
 * Pageant update controller helpers.
 * Suggested location long-term: backend/controllers/pageant/update_pageant_controller.php
 */
function updatePageantResponse(array $payload): void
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

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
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

$organizerId = requireOrganizerSession();
ensurePageantArchivedColumn($conn);
$id = intval($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$date = $_POST['event_date'] ?? '';
$time = $_POST['event_time'] ?? '';
$location = trim($_POST['location'] ?? '');
$description = trim($_POST['description'] ?? '');

if ($id <= 0 || $title === '' || $date === '' || $time === '' || $location === '' || $description === '') {
    updatePageantResponse(['success' => false, 'message' => 'Missing required fields']);
}

if (!isValidFutureOrTodayDate($date)) {
    updatePageantResponse(['success' => false, 'message' => 'Event date cannot be yesterday or any past date.']);
}

requirePageantOwnership($conn, $id, $organizerId);

$hasBannerUpload = !empty($_FILES['banner']['name'] ?? '');
$bannerPath = null;

if ($hasBannerUpload) {
    $bannerPath = uploadPageantBanner($_FILES['banner']);

    if ($bannerPath === null) {
        updatePageantResponse(['success' => false, 'message' => 'Failed to upload banner image.']);
    }
}

if ($bannerPath !== null) {
    $stmt = $conn->prepare('
        UPDATE pageants
        SET title = ?, event_date = ?, event_time = ?, location = ?, description = ?, banner = ?
        WHERE id = ? AND organizer_id = ? AND archived = 0
    ');
    $stmt->bind_param('ssssssii', $title, $date, $time, $location, $description, $bannerPath, $id, $organizerId);
} else {
    $stmt = $conn->prepare('
        UPDATE pageants
        SET title = ?, event_date = ?, event_time = ?, location = ?, description = ?
        WHERE id = ? AND organizer_id = ? AND archived = 0
    ');
    $stmt->bind_param('sssssii', $title, $date, $time, $location, $description, $id, $organizerId);
}

updatePageantResponse(['success' => $stmt->execute()]);
?>
