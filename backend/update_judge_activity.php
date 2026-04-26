<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Judge activity tracking controller. Suggested location long-term: backend/controllers/judges/update_judge_activity_controller.php
function updateJudgeActivityResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$judge_id = intval($_SESSION['user_id'] ?? ($_POST['judge_id'] ?? 0));
$pageant_id = intval($_POST['pageant_id'] ?? 0);
$current_contestant_id = isset($_POST['current_contestant_id']) && $_POST['current_contestant_id'] !== ''
    ? intval($_POST['current_contestant_id'])
    : null;
$status = strtolower(trim($_POST['status'] ?? 'waiting'));

$allowed_statuses = ['waiting', 'scoring', 'finished'];
if ($judge_id <= 0 || $pageant_id <= 0 || !in_array($status, $allowed_statuses, true)) {
    updateJudgeActivityResponse([
        'success' => false,
        'message' => 'Invalid activity payload',
    ]);
}

$stmt = $conn->prepare('
    INSERT INTO judge_activity (judge_id, pageant_id, current_contestant_id, status)
    VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        current_contestant_id = VALUES(current_contestant_id),
        status = VALUES(status),
        last_update = CURRENT_TIMESTAMP
');
$stmt->bind_param('iiis', $judge_id, $pageant_id, $current_contestant_id, $status);

if ($stmt->execute()) {
    $stmt->close();
    updateJudgeActivityResponse([
        'success' => true,
        'message' => 'Judge activity updated',
    ]);
}

$message = $stmt->error ?: 'Failed to update judge activity';
$stmt->close();

updateJudgeActivityResponse([
    'success' => false,
    'message' => $message,
]);
?>