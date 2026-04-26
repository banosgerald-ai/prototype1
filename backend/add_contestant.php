<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

/**
 * Contestant management helpers.
 * Suggested location long-term: backend/services/contestant_service.php
 */
function contestantResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function normalizeOptionalText(?string $value): ?string
{
    $value = trim((string) $value);
    return $value === '' ? null : $value;
}

function uploadContestantPhoto(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [true, null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return [false, 'Failed to upload contestant photo.'];
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $tmpPath = $file['tmp_name'] ?? '';
    $mimeType = function_exists('mime_content_type') ? mime_content_type($tmpPath) : null;

    if (!$mimeType || !isset($allowedMimeTypes[$mimeType])) {
        return [false, 'Contestant photo must be a JPG, PNG, WEBP, or GIF image.'];
    }

    $uploadDir = __DIR__ . '/../uploads/contestants/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
        return [false, 'Failed to create contestant photo folder.'];
    }

    $extension = $allowedMimeTypes[$mimeType];
    $fileName = uniqid('contestant_', true) . '.' . $extension;
    $targetPath = $uploadDir . $fileName;

    if (!move_uploaded_file($tmpPath, $targetPath)) {
        return [false, 'Failed to save contestant photo.'];
    }

    return [true, 'uploads/contestants/' . $fileName];
}

function cleanupUploadedPhoto(?string $photoPath): void
{
    if (!$photoPath) {
        return;
    }

    $photoFullPath = __DIR__ . '/../' . $photoPath;
    if (is_file($photoFullPath)) {
        unlink($photoFullPath);
    }
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_POST['pageant_id'] ?? 0);

if ($pageant_id <= 0) {
    contestantResponse(['success' => false, 'message' => 'Missing pageant ID']);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

$numberInput = $_POST['contestant_number'] ?? $_POST['number'] ?? null;
$full_name = trim($_POST['full_name'] ?? '');
$nickname = normalizeOptionalText($_POST['nickname'] ?? null);
$ageInput = $_POST['age'] ?? '';
$age = $ageInput === '' ? null : intval($ageInput);
$representing = normalizeOptionalText($_POST['representing'] ?? null);
$hometown = normalizeOptionalText($_POST['hometown'] ?? null);
$talent = normalizeOptionalText($_POST['talent'] ?? null);
$advocacy = normalizeOptionalText($_POST['advocacy'] ?? null);
$biography = normalizeOptionalText($_POST['biography'] ?? null);

if ($numberInput === null || $numberInput === '' || $full_name === '') {
    contestantResponse(['success' => false, 'message' => 'Missing required fields']);
}

$number = intval($numberInput);
if ($number <= 0) {
    contestantResponse(['success' => false, 'message' => 'Contestant number must be greater than 0']);
}

[$uploadSuccess, $photoPathOrMessage] = uploadContestantPhoto($_FILES['photo'] ?? []);
if (!$uploadSuccess) {
    contestantResponse(['success' => false, 'message' => $photoPathOrMessage]);
}
$photoPath = $photoPathOrMessage;

$stmt = $conn->prepare('
    INSERT INTO contestants (
        pageant_id,
        contestant_number,
        full_name,
        nickname,
        age,
        representing,
        photo_path,
        hometown,
        talent,
        advocacy,
        biography
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
');

if (!$stmt) {
    contestantResponse(['success' => false, 'message' => 'Failed to prepare contestant save']);
}

$stmt->bind_param(
    'iississssss',
    $pageant_id,
    $number,
    $full_name,
    $nickname,
    $age,
    $representing,
    $photoPath,
    $hometown,
    $talent,
    $advocacy,
    $biography
);

if (!$stmt->execute()) {
    $message = $stmt->error ?: $conn->error;
    cleanupUploadedPhoto($photoPath);

    if ((int) $stmt->errno === 1062 || str_contains(strtolower($message), 'unique_contestant_per_pageant')) {
        $message = 'Contestant number already exists for this pageant';
    }

    $stmt->close();
    contestantResponse(['success' => false, 'message' => $message ?: 'Failed to add contestant']);
}

$newId = (int) $stmt->insert_id;
$stmt->close();

contestantResponse([
    'success' => true,
    'id' => $newId,
]);
?>