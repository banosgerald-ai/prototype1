<?php
require_once __DIR__ . '/../config/session.php';
require_once 'auth.php';
require_once __DIR__ . '/../backend/round_progression.php';

header('Content-Type: application/json');

// Judge contestants API. Suggested location long-term: judge/controllers/contestants/get_contestants_controller.php
function judgeContestantsResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

requireJudgeAuth();
$context = getJudgeSessionContext($conn);

$judgeId = (int) $context['judge_id'];
$pageantId = (int) $context['pageant_id'];
$workflowState = getPageantWorkflowState($conn, $pageantId);
$activeRoundId = (int) ($workflowState['current_round_id'] ?? 0);

if ($activeRoundId <= 0) {
    judgeContestantsResponse([
        'success' => true,
        'contestants' => [],
        'progress' => [
            'scored' => 0,
            'total' => 0,
        ],
    ]);
}

$totalCriteriaStmt = $conn->prepare('
    SELECT COUNT(*) AS total
    FROM criteria c
    WHERE c.round_id = ?
');
$totalCriteriaStmt->bind_param('i', $activeRoundId);
$totalCriteriaStmt->execute();
$totalCriteria = (int) ($totalCriteriaStmt->get_result()->fetch_assoc()['total'] ?? 0);
$totalCriteriaStmt->close();

$eligibleContestantIds = rpFetchEligibleContestantIdsForRound($conn, $pageantId, $activeRoundId);
if (empty($eligibleContestantIds)) {
    judgeContestantsResponse([
        'success' => true,
        'contestants' => [],
        'progress' => [
            'scored' => 0,
            'total' => 0,
        ],
    ]);
}

$placeholders = implode(',', array_fill(0, count($eligibleContestantIds), '?'));
$types = 'iii' . str_repeat('i', count($eligibleContestantIds));
$params = array_merge([$judgeId, $pageantId, $activeRoundId], $eligibleContestantIds);

$stmt = $conn->prepare('
    SELECT c.id, c.contestant_number, c.full_name, c.age, c.representing, COUNT(DISTINCT js.criteria_id) AS scored_criteria
    FROM contestants c
    LEFT JOIN judge_scores js
        ON js.contestant_id = c.id
       AND js.judge_id = ?
       AND js.pageant_id = ?
       AND js.round_id = ?
    WHERE c.id IN (' . $placeholders . ')
    GROUP BY c.id, c.contestant_number, c.full_name, c.age, c.representing
    ORDER BY c.contestant_number ASC
');
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$contestants = [];
$scoredCount = 0;

while ($row = $result->fetch_assoc()) {
    $isScored = $totalCriteria > 0 && (int) $row['scored_criteria'] >= $totalCriteria;
    if ($isScored) {
        $scoredCount++;
    }

    $contestants[] = [
        'id' => (int) $row['id'],
        'number' => (int) $row['contestant_number'],
        'name' => $row['full_name'],
        'age' => $row['age'],
        'location' => $row['representing'],
        'status' => $isScored ? 'Scored' : 'Pending',
    ];
}

$stmt->close();

judgeContestantsResponse([
    'success' => true,
    'contestants' => $contestants,
    'progress' => [
        'scored' => $scoredCount,
        'total' => count($contestants),
    ],
]);
?>
