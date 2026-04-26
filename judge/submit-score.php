<?php
require_once __DIR__ . '/../config/session.php';
require_once 'auth.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../backend/organizer_notifications.php';
require_once __DIR__ . '/../backend/round_progression.php';

// Judge score submit controller. Suggested location long-term: judge/controllers/scoring/submit_score_controller.php
requireJudgeAuth();
$context = getJudgeSessionContext($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: choose-pageant.php');
    exit;
}

$judgeId = (int) $context['judge_id'];
$pageantId = (int) $context['pageant_id'];
$contestantId = intval($_POST['contestant_id'] ?? 0);
$scoreInputs = $_POST['scores'] ?? [];
$workflowState = getPageantWorkflowState($conn, $pageantId);
$activeRoundId = (int) ($workflowState['current_round_id'] ?? 0);
$activeRound = $activeRoundId > 0 ? getPageantRoundById($conn, $pageantId, $activeRoundId) : null;

if (getPageantWorkflowStatus($conn, $pageantId) !== 'judging' || !$activeRound) {
    $_SESSION['judge_flash'] = ['type' => 'warning', 'message' => 'Judging is currently closed.'];
    header('Location: choose-pageant.php');
    exit;
}

if ($contestantId <= 0 || !is_array($scoreInputs) || count($scoreInputs) === 0) {
    $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => 'Invalid score submission.'];
    header('Location: choose-pageant.php');
    exit;
}

$contestantStmt = $conn->prepare('SELECT id FROM contestants WHERE id = ? AND pageant_id = ? LIMIT 1');
$contestantStmt->bind_param('ii', $contestantId, $pageantId);
$contestantStmt->execute();
$contestantExists = $contestantStmt->get_result()->fetch_assoc();
$contestantStmt->close();

if (!$contestantExists) {
    $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => 'Contestant not found for this pageant.'];
    header('Location: choose-pageant.php');
    exit;
}

if (!rpIsContestantEligibleForRound($conn, $pageantId, $activeRoundId, $contestantId)) {
    $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => 'This contestant is not qualified for the active round.'];
    header('Location: choose-pageant.php');
    exit;
}

$criteriaStmt = $conn->prepare('SELECT id FROM criteria WHERE round_id = ?');
$criteriaStmt->bind_param('i', $activeRoundId);
$criteriaStmt->execute();
$criteriaResult = $criteriaStmt->get_result();
$validCriteriaIds = [];
while ($row = $criteriaResult->fetch_assoc()) {
    $validCriteriaIds[] = (int) $row['id'];
}
$criteriaStmt->close();

if (empty($validCriteriaIds)) {
    $_SESSION['judge_flash'] = ['type' => 'warning', 'message' => 'No criteria found for the active round.'];
    header('Location: choose-pageant.php');
    exit;
}

$existingStmt = $conn->prepare('SELECT COUNT(*) AS total FROM judge_scores WHERE judge_id = ? AND contestant_id = ? AND pageant_id = ? AND round_id = ?');
$existingStmt->bind_param('iiii', $judgeId, $contestantId, $pageantId, $activeRoundId);
$existingStmt->execute();
$existingCount = (int) ($existingStmt->get_result()->fetch_assoc()['total'] ?? 0);
$existingStmt->close();

if ($existingCount >= count($validCriteriaIds)) {
    $_SESSION['judge_flash'] = ['type' => 'warning', 'message' => 'You have already submitted scores for this contestant in the active round.'];
    header('Location: score-contestant.php?contestant_id=' . $contestantId . '&pageant_id=' . $pageantId);
    exit;
}

$conn->begin_transaction();

try {
    $insertStmt = $conn->prepare('INSERT INTO judge_scores (pageant_id, round_id, criteria_id, contestant_id, judge_id, score) VALUES (?, ?, ?, ?, ?, ?)');

    foreach ($validCriteriaIds as $criteriaId) {
        if (!array_key_exists((string) $criteriaId, $scoreInputs) && !array_key_exists($criteriaId, $scoreInputs)) {
            throw new Exception('Please provide scores for all criteria.');
        }

        $value = trim((string) ($scoreInputs[$criteriaId] ?? $scoreInputs[(string) $criteriaId]));
        if ($value === '' || !is_numeric($value)) {
            throw new Exception('Scores must be valid numbers from 1 to 10.');
        }

        $score = (float) $value;
        if ($score < 1 || $score > 10) {
            throw new Exception('Scores must be between 1 and 10.');
        }

        $insertStmt->bind_param('iiiiid', $pageantId, $activeRoundId, $criteriaId, $contestantId, $judgeId, $score);
        $insertStmt->execute();
    }
    $insertStmt->close();

    $roundSummary = getPageantRoundCompletionSummary($conn, $pageantId, $activeRoundId);
    if ($roundSummary['is_complete']) {
        setPageantWorkflowState($conn, $pageantId, 'stopped', $activeRoundId);

        $pageantStmt = $conn->prepare('
            SELECT p.organizer_id, p.title, u.username AS organizer_name, u.email AS organizer_email
            FROM pageants p
            INNER JOIN users u ON u.id = p.organizer_id
            WHERE p.id = ?
            LIMIT 1
        ');
        $pageantStmt->bind_param('i', $pageantId);
        $pageantStmt->execute();
        $pageant = $pageantStmt->get_result()->fetch_assoc();
        $pageantStmt->close();

        if ($pageant) {
            $nextRound = getNextPageantRound($conn, $pageantId, $activeRoundId);
            $notificationTitle = 'Round ' . (int) $activeRound['round_order'] . ' scoring is complete';
            $notificationMessage = $nextRound
                ? 'All judges have finished scoring ' . $activeRound['name'] . ' for ' . $pageant['title'] . '. You can now proceed to round ' . (int) $nextRound['round_order'] . '.'
                : 'All judges have finished scoring the final round for ' . $pageant['title'] . '. You can now finish the pageant.';
            $notificationLink = '../html/pageant-dashboard.php?pageant_id=' . $pageantId;
            $notificationEventKey = 'round_complete_' . $pageantId . '_' . $activeRoundId;

            createOrganizerNotification(
                $conn,
                (int) $pageant['organizer_id'],
                'scoring',
                $notificationTitle,
                $notificationMessage,
                $notificationLink,
                $notificationEventKey
            );

            sendOrganizerNotificationEmailOnce(
                $conn,
                (int) $pageant['organizer_id'],
                $notificationEventKey,
                $pageant['organizer_email'],
                $pageant['organizer_name'],
                $notificationTitle,
                $notificationMessage,
                $notificationLink
            );
        }
    }

    $totalContestants = rpFetchEligibleContestantCountForRound($conn, $pageantId, $activeRoundId);

    $scoredContestantsStmt = $conn->prepare('SELECT COUNT(DISTINCT contestant_id) AS total FROM judge_scores WHERE judge_id = ? AND pageant_id = ? AND round_id = ?');
    $scoredContestantsStmt->bind_param('iii', $judgeId, $pageantId, $activeRoundId);
    $scoredContestantsStmt->execute();
    $scoredContestants = (int) ($scoredContestantsStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $scoredContestantsStmt->close();

    $nextStatus = ($totalContestants > 0 && $scoredContestants >= $totalContestants) ? 'finished' : 'waiting';
    $activityContestantId = $nextStatus === 'finished' ? null : $contestantId;
    upsertJudgeActivity($conn, $judgeId, $pageantId, $activityContestantId, $nextStatus);

    $conn->commit();

    $_SESSION['judge_flash'] = ['type' => 'success', 'message' => $roundSummary['is_complete']
        ? 'Scores submitted. All judges finished the active round. Please wait for the organizer to start the next round.'
        : 'Scores submitted successfully.'];
    header('Location: choose-pageant.php');
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => $e->getMessage() ?: 'Failed to submit scores.'];
    header('Location: score-contestant.php?contestant_id=' . $contestantId . '&pageant_id=' . $pageantId);
    exit;
}
?>
