<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'pageant_archive.php';

header('Content-Type: application/json');

// Pageant list controller. Suggested location long-term: backend/controllers/pageant/get_pageants_controller.php
function getPageantsResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
ensurePageantArchivedColumn($conn);

$stmt = $conn->prepare('
    SELECT id, title, event_date, event_time, location, banner
    FROM pageants
    WHERE organizer_id = ? AND archived = 0
    ORDER BY created_at DESC
');
$stmt->bind_param('i', $organizerId);
$stmt->execute();
$result = $stmt->get_result();

$pageants = [];
while ($row = $result->fetch_assoc()) {
    $pageants[] = $row;
}

$stmt->close();

getPageantsResponse([
    'success' => true,
    'pageants' => $pageants,
]);
?>
