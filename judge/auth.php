<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../backend/pageant_round_workflow.php';
require_once __DIR__ . '/../backend/round_progression.php';

/**
 * Judge auth/session and workflow helpers.
 * Suggested location long-term: judge/services/judge_session_service.php
 */
function requireJudgeAuth(): void
{
    if (empty($_SESSION['judge_id'])) {
        header('Location: ../html/login.php');
        exit;
    }
}

function getJudgeBaseContext(mysqli $conn): array
{
    $judgeId = (int) ($_SESSION['judge_id'] ?? 0);

    if ($judgeId <= 0) {
        throw new RuntimeException('Judge session is incomplete.');
    }

    $stmt = $conn->prepare("SELECT id AS judge_id, username AS judge_name, email FROM users WHERE id = ? AND role = 'judge' LIMIT 1");
    $stmt->bind_param('i', $judgeId);
    $stmt->execute();
    $judge = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$judge) {
        throw new RuntimeException('Judge account was not found.');
    }

    return $judge;
}

function getPageantWorkflowStatus(mysqli $conn, int $pageantId): string
{
    $state = getPageantWorkflowState($conn, $pageantId);
    return $state['status'] ?? 'setup';
}

function getLatestAssignedPageant(mysqli $conn, int $judgeId): ?array
{
    $stmt = $conn->prepare('
        SELECT p.id AS pageant_id, p.title, p.location, p.event_date, p.event_time
        FROM judge_assignments ja
        INNER JOIN pageants p ON p.id = ja.pageant_id
        WHERE ja.judge_id = ?
        ORDER BY ja.assigned_at DESC, ja.id DESC
        LIMIT 1
    ');
    $stmt->bind_param('i', $judgeId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }

    $pageantId = (int) $row['pageant_id'];

    return [
        'pageant_id' => $pageantId,
        'title' => $row['title'],
        'location' => $row['location'],
        'event_date' => $row['event_date'],
        'event_time' => $row['event_time'],
        'status' => getPageantWorkflowStatus($conn, $pageantId),
    ];
}

function getAssignedPageants(mysqli $conn, int $judgeId): array
{
    $latestPageant = getLatestAssignedPageant($conn, $judgeId);
    return $latestPageant ? [$latestPageant] : [];
}

function getSelectedJudgePageantContext(mysqli $conn): array
{
    $judge = getJudgeBaseContext($conn);
    $latestPageant = getLatestAssignedPageant($conn, (int) $judge['judge_id']);

    if (!$latestPageant) {
        throw new RuntimeException('Judge account is not assigned to any pageant yet.');
    }

    $requestedPageantId = (int) ($_GET['pageant_id'] ?? $_POST['pageant_id'] ?? $_SESSION['judge_selected_pageant_id'] ?? 0);
    $pageantId = (int) $latestPageant['pageant_id'];

    if ($requestedPageantId > 0 && $requestedPageantId !== $pageantId) {
        $_SESSION['judge_flash'] = [
            'type' => 'info',
            'message' => 'Only your latest assigned pageant is available in the judge panel.',
        ];
    }

    $stmt = $conn->prepare('
        SELECT p.id AS pageant_id, p.title AS pageant_title, p.location, p.event_date, p.event_time
        FROM judge_assignments ja
        INNER JOIN pageants p ON p.id = ja.pageant_id
        WHERE ja.judge_id = ? AND p.id = ?
        LIMIT 1
    ');
    $stmt->bind_param('ii', $judge['judge_id'], $pageantId);
    $stmt->execute();
    $pageant = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pageant) {
        throw new RuntimeException('You are not assigned to this pageant.');
    }

    $_SESSION['judge_selected_pageant_id'] = (int) $pageant['pageant_id'];
    $_SESSION['judge_pageant_id'] = (int) $pageant['pageant_id'];
    $_SESSION['judge_pageant_title'] = $pageant['pageant_title'];

    return [
        'judge_id' => (int) $judge['judge_id'],
        'judge_name' => $judge['judge_name'],
        'email' => $judge['email'],
        'pageant_id' => (int) $pageant['pageant_id'],
        'pageant_title' => $pageant['pageant_title'],
        'location' => $pageant['location'],
        'event_date' => $pageant['event_date'],
        'event_time' => $pageant['event_time'],
    ];
}

function getJudgeSessionContext(mysqli $conn): array
{
    return getSelectedJudgePageantContext($conn);
}

function getPageantContestantCount(mysqli $conn, int $pageantId): int
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM contestants WHERE pageant_id = ?');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $total = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $total;
}

function getJudgeRoundProgress(mysqli $conn, int $judgeId, int $pageantId): array
{
    $workflowState = getPageantWorkflowState($conn, $pageantId);
    $activeRoundId = (int) ($workflowState['current_round_id'] ?? 0);

    $stmt = $conn->prepare('
        SELECT r.id, r.name, r.round_order, COUNT(c.id) AS criteria_count
        FROM rounds r
        LEFT JOIN criteria c ON c.round_id = r.id
        WHERE r.pageant_id = ?
        GROUP BY r.id, r.name, r.round_order
        ORDER BY r.round_order ASC, r.id ASC
    ');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $rounds = [];
    while ($row = $result->fetch_assoc()) {
        $roundId = (int) $row['id'];
        $criteriaCount = (int) $row['criteria_count'];
        $eligibleContestantIds = rpFetchEligibleContestantIdsForRound($conn, $pageantId, $roundId);
        $totalContestants = count($eligibleContestantIds);
        $scoredContestants = 0;

        if ($criteriaCount > 0 && $totalContestants > 0) {
            $placeholders = implode(',', array_fill(0, $totalContestants, '?'));
            $types = 'iii' . str_repeat('i', $totalContestants) . 'i';
            $params = array_merge([$judgeId, $pageantId, $roundId], $eligibleContestantIds, [$criteriaCount]);
            $completeStmt = $conn->prepare('
                SELECT COUNT(*) AS total
                FROM (
                    SELECT c.id
                    FROM contestants c
                    LEFT JOIN judge_scores js
                       ON js.contestant_id = c.id
                       AND js.judge_id = ?
                       AND js.pageant_id = ?
                       AND js.round_id = ?
                    WHERE c.id IN (' . $placeholders . ')
                    GROUP BY c.id
                    HAVING COUNT(DISTINCT js.criteria_id) >= ?
                ) AS completed_contestants
            ');
            $completeStmt->bind_param($types, ...$params);
            $completeStmt->execute();
            $scoredContestants = (int) ($completeStmt->get_result()->fetch_assoc()['total'] ?? 0);
            $completeStmt->close();
        }

        $roundSummary = getPageantRoundCompletionSummary($conn, $pageantId, $roundId);

        $rounds[$roundId] = [
            'id' => $roundId,
            'name' => $row['name'],
            'round_order' => (int) $row['round_order'],
            'criteria_count' => $criteriaCount,
            'total_contestants' => $totalContestants,
            'scored_contestants' => $scoredContestants,
            'is_completed' => $totalContestants > 0 && $criteriaCount > 0 && $scoredContestants >= $totalContestants,
            'all_judges_completed' => $roundSummary['is_complete'],
            'completed_judges' => $roundSummary['completed_judges'],
            'judge_count' => $roundSummary['judge_count'],
            'is_active_round' => $activeRoundId > 0 && $activeRoundId === $roundId,
        ];
    }

    $stmt->close();
    return $rounds;
}

function isJudgePageantComplete(mysqli $conn, int $judgeId, int $pageantId): bool
{
    $progress = getJudgeRoundProgress($conn, $judgeId, $pageantId);

    if (empty($progress)) {
        return false;
    }

    foreach ($progress as $round) {
        if (!$round['is_completed']) {
            return false;
        }
    }

    return true;
}

function judgeActivityTableExists(mysqli $conn): bool
{
    static $checked = false;
    static $exists = false;

    if ($checked) {
        return $exists;
    }

    $checked = true;
    $result = $conn->query("SHOW TABLES LIKE 'judge_activity'");
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    return $exists;
}

function upsertJudgeActivity(mysqli $conn, int $judgeId, int $pageantId, ?int $contestantId, string $status): void
{
    if (!judgeActivityTableExists($conn)) {
        return;
    }

    $stmt = $conn->prepare('
        INSERT INTO judge_activity (judge_id, pageant_id, current_contestant_id, status)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            current_contestant_id = VALUES(current_contestant_id),
            status = VALUES(status),
            last_update = CURRENT_TIMESTAMP
    ');
    $stmt->bind_param('iiis', $judgeId, $pageantId, $contestantId, $status);
    $stmt->execute();
    $stmt->close();
}
?>
