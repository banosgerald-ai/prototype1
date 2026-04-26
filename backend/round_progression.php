<?php

/**
 * Round qualification helpers.
 * Centralizes "who is eligible in this round?" so scoring, completion checks,
 * and results all use the same elimination logic.
 */

function rpFetchRoundRecord(mysqli $conn, int $pageantId, int $roundId): ?array
{
    $stmt = $conn->prepare('
        SELECT id, pageant_id, name, round_order, qualified_count
        FROM rounds
        WHERE id = ? AND pageant_id = ?
        LIMIT 1
    ');
    $stmt->bind_param('ii', $roundId, $pageantId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }

    return [
        'id' => (int) $row['id'],
        'pageant_id' => (int) $row['pageant_id'],
        'name' => $row['name'],
        'round_order' => (int) $row['round_order'],
        'qualified_count' => $row['qualified_count'] !== null ? (int) $row['qualified_count'] : null,
    ];
}

function rpFetchRoundByOrder(mysqli $conn, int $pageantId, int $roundOrder): ?array
{
    $stmt = $conn->prepare('
        SELECT id, pageant_id, name, round_order, qualified_count
        FROM rounds
        WHERE pageant_id = ? AND round_order = ?
        LIMIT 1
    ');
    $stmt->bind_param('ii', $pageantId, $roundOrder);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }

    return [
        'id' => (int) $row['id'],
        'pageant_id' => (int) $row['pageant_id'],
        'name' => $row['name'],
        'round_order' => (int) $row['round_order'],
        'qualified_count' => $row['qualified_count'] !== null ? (int) $row['qualified_count'] : null,
    ];
}

function rpFetchOrderedRounds(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('
        SELECT id, pageant_id, name, round_order, qualified_count
        FROM rounds
        WHERE pageant_id = ?
        ORDER BY round_order ASC, id ASC
    ');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $rounds = [];
    while ($row = $result->fetch_assoc()) {
        $rounds[] = [
            'id' => (int) $row['id'],
            'pageant_id' => (int) $row['pageant_id'],
            'name' => $row['name'],
            'round_order' => (int) $row['round_order'],
            'qualified_count' => $row['qualified_count'] !== null ? (int) $row['qualified_count'] : null,
        ];
    }

    $stmt->close();
    return $rounds;
}

function rpFetchAllContestantIds(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('
        SELECT id
        FROM contestants
        WHERE pageant_id = ?
        ORDER BY contestant_number ASC, id ASC
    ');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $ids = [];
    while ($row = $result->fetch_assoc()) {
        $ids[] = (int) $row['id'];
    }

    $stmt->close();
    return $ids;
}

function rpFetchQualifiedContestantIdsFromPreviousRound(mysqli $conn, int $pageantId, int $previousRoundId, int $qualifiedCount): array
{
    if ($qualifiedCount <= 0) {
        return [];
    }

    $stmt = $conn->prepare('
        SELECT ranked.contestant_id
        FROM (
            SELECT
                judge_totals.contestant_id,
                ROUND(AVG(judge_totals.judge_total), 2) AS round_total,
                MIN(c.contestant_number) AS contestant_number
            FROM (
                SELECT
                    js.contestant_id,
                    js.judge_id,
                    SUM((js.score / 10) * cr.percentage) AS judge_total
                FROM judge_scores js
                INNER JOIN criteria cr ON cr.id = js.criteria_id
                WHERE js.pageant_id = ?
                  AND js.round_id = ?
                GROUP BY js.contestant_id, js.judge_id
            ) AS judge_totals
            INNER JOIN contestants c
                ON c.id = judge_totals.contestant_id
            GROUP BY judge_totals.contestant_id
            ORDER BY round_total DESC, contestant_number ASC, judge_totals.contestant_id ASC
            LIMIT ?
        ) AS ranked
        ORDER BY ranked.round_total DESC, ranked.contestant_number ASC, ranked.contestant_id ASC
    ');
    $stmt->bind_param('iii', $pageantId, $previousRoundId, $qualifiedCount);
    $stmt->execute();
    $result = $stmt->get_result();

    $ids = [];
    while ($row = $result->fetch_assoc()) {
        $ids[] = (int) $row['contestant_id'];
    }

    $stmt->close();
    return $ids;
}

function rpFetchEligibleContestantIdsForRound(mysqli $conn, int $pageantId, int $roundId): array
{
    $currentRound = rpFetchRoundRecord($conn, $pageantId, $roundId);
    if (!$currentRound) {
        return [];
    }

    if ((int) $currentRound['round_order'] === 1) {
        return rpFetchAllContestantIds($conn, $pageantId);
    }

    $previousRound = rpFetchRoundByOrder($conn, $pageantId, (int) $currentRound['round_order'] - 1);
    if (!$previousRound) {
        return [];
    }

    $qualifiedCount = (int) ($previousRound['qualified_count'] ?? 0);
    return rpFetchQualifiedContestantIdsFromPreviousRound($conn, $pageantId, (int) $previousRound['id'], $qualifiedCount);
}

function rpFetchEligibleContestantCountForRound(mysqli $conn, int $pageantId, int $roundId): int
{
    return count(rpFetchEligibleContestantIdsForRound($conn, $pageantId, $roundId));
}

function rpIsContestantEligibleForRound(mysqli $conn, int $pageantId, int $roundId, int $contestantId): bool
{
    $eligibleIds = rpFetchEligibleContestantIdsForRound($conn, $pageantId, $roundId);
    return in_array($contestantId, $eligibleIds, true);
}

function rpBuildEligibleContestantMap(mysqli $conn, int $pageantId, array $rounds): array
{
    $map = [];
    foreach ($rounds as $round) {
        $roundId = (int) $round['id'];
        $map[$roundId] = rpFetchEligibleContestantIdsForRound($conn, $pageantId, $roundId);
    }

    return $map;
}

function rpFetchFinalRoundId(mysqli $conn, int $pageantId): ?int
{
    $stmt = $conn->prepare('SELECT id FROM rounds WHERE pageant_id = ? ORDER BY round_order DESC, id DESC LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ? (int) $row['id'] : null;
}
?>
