<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

// Contestant deletion controller. Suggested location long-term: backend/controllers/contestants/delete_contestant_controller.php
function deleteContestantResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function fetchContestantById(mysqli $conn, int $contestantId): ?array
{
    $stmt = $conn->prepare('
        SELECT c.id, c.photo_path, c.pageant_id
        FROM contestants c
        WHERE c.id = ?
        LIMIT 1
    ');
    $stmt->bind_param('i', $contestantId);
    $stmt->execute();
    $contestant = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $contestant ?: null;
}

function deleteContestantPhotoIfExists(string $photoPath): void
{
    if ($photoPath === '') {
        return;
    }

    $photoFullPath = __DIR__ . '/../' . ltrim($photoPath, '/');
    if (is_file($photoFullPath)) {
        unlink($photoFullPath);
    }
}

$organizerId = requireOrganizerSession();
$contestantId = intval($_GET['id'] ?? 0);

if ($contestantId <= 0) {
    deleteContestantResponse(['success' => false, 'message' => 'Missing contestant ID']);
}

$contestant = fetchContestantById($conn, $contestantId);
if (!$contestant) {
    deleteContestantResponse(['success' => false, 'message' => 'Contestant not found']);
}

requirePageantOwnership($conn, (int) $contestant['pageant_id'], $organizerId);

$stmt = $conn->prepare('DELETE FROM contestants WHERE id = ?');
$stmt->bind_param('i', $contestantId);

if (!$stmt->execute()) {
    $stmt->close();
    deleteContestantResponse([
        'success' => false,
        'message' => $conn->error,
    ]);
}

$stmt->close();
deleteContestantPhotoIfExists((string) ($contestant['photo_path'] ?? ''));

deleteContestantResponse(['success' => true]);
?>