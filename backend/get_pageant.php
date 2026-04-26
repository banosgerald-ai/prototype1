<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'pageant_archive.php';

header('Content-Type: application/json');

// Pageant detail controller. Suggested location long-term: backend/controllers/pageant/get_pageant_controller.php
function getPageantResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_GET['pageant_id'] ?? 0);
ensurePageantArchivedColumn($conn);

if ($pageant_id <= 0) {
    getPageantResponse(['success' => false, 'message' => 'Invalid pageant id']);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

$stmt = $conn->prepare('
    SELECT id, title, event_date, event_time, location, description, banner
    FROM pageants
    WHERE id = ? AND organizer_id = ? AND archived = 0
');
$stmt->bind_param('ii', $pageant_id, $organizerId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    getPageantResponse(['success' => false, 'message' => 'Pageant not found']);
}

$pageant = $result->fetch_assoc();
$stmt->close();

getPageantResponse([
    'success' => true,
    'pageant' => $pageant,
]);
?>
