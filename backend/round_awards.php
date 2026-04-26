<?php

/**
 * Shared scoring summary for pageant-completion checks.
 * Suggested location long-term: backend/services/pageant_scoring_service.php
 */
require_once __DIR__ . '/round_progression.php';

function getPageantScoringSummary(mysqli $conn, int $pageantId): array
{
    $judgeStmt = $conn->prepare('SELECT COUNT(*) AS total FROM judge_assignments WHERE pageant_id = ?');
    $judgeStmt->bind_param('i', $pageantId);
    $judgeStmt->execute();
    $judgeCount = (int) ($judgeStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $judgeStmt->close();

    $contestantStmt = $conn->prepare('SELECT COUNT(*) AS total FROM contestants WHERE pageant_id = ?');
    $contestantStmt->bind_param('i', $pageantId);
    $contestantStmt->execute();
    $contestantCount = (int) ($contestantStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $contestantStmt->close();

    $rounds = rpFetchOrderedRounds($conn, $pageantId);
    $criteriaCount = 0;
    $expectedScores = 0;
    $actualScores = 0;

    foreach ($rounds as $round) {
        $roundId = (int) $round['id'];

        $criteriaStmt = $conn->prepare('SELECT COUNT(*) AS total FROM criteria WHERE round_id = ?');
        $criteriaStmt->bind_param('i', $roundId);
        $criteriaStmt->execute();
        $roundCriteriaCount = (int) ($criteriaStmt->get_result()->fetch_assoc()['total'] ?? 0);
        $criteriaStmt->close();

        $criteriaCount += $roundCriteriaCount;
        $eligibleContestantIds = rpFetchEligibleContestantIdsForRound($conn, $pageantId, $roundId);
        $eligibleContestantCount = count($eligibleContestantIds);
        $expectedScores += $judgeCount * $eligibleContestantCount * $roundCriteriaCount;

        if ($eligibleContestantCount > 0) {
            $placeholders = implode(',', array_fill(0, $eligibleContestantCount, '?'));
            $types = 'ii' . str_repeat('i', $eligibleContestantCount);
            $params = array_merge([$pageantId, $roundId], $eligibleContestantIds);

            $actualStmt = $conn->prepare('
                SELECT COUNT(DISTINCT CONCAT_WS("-", judge_id, round_id, contestant_id, criteria_id)) AS total
                FROM judge_scores
                WHERE pageant_id = ?
                  AND round_id = ?
                  AND contestant_id IN (' . $placeholders . ')
            ');
            $actualStmt->bind_param($types, ...$params);
            $actualStmt->execute();
            $actualScores += (int) ($actualStmt->get_result()->fetch_assoc()['total'] ?? 0);
            $actualStmt->close();
        }
    }

    return [
        'judge_count' => $judgeCount,
        'contestant_count' => $contestantCount,
        'criteria_count' => $criteriaCount,
        'expected_scores' => $expectedScores,
        'actual_scores' => $actualScores,
        'completion_status' => ($expectedScores > 0 && $actualScores >= $expectedScores) ? 'COMPLETE' : 'INCOMPLETE',
    ];
}

function getPageantCompletionStatus(mysqli $conn, int $pageantId): bool
{
    $summary = getPageantScoringSummary($conn, $pageantId);
    if ((int) $summary['expected_scores'] <= 0) {
        return false;
    }

    return (int) $summary['actual_scores'] >= (int) $summary['expected_scores'];
}

function computeCriteriaAwards(array $rounds, array $contestants, array $criteriaByRound, array $criteriaScoreMap, bool $isPageantComplete): array
{
    if (!$isPageantComplete) {
        return [];
    }

    $awards = [];

    foreach ($rounds as $roundId => $round) {
        $criteriaList = $criteriaByRound[$roundId] ?? [];
        if (count($criteriaList) === 0) {
            continue;
        }

        foreach ($criteriaList as $criterion) {
            $leaders = [];
            $highestScore = null;
            $criterionId = (int) $criterion['id'];

            foreach ($contestants as $contestantId => $contestant) {
                $scores = $criteriaScoreMap[$criterionId][$contestantId] ?? [];
                if (count($scores) === 0) {
                    continue;
                }

                $finalScore = round(array_sum($scores) / count($scores), 2);

                if ($highestScore === null || $finalScore > $highestScore) {
                    $highestScore = $finalScore;
                    $leaders = [[
                        'contestant_id' => $contestantId,
                        'contestant_number' => $contestant['contestant_number'],
                        'contestant_name' => $contestant['contestant_name'],
                        'score' => $finalScore,
                    ]];
                    continue;
                }

                if ($finalScore === $highestScore) {
                    $leaders[] = [
                        'contestant_id' => $contestantId,
                        'contestant_number' => $contestant['contestant_number'],
                        'contestant_name' => $contestant['contestant_name'],
                        'score' => $finalScore,
                    ];
                }
            }

            if ($highestScore === null || count($leaders) === 0) {
                continue;
            }

            $awards[] = [
                'round_id' => (int) $roundId,
                'round_name' => $round['name'],
                'criteria_id' => $criterionId,
                'criteria_name' => $criterion['criteria_name'],
                'award_name' => 'Best in ' . $criterion['criteria_name'],
                'score' => $highestScore,
                'is_tie' => count($leaders) > 1,
                'winners' => $leaders,
            ];
        }
    }

    return $awards;
}
?>
