<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';
require_once 'pageant_publication.php';
require_once 'round_awards.php';
require_once 'results_reporting.php';
require_once 'round_progression.php';

header('Content-Type: application/json');

// Public API controller. Suggested location long-term: backend/controllers/public_results_controller.php
$pageant_id = intval($_GET['pageant_id'] ?? 0);
if ($pageant_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid pageant id',
    ]);
    exit;
}

try {
    ensurePageantPublicationColumns($conn);

    $pageant = rrFetchPublishedPageantById($conn, $pageant_id);
    if (!$pageant) {
        throw new RuntimeException('Published results not found for this pageant.');
    }

    $publication = getPageantPublicationState($conn, $pageant_id);

    $rounds = rrFetchRoundsForPageant($conn, $pageant_id);
    $criteriaByRound = rrFetchCriteriaByRound($conn, $pageant_id);
    $contestants = rrFetchContestantsForPageant($conn, $pageant_id);
    $scoreMap = rrFetchRoundTotalsMap($conn, $pageant_id);
    $criteriaScoreMap = rrFetchCriteriaScoreMap($conn, $pageant_id);
    $tieBreakOverrides = rrFetchTieBreakOverrides($conn, $pageant_id);
    $eligibleContestantsByRound = rpBuildEligibleContestantMap($conn, $pageant_id, array_values($rounds));
    $finalRoundId = rpFetchFinalRoundId($conn, $pageant_id);

    $masterRows = rrInitializeMasterRows($contestants);
    rrBuildMasterTotals($rounds, $contestants, $scoreMap, $masterRows, $eligibleContestantsByRound, $finalRoundId);
    $masterRows = rrFilterMasterRowsToFinalists($masterRows, $eligibleContestantsByRound, $finalRoundId);
    $masterRows = rrSortAndRankMasterRows($masterRows, $tieBreakOverrides);

    $isPageantComplete = getPageantCompletionStatus($conn, $pageant_id);
    $criteriaAwards = computeCriteriaAwards($rounds, $contestants, $criteriaByRound, $criteriaScoreMap, $isPageantComplete);

    echo json_encode([
        'success' => true,
        'pageant' => [
            'id' => (int) $pageant['id'],
            'title' => $pageant['title'],
            'event_date' => $pageant['event_date'],
            'event_time' => $pageant['event_time'],
            'location' => $pageant['location'],
        ],
        'publication' => $publication,
        'rounds' => array_values($rounds),
        'master_sheet' => $masterRows,
        'criteria_awards' => $criteriaAwards,
        'generated_at' => date('Y-m-d H:i:s'),
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}

$conn->close();
?>
