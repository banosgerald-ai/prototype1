<?php

require_once __DIR__ . '/round_progression.php';

/**
 * Results reporting repository/service helpers.
 * Suggested location long-term: backend/results/
 * - repositories/results_repository.php
 * - services/results_report_service.php
 */

function rrFetchPageantById(mysqli $conn, int $pageantId): ?array
{
    $stmt = $conn->prepare('SELECT id, title, event_date, event_time, location FROM pageants WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

function rrFetchPublishedPageantById(mysqli $conn, int $pageantId): ?array
{
    $stmt = $conn->prepare('SELECT id, title, event_date, event_time, location FROM pageants WHERE id = ? AND results_published = 1 LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

function rrFetchJudgesForPageant(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('
        SELECT u.id, u.username
        FROM judge_assignments ja
        INNER JOIN users u ON u.id = ja.judge_id
        WHERE ja.pageant_id = ?
        ORDER BY u.username ASC, u.id ASC
    ');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $judges = [];
    while ($row = $result->fetch_assoc()) {
        $judges[] = [
            'id' => (int) $row['id'],
            'label' => 'Judge ' . (count($judges) + 1),
            'name' => $row['username'],
        ];
    }

    $stmt->close();
    return $judges;
}

function rrFetchRoundsForPageant(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('SELECT id, name, round_order FROM rounds WHERE pageant_id = ? ORDER BY round_order ASC, id ASC');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $rounds = [];
    while ($row = $result->fetch_assoc()) {
        $roundId = (int) $row['id'];
        $rounds[$roundId] = [
            'id' => $roundId,
            'name' => $row['name'],
            'round_order' => (int) $row['round_order'],
        ];
    }

    $stmt->close();
    return $rounds;
}

function rrAttachJudgesToRounds(array $rounds, array $judges): array
{
    foreach ($rounds as &$round) {
        $round['judges'] = $judges;
        $round['rows'] = [];
    }
    unset($round);

    return $rounds;
}

function rrFetchCriteriaByRound(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('SELECT id, round_id, criteria_name, percentage FROM criteria WHERE round_id IN (SELECT id FROM rounds WHERE pageant_id = ?) ORDER BY round_id ASC, id ASC');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $criteriaByRound = [];
    while ($row = $result->fetch_assoc()) {
        $roundId = (int) $row['round_id'];
        if (!isset($criteriaByRound[$roundId])) {
            $criteriaByRound[$roundId] = [];
        }

        $criteriaByRound[$roundId][] = [
            'id' => (int) $row['id'],
            'criteria_name' => $row['criteria_name'],
            'percentage' => (float) $row['percentage'],
        ];
    }

    $stmt->close();
    return $criteriaByRound;
}

function rrFetchContestantsForPageant(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('SELECT id, contestant_number, full_name FROM contestants WHERE pageant_id = ? ORDER BY contestant_number ASC, id ASC');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $contestants = [];
    while ($row = $result->fetch_assoc()) {
        $contestantId = (int) $row['id'];
        $contestants[$contestantId] = [
            'id' => $contestantId,
            'contestant_number' => $row['contestant_number'],
            'contestant_name' => $row['full_name'],
        ];
    }

    $stmt->close();
    return $contestants;
}

function rrFetchRoundTotalsMap(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('
        SELECT
            js.round_id,
            js.contestant_id,
            js.judge_id,
            ROUND(SUM((js.score / 10) * c.percentage), 2) AS judge_total
        FROM judge_scores js
        INNER JOIN criteria c ON c.id = js.criteria_id
        WHERE js.pageant_id = ?
        GROUP BY js.round_id, js.contestant_id, js.judge_id
    ');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $scoreMap = [];
    while ($row = $result->fetch_assoc()) {
        $roundId = (int) $row['round_id'];
        $contestantId = (int) $row['contestant_id'];
        $judgeId = (int) $row['judge_id'];

        if (!isset($scoreMap[$roundId])) {
            $scoreMap[$roundId] = [];
        }
        if (!isset($scoreMap[$roundId][$contestantId])) {
            $scoreMap[$roundId][$contestantId] = [];
        }

        $scoreMap[$roundId][$contestantId][$judgeId] = (float) $row['judge_total'];
    }

    $stmt->close();
    return $scoreMap;
}

function rrFetchCriteriaScoreMap(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('
        SELECT criteria_id, contestant_id, judge_id, ROUND(AVG(score), 2) AS criteria_average
        FROM judge_scores
        WHERE pageant_id = ?
        GROUP BY criteria_id, contestant_id, judge_id
    ');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $criteriaScoreMap = [];
    while ($row = $result->fetch_assoc()) {
        $criteriaId = (int) $row['criteria_id'];
        $contestantId = (int) $row['contestant_id'];
        $judgeId = (int) $row['judge_id'];

        if (!isset($criteriaScoreMap[$criteriaId])) {
            $criteriaScoreMap[$criteriaId] = [];
        }
        if (!isset($criteriaScoreMap[$criteriaId][$contestantId])) {
            $criteriaScoreMap[$criteriaId][$contestantId] = [];
        }

        $criteriaScoreMap[$criteriaId][$contestantId][$judgeId] = (float) $row['criteria_average'];
    }

    $stmt->close();
    return $criteriaScoreMap;
}

function rrInitializeMasterRows(array $contestants): array
{
    $masterRows = [];

    foreach ($contestants as $contestantId => $contestant) {
        $masterRows[$contestantId] = [
            'contestant_id' => $contestantId,
            'contestant_number' => $contestant['contestant_number'],
            'contestant_name' => $contestant['contestant_name'],
            'round_totals' => [],
            'grand_total' => 0.0,
        ];
    }

    return $masterRows;
}

function rrBuildRoundRowsAndMasterTotals(array &$rounds, array $contestants, array $judges, array $scoreMap, array &$masterRows, array $eligibleContestantsByRound, ?int $finalRoundId): void
{
    foreach ($rounds as $roundId => &$round) {
        $eligibleIds = $eligibleContestantsByRound[$roundId] ?? [];

        foreach ($eligibleIds as $contestantId) {
            if (!isset($contestants[$contestantId])) {
                continue;
            }

            $contestant = $contestants[$contestantId];
            $judgeScores = [];
            $submittedTotals = [];

            foreach ($judges as $judge) {
                $judgeId = $judge['id'];
                $value = $scoreMap[$roundId][$contestantId][$judgeId] ?? null;

                $judgeScores[] = [
                    'judge_id' => $judgeId,
                    'value' => $value,
                ];

                if ($value !== null) {
                    $submittedTotals[] = $value;
                }
            }

            $roundTotal = count($submittedTotals) > 0
                ? round(array_sum($submittedTotals) / count($submittedTotals), 2)
                : 0.0;

            $round['rows'][] = [
                'contestant_id' => $contestantId,
                'contestant_number' => $contestant['contestant_number'],
                'contestant_name' => $contestant['contestant_name'],
                'judge_scores' => $judgeScores,
                'round_total' => $roundTotal,
            ];

            $masterRows[$contestantId]['round_totals'][$roundId] = $roundTotal;
            if ($finalRoundId !== null && $roundId === $finalRoundId) {
                $masterRows[$contestantId]['grand_total'] = $roundTotal;
            }
        }
    }

    unset($round);
}

function rrBuildMasterTotals(array $rounds, array $contestants, array $scoreMap, array &$masterRows, array $eligibleContestantsByRound, ?int $finalRoundId): void
{
    foreach ($rounds as $roundId => $round) {
        $eligibleIds = $eligibleContestantsByRound[$roundId] ?? [];

        foreach ($eligibleIds as $contestantId) {
            if (!isset($contestants[$contestantId])) {
                continue;
            }

            $submittedTotals = [];
            foreach (($scoreMap[$roundId][$contestantId] ?? []) as $value) {
                if ($value !== null) {
                    $submittedTotals[] = $value;
                }
            }

            $roundTotal = count($submittedTotals) > 0
                ? round(array_sum($submittedTotals) / count($submittedTotals), 2)
                : 0.0;

            $masterRows[$contestantId]['round_totals'][$roundId] = $roundTotal;
            if ($finalRoundId !== null && $roundId === $finalRoundId) {
                $masterRows[$contestantId]['grand_total'] = $roundTotal;
            }
        }
    }
}

function rrFilterMasterRowsToFinalists(array $masterRows, array $eligibleContestantsByRound, ?int $finalRoundId): array
{
    if ($finalRoundId === null) {
        return $masterRows;
    }

    $finalists = $eligibleContestantsByRound[$finalRoundId] ?? [];
    if (empty($finalists)) {
        return [];
    }

    $finalistSet = array_fill_keys(array_map('intval', $finalists), true);

    return array_filter($masterRows, static function ($row) use ($finalistSet) {
        return isset($finalistSet[(int) $row['contestant_id']]);
    });
}

function rrEnsureTieBreakOverridesColumn(mysqli $conn): void
{
    $result = $conn->query("SHOW COLUMNS FROM pageants LIKE 'results_tie_break_overrides'");
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    if (!$exists) {
        $conn->query("ALTER TABLE pageants ADD COLUMN results_tie_break_overrides LONGTEXT NULL DEFAULT NULL");
    }
}

function rrFetchTieBreakOverrides(mysqli $conn, int $pageantId): array
{
    rrEnsureTieBreakOverridesColumn($conn);

    $stmt = $conn->prepare('SELECT results_tie_break_overrides FROM pageants WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $decoded = json_decode($row['results_tie_break_overrides'] ?? '', true);
    return is_array($decoded) ? $decoded : [];
}

function rrSaveTieBreakOverrides(mysqli $conn, int $pageantId, array $overrides): bool
{
    rrEnsureTieBreakOverridesColumn($conn);

    $payload = json_encode($overrides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $stmt = $conn->prepare('UPDATE pageants SET results_tie_break_overrides = ? WHERE id = ?');
    $stmt->bind_param('si', $payload, $pageantId);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function rrScoreKey(float $score): string
{
    return number_format($score, 2, '.', '');
}

function rrResolveTieGroupOrder(array $groupRows, array $tieBreakOverrides): array
{
    usort($groupRows, function ($a, $b) {
        return ((int) $a['contestant_number']) <=> ((int) $b['contestant_number']);
    });

    $scoreKey = rrScoreKey((float) ($groupRows[0]['grand_total'] ?? 0));
    $override = $tieBreakOverrides[$scoreKey] ?? null;
    if (!is_array($override) || count($groupRows) <= 1) {
        return [$groupRows, false];
    }

    $byContestantId = [];
    foreach ($groupRows as $row) {
        $byContestantId[(int) $row['contestant_id']] = $row;
    }

    $normalizedOverride = array_map('intval', $override);
    $expectedIds = array_keys($byContestantId);
    sort($normalizedOverride);
    $sortedExpected = $expectedIds;
    sort($sortedExpected);

    if ($normalizedOverride !== $sortedExpected) {
        return [$groupRows, false];
    }

    $orderedRows = [];
    foreach ($override as $contestantId) {
        $contestantId = (int) $contestantId;
        $orderedRows[] = $byContestantId[$contestantId];
    }

    return [$orderedRows, true];
}

function rrSortAndRankMasterRows(array $masterRows, array $tieBreakOverrides = []): array
{
    $masterRows = array_values($masterRows);

    foreach ($masterRows as &$row) {
        $row['grand_total'] = round($row['grand_total'], 2);
    }
    unset($row);

    $groups = [];
    foreach ($masterRows as $row) {
        $scoreKey = rrScoreKey((float) $row['grand_total']);
        if (!isset($groups[$scoreKey])) {
            $groups[$scoreKey] = [];
        }
        $groups[$scoreKey][] = $row;
    }

    uksort($groups, function ($a, $b) {
        return (float) $b <=> (float) $a;
    });

    $rankCursor = 1;
    $rankedRows = [];
    foreach ($groups as $scoreKey => $groupRows) {
        [$orderedRows, $tieResolved] = rrResolveTieGroupOrder($groupRows, $tieBreakOverrides);
        $groupSize = count($orderedRows);

        foreach ($orderedRows as $index => $row) {
            $row['is_tied'] = $groupSize > 1;
            $row['tie_group_key'] = $scoreKey;
            $row['tie_group_size'] = $groupSize;
            $row['tie_position'] = $index + 1;
            $row['tie_resolved'] = $groupSize > 1 ? $tieResolved : false;
            $row['chairman_selected'] = $groupSize > 1 ? $tieResolved : false;
            $row['score_rank'] = $rankCursor;
            $row['rank'] = $groupSize > 1 && !$tieResolved ? $rankCursor : ($rankCursor + $index);
            $row['highlight'] = $row['rank'] <= 3;
            $rankedRows[] = $row;
        }

        $rankCursor += $groupSize;
    }

    return $rankedRows;
}
?>
