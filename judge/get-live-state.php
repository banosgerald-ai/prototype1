<?php
require_once __DIR__ . '/../config/session.php';
require_once 'auth.php';

header('Content-Type: application/json');

// Judge live-state API for polling. Suggested location long-term: judge/controllers/live/get_live_state_controller.php
function judgeLiveStateResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

requireJudgeAuth();

try {
    $context = getSelectedJudgePageantContext($conn);
} catch (Throwable $e) {
    judgeLiveStateResponse([
        'success' => false,
        'message' => $e->getMessage(),
    ], 400);
}

$pageantId = (int) $context['pageant_id'];
$state = getPageantWorkflowState($conn, $pageantId);

$updatedAt = null;
$stmt = $conn->prepare('SELECT updated_at FROM pageant_status WHERE pageant_id = ? ORDER BY updated_at DESC LIMIT 1');
$stmt->bind_param('i', $pageantId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($row && !empty($row['updated_at'])) {
    $updatedAt = $row['updated_at'];
}

judgeLiveStateResponse([
    'success' => true,
    'pageant_id' => $pageantId,
    'status' => $state['status'] ?? 'setup',
    'current_round_id' => isset($state['current_round_id']) ? (int) $state['current_round_id'] : null,
    'updated_at' => $updatedAt,
]);
?>