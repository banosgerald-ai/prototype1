<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

// Round creation controller. Suggested location long-term: backend/controllers/rounds/add_round_controller.php
function addRoundResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_POST['pageant_id'] ?? 0);
$round_number = intval($_POST['round_number'] ?? 0);
$round_name = trim($_POST['round_name'] ?? '');

if ($pageant_id <= 0 || $round_number <= 0 || $round_name === '') {
    addRoundResponse(['success' => false, 'message' => 'Missing parameters']);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

$stmt = $conn->prepare('INSERT INTO rounds (pageant_id, name, round_order) VALUES (?, ?, ?)');
$stmt->bind_param('isi', $pageant_id, $round_name, $round_number);

addRoundResponse($stmt->execute()
    ? ['success' => true, 'round_id' => $stmt->insert_id]
    : ['success' => false, 'message' => $stmt->error]);
?>