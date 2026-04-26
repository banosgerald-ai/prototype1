<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';
require_once '../backend/auth_check.php';
require_once '../backend/results_reporting.php';
require_once '../backend/round_progression.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.',
    ]);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$pageantId = (int) ($payload['pageant_id'] ?? 0);
$contestantId = (int) ($payload['contestant_id'] ?? 0);
$direction = strtolower(trim((string) ($payload['direction'] ?? '')));

if ($pageantId <= 0 || $contestantId <= 0 || !in_array($direction, ['up', 'down'], true)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid tie-break request.',
    ]);
    exit;
}

try {
    $pageant = rrFetchPageantById($conn, $pageantId);
    if (!$pageant) {
        throw new RuntimeException('Pageant not found.');
    }

    $rounds = rrFetchRoundsForPageant($conn, $pageantId);
    $contestants = rrFetchContestantsForPageant($conn, $pageantId);
    $scoreMap = rrFetchRoundTotalsMap($conn, $pageantId);
    $tieBreakOverrides = rrFetchTieBreakOverrides($conn, $pageantId);
    $eligibleContestantsByRound = rpBuildEligibleContestantMap($conn, $pageantId, array_values($rounds));
    $finalRoundId = rpFetchFinalRoundId($conn, $pageantId);

    $masterRows = rrInitializeMasterRows($contestants);
    rrBuildMasterTotals($rounds, $contestants, $scoreMap, $masterRows, $eligibleContestantsByRound, $finalRoundId);
    $masterRows = rrFilterMasterRowsToFinalists($masterRows, $eligibleContestantsByRound, $finalRoundId);
    $rankedRows = rrSortAndRankMasterRows($masterRows, $tieBreakOverrides);

    $targetRow = null;
    foreach ($rankedRows as $row) {
        if ((int) $row['contestant_id'] === $contestantId) {
            $targetRow = $row;
            break;
        }
    }

    if (!$targetRow) {
        throw new RuntimeException('Contestant not found in current results.');
    }

    if (empty($targetRow['is_tied'])) {
        throw new RuntimeException('Chairman selection is available only for contestants with equal final-round scores.');
    }

    $groupRows = array_values(array_filter($rankedRows, function ($row) use ($targetRow) {
        return ($row['tie_group_key'] ?? null) === ($targetRow['tie_group_key'] ?? null);
    }));

    $orderedIds = array_map(static fn($row) => (int) $row['contestant_id'], $groupRows);
    $currentIndex = array_search($contestantId, $orderedIds, true);
    if ($currentIndex === false) {
        throw new RuntimeException('Contestant position could not be resolved.');
    }

    $swapIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
    if (!isset($orderedIds[$swapIndex])) {
        throw new RuntimeException($direction === 'up'
            ? 'This contestant is already at the top of the tie group.'
            : 'This contestant is already at the bottom of the tie group.');
    }

    $temp = $orderedIds[$currentIndex];
    $orderedIds[$currentIndex] = $orderedIds[$swapIndex];
    $orderedIds[$swapIndex] = $temp;

    $tieBreakOverrides[(string) $targetRow['tie_group_key']] = array_values($orderedIds);
    if (!rrSaveTieBreakOverrides($conn, $pageantId, $tieBreakOverrides)) {
        throw new RuntimeException('Failed to save chairman selection.');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Chairman tie-break selection updated successfully.',
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}

$conn->close();
?>
