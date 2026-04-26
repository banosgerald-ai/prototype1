<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

// Judge unassignment controller. Suggested location long-term: backend/controllers/judges/delete_judge_controller.php
function deleteJudgeResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$judgeId = intval($_GET['id'] ?? 0);
$pageantId = intval($_GET['pageant_id'] ?? 0);

if ($judgeId <= 0 || $pageantId <= 0) {
    deleteJudgeResponse(['success' => false, 'message' => 'Missing parameters.']);
}

requirePageantOwnership($conn, $pageantId, $organizerId);

$stmt = $conn->prepare('DELETE FROM judge_assignments WHERE judge_id = ? AND pageant_id = ?');
$stmt->bind_param('ii', $judgeId, $pageantId);

deleteJudgeResponse($stmt->execute()
    ? ['success' => true]
    : ['success' => false, 'message' => $stmt->error]);
?>
