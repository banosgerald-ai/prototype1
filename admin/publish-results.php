<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';
require_once '../backend/auth_check.php';
require_once '../backend/pageant_access.php';
require_once '../backend/pageant_publication.php';

header('Content-Type: application/json');

// Publish-results controller. Suggested location long-term: admin/controllers/results/publish_results_controller.php
function publishResultsResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function fetchOrganizerPageantTitle(mysqli $conn, int $pageantId, int $organizerId): ?string
{
    $stmt = $conn->prepare('SELECT title FROM pageants WHERE id = ? AND organizer_id = ? LIMIT 1');
    $stmt->bind_param('ii', $pageantId, $organizerId);
    $stmt->execute();
    $title = $stmt->get_result()->fetch_assoc()['title'] ?? null;
    $stmt->close();

    return $title;
}

function fetchPageantWorkflowStatus(mysqli $conn, int $pageantId): string
{
    $stmt = $conn->prepare('SELECT status FROM pageant_status WHERE pageant_id = ? ORDER BY updated_at DESC LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $status = $stmt->get_result()->fetch_assoc()['status'] ?? 'setup';
    $stmt->close();

    return $status;
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_POST['pageant_id'] ?? 0);

if ($pageant_id <= 0) {
    publishResultsResponse([
        'success' => false,
        'message' => 'Invalid pageant id.',
    ]);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

$pageantTitle = fetchOrganizerPageantTitle($conn, $pageant_id, $organizerId);
if ($pageantTitle === null) {
    publishResultsResponse([
        'success' => false,
        'message' => 'Pageant not found.',
    ]);
}

if (fetchPageantWorkflowStatus($conn, $pageant_id) !== 'completed') {
    publishResultsResponse([
        'success' => false,
        'message' => 'Finish the pageant before publishing final results.',
    ]);
}

$publication = getPageantPublicationState($conn, $pageant_id);
if ($publication['is_published']) {
    publishResultsResponse([
        'success' => true,
        'message' => 'Results are already published.',
        'publication' => $publication,
    ]);
}

$ok = publishPageantResults($conn, $pageant_id);
$publication = getPageantPublicationState($conn, $pageant_id);

publishResultsResponse([
    'success' => $ok,
    'message' => $ok ? 'Final results published successfully.' : 'Failed to publish final results.',
    'pageant_title' => $pageantTitle,
    'publication' => $publication,
]);
?>