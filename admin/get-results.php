<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';
require_once '../backend/auth_check.php';
require_once '../backend/pageant_publication.php';
require_once '../backend/round_awards.php';
require_once '../backend/results_reporting.php';
require_once '../backend/round_progression.php';

header('Content-Type: application/json');

// Controller entrypoint. Suggested location long-term: admin/controllers/get_results_controller.php
$pageant_id = intval($_GET['pageant_id'] ?? 0);
if ($pageant_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid pageant id',
    ]);
    exit;
}

try {
    $pageant = rrFetchPageantById($conn, $pageant_id);
    if (!$pageant) {
        throw new RuntimeException('Pageant not found.');
    }

    $publication = getPageantPublicationState($conn, $pageant_id);

    $judges = rrFetchJudgesForPageant($conn, $pageant_id);
    $rounds = rrAttachJudgesToRounds(rrFetchRoundsForPageant($conn, $pageant_id), $judges);
    $criteriaByRound = rrFetchCriteriaByRound($conn, $pageant_id);
    $contestants = rrFetchContestantsForPageant($conn, $pageant_id);
    $scoreMap = rrFetchRoundTotalsMap($conn, $pageant_id);
    $criteriaScoreMap = rrFetchCriteriaScoreMap($conn, $pageant_id);
    $tieBreakOverrides = rrFetchTieBreakOverrides($conn, $pageant_id);
    $eligibleContestantsByRound = rpBuildEligibleContestantMap($conn, $pageant_id, array_values($rounds));
    $finalRoundId = rpFetchFinalRoundId($conn, $pageant_id);

    $masterRows = rrInitializeMasterRows($contestants);
    rrBuildRoundRowsAndMasterTotals($rounds, $contestants, $judges, $scoreMap, $masterRows, $eligibleContestantsByRound, $finalRoundId);
    $masterRows = rrFilterMasterRowsToFinalists($masterRows, $eligibleContestantsByRound, $finalRoundId);
    $masterRows = rrSortAndRankMasterRows($masterRows, $tieBreakOverrides);

    $isPageantComplete = getPageantCompletionStatus($conn, $pageant_id);
    $criteriaAwards = computeCriteriaAwards($rounds, $contestants, $criteriaByRound, $criteriaScoreMap, $isPageantComplete);

    echo json_encode([
        'success' => true,
        'pageant' => [
            'id' => (int) $pageant['id'],
            'title' => $pageant['title'],
        ],
        'publication' => $publication,
        'judges' => $judges,
        'rounds' => array_values($rounds),
        'master_sheet' => $masterRows,
        'criteria_awards' => $criteriaAwards,
        'is_pageant_complete' => $isPageantComplete,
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
