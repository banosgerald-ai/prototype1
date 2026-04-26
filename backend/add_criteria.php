<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

// Criteria creation controller. Suggested location long-term: backend/controllers/criteria/add_criteria_controller.php
function addCriteriaResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$round_id = intval($_POST['round_id'] ?? 0);
$criteria_name = trim($_POST['name'] ?? '');
$percentage = $_POST['percentage'] ?? null;

if ($round_id <= 0 || $criteria_name === '' || $percentage === null || $percentage === '') {
    addCriteriaResponse(['success' => false, 'message' => 'Missing parameters']);
}

requireRoundOwnership($conn, $round_id, $organizerId);

$stmt = $conn->prepare('INSERT INTO criteria (round_id, criteria_name, percentage) VALUES (?, ?, ?)');
$stmt->bind_param('isi', $round_id, $criteria_name, $percentage);

addCriteriaResponse($stmt->execute()
    ? ['success' => true, 'criteria_id' => $stmt->insert_id]
    : ['success' => false, 'message' => $stmt->error]);
?>