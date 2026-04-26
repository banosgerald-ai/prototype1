<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'pageant_round_workflow.php';

header('Content-Type: application/json');

/**
 * Workflow controller helpers.
 * Suggested location long-term: backend/services/pageant_workflow_service.php
 */
function fetchOwnedPageantForOrganizer(mysqli $conn, int $pageantId, int $organizerId): ?array
{
    $stmt = $conn->prepare('SELECT id, organizer_id, title FROM pageants WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $pageant = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pageant || (int) $pageant['organizer_id'] !== $organizerId) {
        return null;
    }

    return $pageant;
}

function shouldStopJudging(string $action, string $currentStatus): bool
{
    return $action === 'stop' || ($action === 'toggle' && $currentStatus === 'judging');
}

function resolveTargetRoundForStart(array $control): array
{
    $currentRound = $control['current_round'];
    $currentSummary = $control['current_round_summary'];
    $nextRound = $control['next_round'];

    if (!$currentRound) {
        return [
            'round' => $nextRound,
            'message' => $nextRound ? 'Judging started for round ' . (int) $nextRound['round_order'] . '.' : '',
        ];
    }

    if ($currentSummary && !$currentSummary['is_complete']) {
        return [
            'round' => $currentRound,
            'message' => 'Judging resumed for round ' . (int) $currentRound['round_order'] . '.',
        ];
    }

    if ($nextRound) {
        return [
            'round' => $nextRound,
            'message' => 'Judging started for round ' . (int) $nextRound['round_order'] . '.',
        ];
    }

    return ['round' => null, 'message' => ''];
}

$organizerId = requireOrganizerSession();
$pageantId = intval($_POST['pageant_id'] ?? 0);
$action = trim(strtolower($_POST['action'] ?? 'toggle'));

if ($pageantId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid pageant id']);
    exit;
}

$pageant = fetchOwnedPageantForOrganizer($conn, $pageantId, $organizerId);
if (!$pageant) {
    $pageantExistsStmt = $conn->prepare('SELECT id FROM pageants WHERE id = ? LIMIT 1');
    $pageantExistsStmt->bind_param('i', $pageantId);
    $pageantExistsStmt->execute();
    $exists = (bool) $pageantExistsStmt->get_result()->fetch_assoc();
    $pageantExistsStmt->close();

    echo json_encode([
        'success' => false,
        'message' => $exists ? 'You do not have access to this pageant.' : 'Pageant not found.',
    ]);
    exit;
}

$control = getPageantJudgingControlState($conn, $pageantId);
$currentRound = $control['current_round'];
$currentStatus = $control['status'];

if (shouldStopJudging($action, $currentStatus)) {
    $ok = setPageantWorkflowState($conn, $pageantId, 'stopped', $currentRound['id'] ?? null);
    echo json_encode($ok
        ? [
            'success' => true,
            'message' => $currentRound
                ? 'Judging stopped for round ' . (int) $currentRound['round_order'] . '.'
                : 'Judging stopped.',
            'status' => 'stopped',
            'pageant_title' => $pageant['title'],
        ]
        : ['success' => false, 'message' => 'Failed to update judging status.']);
    exit;
}

if (($action === 'start' || $action === 'toggle') && empty($control['can_start'])) {
    echo json_encode([
        'success' => false,
        'message' => $control['status_text'] ?? 'This round cannot be started yet.',
    ]);
    exit;
}

$target = resolveTargetRoundForStart($control);
$targetRound = $target['round'];

if (!$targetRound) {
    echo json_encode([
        'success' => false,
        'message' => 'All rounds are already completed. You can finish the pageant now.',
    ]);
    exit;
}

$success = setPageantWorkflowState($conn, $pageantId, 'judging', (int) $targetRound['id']);

echo json_encode($success
    ? [
        'success' => true,
        'message' => $target['message'],
        'status' => 'judging',
        'pageant_title' => $pageant['title'],
        'current_round' => $targetRound,
    ]
    : ['success' => false, 'message' => 'Failed to update judging status.']);
?>
