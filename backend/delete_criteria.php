<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

// Criteria deletion controller. Suggested location long-term: backend/controllers/criteria/delete_criteria_controller.php
function deleteCriteriaResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$criteria_id = intval($_GET['id'] ?? 0);

if ($criteria_id <= 0) {
    deleteCriteriaResponse(['success' => false, 'message' => 'Missing criteria id']);
}

requireCriteriaOwnership($conn, $criteria_id, $organizerId);

$stmt = $conn->prepare('DELETE FROM criteria WHERE id = ?');
$stmt->bind_param('i', $criteria_id);

deleteCriteriaResponse($stmt->execute()
    ? ['success' => true]
    : ['success' => false, 'message' => $stmt->error ?: 'Failed to delete criteria']);
?>