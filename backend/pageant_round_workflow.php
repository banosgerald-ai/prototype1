<?php

/**
 * Pageant judging workflow state machine helpers.
 * Suggested location long-term: backend/services/pageant_workflow_state_service.php
 */
require_once __DIR__ . '/round_progression.php';

function ensurePageantWorkflowSchema(mysqli $conn): void
{
    static $checked = false;

    if ($checked) {
        return;
    }

    $checked = true;

    $statusResult = $conn->query("SHOW COLUMNS FROM pageant_status LIKE 'status'");
    $statusRow = $statusResult instanceof mysqli_result ? $statusResult->fetch_assoc() : null;
    if ($statusResult instanceof mysqli_result) {
        $statusResult->free();
    }

    $statusType = strtolower((string) ($statusRow['Type'] ?? ''));
    if ($statusType !== '' && strpos($statusType, "'stopped'") === false) {
        $conn->query("ALTER TABLE pageant_status MODIFY COLUMN status ENUM('setup','judging','stopped','completed') DEFAULT 'setup'");
    }

    $currentRoundResult = $conn->query("SHOW COLUMNS FROM pageant_status LIKE 'current_round_id'");
    $hasCurrentRoundColumn = $currentRoundResult instanceof mysqli_result && $currentRoundResult->num_rows > 0;
    if ($currentRoundResult instanceof mysqli_result) {
        $currentRoundResult->free();
    }

    if (!$hasCurrentRoundColumn) {
        $conn->query("ALTER TABLE pageant_status ADD COLUMN current_round_id INT NULL AFTER status");
    }
}

function getPageantWorkflowState(mysqli $conn, int $pageantId): array
{
    ensurePageantWorkflowSchema($conn);

    $stmt = $conn->prepare('SELECT status, current_round_id FROM pageant_status WHERE pageant_id = ? ORDER BY updated_at DESC LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return [
        'status' => $row['status'] ?? 'setup',
        'current_round_id' => isset($row['current_round_id']) ? (int) $row['current_round_id'] : null,
    ];
}

function setPageantWorkflowState(mysqli $conn, int $pageantId, string $status, ?int $currentRoundId): bool
{
    ensurePageantWorkflowSchema($conn);

    $checkStmt = $conn->prepare('SELECT id FROM pageant_status WHERE pageant_id = ? LIMIT 1');
    $checkStmt->bind_param('i', $pageantId);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($existing) {
        $stmt = $conn->prepare('UPDATE pageant_status SET status = ?, current_round_id = ?, updated_at = CURRENT_TIMESTAMP WHERE pageant_id = ?');
        $stmt->bind_param('sii', $status, $currentRoundId, $pageantId);
    } else {
        $stmt = $conn->prepare('INSERT INTO pageant_status (pageant_id, status, current_round_id) VALUES (?, ?, ?)');
        $stmt->bind_param('isi', $pageantId, $status, $currentRoundId);
    }

    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

function getOrderedPageantRounds(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('SELECT id, name, round_order, qualified_count FROM rounds WHERE pageant_id = ? ORDER BY round_order ASC, id ASC');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $rounds = [];
    while ($row = $result->fetch_assoc()) {
        $rounds[] = [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'round_order' => (int) $row['round_order'],
            'qualified_count' => $row['qualified_count'] !== null ? (int) $row['qualified_count'] : null,
        ];
    }

    $stmt->close();
    return $rounds;
}

function getPageantRoundById(mysqli $conn, int $pageantId, int $roundId): ?array
{
    $stmt = $conn->prepare('SELECT id, name, round_order, qualified_count FROM rounds WHERE pageant_id = ? AND id = ? LIMIT 1');
    $stmt->bind_param('ii', $pageantId, $roundId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }

    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'round_order' => (int) $row['round_order'],
        'qualified_count' => $row['qualified_count'] !== null ? (int) $row['qualified_count'] : null,
    ];
}

function getNextPageantRound(mysqli $conn, int $pageantId, ?int $afterRoundId): ?array
{
    $rounds = getOrderedPageantRounds($conn, $pageantId);
    if (empty($rounds)) {
        return null;
    }

    if (!$afterRoundId) {
        return $rounds[0];
    }

    foreach ($rounds as $index => $round) {
        if ((int) $round['id'] === (int) $afterRoundId) {
            return $rounds[$index + 1] ?? null;
        }
    }

    return $rounds[0];
}

function fetchSingleIntCount(mysqli $conn, string $sql, int $param): int
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $param);
    $stmt->execute();
    $total = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $total;
}

function getPageantRoundCompletionSummary(mysqli $conn, int $pageantId, int $roundId): array
{
    $judgeCount = fetchSingleIntCount($conn, 'SELECT COUNT(*) AS total FROM judge_assignments WHERE pageant_id = ?', $pageantId);
    $eligibleContestantIds = rpFetchEligibleContestantIdsForRound($conn, $pageantId, $roundId);
    $contestantCount = count($eligibleContestantIds);
    $criteriaCount = fetchSingleIntCount($conn, 'SELECT COUNT(*) AS total FROM criteria WHERE round_id = ?', $roundId);

    $expectedPerJudge = $contestantCount * $criteriaCount;
    $completedJudges = 0;

    if ($judgeCount > 0 && $expectedPerJudge > 0) {
        $placeholders = implode(',', array_fill(0, $contestantCount, '?'));
        $types = 'ii' . str_repeat('i', $contestantCount) . 'i';
        $params = array_merge([$roundId], $eligibleContestantIds, [$pageantId, $expectedPerJudge]);
        $completeStmt = $conn->prepare('
            SELECT COUNT(*) AS total
            FROM (
                SELECT ja.judge_id
                FROM judge_assignments ja
                LEFT JOIN judge_scores js
                    ON js.judge_id = ja.judge_id
                   AND js.pageant_id = ja.pageant_id
                   AND js.round_id = ?
                   AND js.contestant_id IN (' . $placeholders . ')
                WHERE ja.pageant_id = ?
                GROUP BY ja.judge_id
                HAVING COUNT(DISTINCT CONCAT_WS("-", js.contestant_id, js.criteria_id)) >= ?
            ) AS completed_judges
        ');
        $completeStmt->bind_param($types, ...$params);
        $completeStmt->execute();
        $completedJudges = (int) ($completeStmt->get_result()->fetch_assoc()['total'] ?? 0);
        $completeStmt->close();
    }

    return [
        'judge_count' => $judgeCount,
        'contestant_count' => $contestantCount,
        'criteria_count' => $criteriaCount,
        'expected_per_judge' => $expectedPerJudge,
        'completed_judges' => $completedJudges,
        'is_complete' => $judgeCount > 0 && $expectedPerJudge > 0 && $completedJudges >= $judgeCount,
    ];
}

function getCurrentPageantRound(mysqli $conn, int $pageantId): ?array
{
    $state = getPageantWorkflowState($conn, $pageantId);
    $currentRoundId = (int) ($state['current_round_id'] ?? 0);

    if ($currentRoundId <= 0) {
        return null;
    }

    return getPageantRoundById($conn, $pageantId, $currentRoundId);
}

function getPageantJudgingControlState(mysqli $conn, int $pageantId): array
{
    $state = getPageantWorkflowState($conn, $pageantId);
    $status = $state['status'] ?? 'setup';
    $currentRound = getCurrentPageantRound($conn, $pageantId);
    $currentSummary = $currentRound
        ? getPageantRoundCompletionSummary($conn, $pageantId, (int) $currentRound['id'])
        : null;

    if ($status === 'judging' && $currentRound && $currentSummary && $currentSummary['is_complete']) {
        setPageantWorkflowState($conn, $pageantId, 'stopped', (int) $currentRound['id']);
        $status = 'stopped';
    }

    $nextRound = getNextPageantRound($conn, $pageantId, $currentRound['id'] ?? null);

    $control = [
        'status' => $status,
        'current_round' => $currentRound,
        'current_round_summary' => $currentSummary,
        'next_round' => $nextRound,
        'can_start' => false,
        'can_stop' => $status === 'judging',
        'primary_label' => 'Start Judging',
        'status_text' => 'Setup: waiting to start round 1',
        'all_rounds_complete' => false,
    ];

    if ($status === 'completed') {
        $control['primary_label'] = 'Pageant Finished';
        $control['status_text'] = 'Status: completed';
        $control['all_rounds_complete'] = true;
        return $control;
    }

    if (!$currentRound) {
        if ($nextRound) {
            $control['can_start'] = true;
            $control['primary_label'] = 'Start Round ' . (int) $nextRound['round_order'];
            $control['status_text'] = 'Status: ready to start round ' . (int) $nextRound['round_order'];
        } else {
            $control['primary_label'] = 'No Rounds Available';
            $control['status_text'] = 'Status: no rounds configured';
        }
        return $control;
    }

    if ($status === 'judging') {
        $control['can_start'] = true;
        $control['primary_label'] = 'Stop Round ' . (int) $currentRound['round_order'];
        $control['status_text'] = 'Status: round ' . (int) $currentRound['round_order'] . ' is active';
        return $control;
    }

    if ($currentSummary && !$currentSummary['is_complete']) {
        $control['can_start'] = true;
        $control['primary_label'] = 'Resume Round ' . (int) $currentRound['round_order'];
        $control['status_text'] = 'Status: round ' . (int) $currentRound['round_order'] . ' is paused';
        return $control;
    }

    if ($nextRound) {
        $qualifiedCount = (int) ($currentRound['qualified_count'] ?? 0);
        if ($qualifiedCount <= 0) {
            $control['primary_label'] = 'Set Round ' . (int) $currentRound['round_order'] . ' Qualifiers';
            $control['status_text'] = 'Status: round ' . (int) $currentRound['round_order'] . ' completed. Set how many contestants advance before starting round ' . (int) $nextRound['round_order'];
            return $control;
        }

        $control['can_start'] = true;
        $control['primary_label'] = 'Start Round ' . (int) $nextRound['round_order'];
        $control['status_text'] = 'Status: round ' . (int) $currentRound['round_order'] . ' completed. Ready for round ' . (int) $nextRound['round_order'];
        return $control;
    }

    $control['primary_label'] = 'All Rounds Complete';
    $control['status_text'] = 'Status: all rounds completed. Ready to finish the pageant';
    $control['all_rounds_complete'] = true;
    return $control;
}
?>
