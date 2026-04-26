<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Judge score submission sample controller. Suggested location long-term: backend/controllers/judges/submit_score_controller.php
function submitScoreResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$judge_id = intval($_SESSION['user_id'] ?? ($_POST['judge_id'] ?? 0));
$pageant_id = intval($_POST['pageant_id'] ?? 0);
$round_id = intval($_POST['round_id'] ?? 0);
$contestant_id = intval($_POST['contestant_id'] ?? 0);
$scores = json_decode($_POST['scores'] ?? '[]', true);

if ($judge_id <= 0 || $pageant_id <= 0 || $round_id <= 0 || $contestant_id <= 0 || !is_array($scores) || count($scores) === 0) {
    submitScoreResponse([
        'success' => false,
        'message' => 'Invalid score submission payload',
    ]);
}

$conn->begin_transaction();

try {
    $insertScore = $conn->prepare('
        INSERT INTO judge_scores (pageant_id, round_id, criteria_id, contestant_id, judge_id, score)
        VALUES (?, ?, ?, ?, ?, ?)
    ');

    foreach ($scores as $item) {
        $criteria_id = intval($item['criteria_id'] ?? 0);
        $score_value = floatval($item['score'] ?? 0);

        if ($criteria_id <= 0) {
            throw new Exception('Invalid criteria id in score payload');
        }

        $insertScore->bind_param('iiiiid', $pageant_id, $round_id, $criteria_id, $contestant_id, $judge_id, $score_value);
        $insertScore->execute();
    }
    $insertScore->close();

    $activity = $conn->prepare("\n        INSERT INTO judge_activity (judge_id, pageant_id, current_contestant_id, status)\n        VALUES (?, ?, ?, 'waiting')\n        ON DUPLICATE KEY UPDATE\n            current_contestant_id = VALUES(current_contestant_id),\n            status = 'waiting',\n            last_update = CURRENT_TIMESTAMP\n    ");
    $activity->bind_param('iii', $judge_id, $pageant_id, $contestant_id);
    $activity->execute();
    $activity->close();

    $conn->commit();

    submitScoreResponse([
        'success' => true,
        'message' => 'Scores submitted and judge activity updated',
    ]);
} catch (Exception $e) {
    $conn->rollback();
    submitScoreResponse([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>