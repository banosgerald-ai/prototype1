<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'pageant_archive.php';

header('Content-Type: application/json');

function archivedPageantsResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
ensurePageantArchivedColumn($conn);

$stmt = $conn->prepare('
    SELECT id, title
    FROM pageants
    WHERE organizer_id = ? AND archived = 1
    ORDER BY created_at DESC, title ASC
');
$stmt->bind_param('i', $organizerId);
$stmt->execute();
$result = $stmt->get_result();

$pageants = [];
while ($row = $result->fetch_assoc()) {
    $pageants[] = $row;
}

$stmt->close();

archivedPageantsResponse([
    'success' => true,
    'pageants' => $pageants,
]);
?>
