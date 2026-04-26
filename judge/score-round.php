<?php
require_once __DIR__ . '/../config/session.php';
require_once 'auth.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../backend/organizer_notifications.php';
require_once __DIR__ . '/../backend/round_progression.php';

requireJudgeAuth();

try {
    $context = getSelectedJudgePageantContext($conn);
} catch (Throwable $e) {
    $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
    header('Location: choose-pageant.php');
    exit;
}

$judgeId = (int) $context['judge_id'];
$pageantId = (int) $context['pageant_id'];
$roundId = (int) ($_GET['round_id'] ?? $_POST['round_id'] ?? 0);

if ($roundId <= 0) {
    $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => 'Invalid round selected.'];
    header('Location: rounds.php?pageant_id=' . $pageantId);
    exit;
}

$roundStmt = $conn->prepare('SELECT id, name, round_order FROM rounds WHERE id = ? AND pageant_id = ? LIMIT 1');
$roundStmt->bind_param('ii', $roundId, $pageantId);
$roundStmt->execute();
$round = $roundStmt->get_result()->fetch_assoc();
$roundStmt->close();

if (!$round) {
    $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => 'Round not found for this pageant.'];
    header('Location: rounds.php?pageant_id=' . $pageantId);
    exit;
}

$pageantStatus = getPageantWorkflowStatus($conn, $pageantId);
$workflowState = getPageantWorkflowState($conn, $pageantId);
$activeRoundId = (int) ($workflowState['current_round_id'] ?? 0);
$isLocked = $activeRoundId !== (int) $round['id'];
$isJudgingOpen = $pageantStatus === 'judging';

$criteriaStmt = $conn->prepare('SELECT id, criteria_name, percentage FROM criteria WHERE round_id = ? ORDER BY id ASC');
$criteriaStmt->bind_param('i', $roundId);
$criteriaStmt->execute();
$criteriaResult = $criteriaStmt->get_result();
$criteria = [];
while ($row = $criteriaResult->fetch_assoc()) {
    $criteria[] = [
        'id' => (int) $row['id'],
        'criteria_name' => $row['criteria_name'],
        'percentage' => $row['percentage'],
    ];
}
$criteriaStmt->close();
$criteriaCount = count($criteria);

$requestedContestantId = (int) ($_GET['contestant_id'] ?? $_POST['current_contestant_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contestantId = (int) ($_POST['contestant_id'] ?? 0);
    $currentContestantId = (int) ($_POST['current_contestant_id'] ?? 0);
    $scoreInputs = $_POST['scores'] ?? [];

    if (!$isJudgingOpen) {
        $_SESSION['judge_flash'] = ['type' => 'warning', 'message' => 'Judging is currently paused for this round.'];
        header('Location: score-round.php?pageant_id=' . $pageantId . '&round_id=' . $roundId);
        exit;
    }

    if ($isLocked) {
        $_SESSION['judge_flash'] = ['type' => 'warning', 'message' => 'This round is not active yet. Please wait for the organizer.'];
        header('Location: rounds.php?pageant_id=' . $pageantId);
        exit;
    }

    if ($contestantId <= 0 || $criteriaCount === 0 || !is_array($scoreInputs) || count($scoreInputs) === 0) {
        $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => 'Invalid score submission.'];
        header('Location: score-round.php?pageant_id=' . $pageantId . '&round_id=' . $roundId);
        exit;
    }

    $contestantStmt = $conn->prepare('SELECT id, contestant_number, full_name FROM contestants WHERE id = ? AND pageant_id = ? LIMIT 1');
    $contestantStmt->bind_param('ii', $contestantId, $pageantId);
    $contestantStmt->execute();
    $contestantExists = $contestantStmt->get_result()->fetch_assoc();
    $contestantStmt->close();

    if (!$contestantExists) {
        $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => 'Contestant not found for this pageant.'];
        header('Location: score-round.php?pageant_id=' . $pageantId . '&round_id=' . $roundId);
        exit;
    }

    if (!rpIsContestantEligibleForRound($conn, $pageantId, $roundId, $contestantId)) {
        $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => 'This contestant is not qualified for this round.'];
        header('Location: score-round.php?pageant_id=' . $pageantId . '&round_id=' . $roundId);
        exit;
    }

    $existingStmt = $conn->prepare('SELECT COUNT(*) AS total FROM judge_scores WHERE judge_id = ? AND pageant_id = ? AND round_id = ? AND contestant_id = ?');
    $existingStmt->bind_param('iiii', $judgeId, $pageantId, $roundId, $contestantId);
    $existingStmt->execute();
    $existingCount = (int) ($existingStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $existingStmt->close();

    if ($existingCount >= $criteriaCount) {
        $_SESSION['judge_flash'] = ['type' => 'warning', 'message' => 'You already scored contestant #' . (int) $contestantExists['contestant_number'] . ' for this round.'];
        header('Location: score-round.php?pageant_id=' . $pageantId . '&round_id=' . $roundId);
        exit;
    }

    $conn->begin_transaction();

    try {
        $insertStmt = $conn->prepare('INSERT INTO judge_scores (pageant_id, round_id, criteria_id, contestant_id, judge_id, score) VALUES (?, ?, ?, ?, ?, ?)');

        foreach ($criteria as $criterion) {
            $criterionId = (int) $criterion['id'];
            if (!array_key_exists((string) $criterionId, $scoreInputs) && !array_key_exists($criterionId, $scoreInputs)) {
                throw new RuntimeException('Please provide scores for all criteria.');
            }

            $value = $scoreInputs[$criterionId] ?? $scoreInputs[(string)$criterionId] ?? null;
              if ($value === null) {
                  throw new RuntimeException('Please provide scores for all criteria.');
              }
              // ✅ FIX: allow comma or dot decimals
              $value = str_replace(',', '.', trim((string)$value));
              // ✅ validate numeric
              if ($value === '' || !is_numeric($value)) {
                  throw new RuntimeException('Scores must be valid numbers.');
              }
              $score = (float) $value;
              // ✅ enforce 1–10 range (with decimals allowed)
              if ($score < 1 || $score > 10) {
                  throw new RuntimeException('Scores must be between 1 and 10.');
              }

            $score = (float) $value;
            if ($score < 1 || $score > 10) {
                throw new RuntimeException('Scores must be between 1 and 10.');
            }

            $insertStmt->bind_param('iiiiid', $pageantId, $roundId, $criterionId, $contestantId, $judgeId, $score);
            $insertStmt->execute();
        }
        $insertStmt->close();

        $roundSummary = getPageantRoundCompletionSummary($conn, $pageantId, $roundId);
        if ($roundSummary['is_complete']) {
            setPageantWorkflowState($conn, $pageantId, 'stopped', $roundId);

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
                $nextRound = getNextPageantRound($conn, $pageantId, $roundId);
                $notificationTitle = 'Round ' . (int) $round['round_order'] . ' scoring is complete';
                $notificationMessage = $nextRound
                    ? 'All judges have finished scoring ' . $round['name'] . ' for ' . $pageant['title'] . '. You may now start round ' . (int) $nextRound['round_order'] . '.'
                    : 'All judges have finished scoring the final round for ' . $pageant['title'] . '. You can now finish the pageant.';
                $notificationLink = '../html/pageant-dashboard.php?pageant_id=' . $pageantId;
                $notificationEventKey = 'round_complete_' . $pageantId . '_' . $roundId;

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

        $isPageantComplete = isJudgePageantComplete($conn, $judgeId, $pageantId);
        $nextStatus = $isPageantComplete ? 'finished' : 'waiting';
        upsertJudgeActivity($conn, $judgeId, $pageantId, $nextStatus === 'finished' ? null : $contestantId, $nextStatus);

        $conn->commit();
        $scoreCounts = [];
        if (!empty($eligibleContestantIds) && $criteriaCount > 0) {
            $placeholders = implode(',', array_fill(0, count($eligibleContestantIds), '?'));
            $types = 'iii' . str_repeat('i', count($eligibleContestantIds));
            $params = array_merge([$judgeId, $pageantId, $roundId], $eligibleContestantIds);
            $scoreCountStmt = $conn->prepare("
                SELECT contestant_id, COUNT(DISTINCT criteria_id) AS scored_criteria
                FROM judge_scores
                WHERE judge_id = ? AND pageant_id = ? AND round_id = ? AND contestant_id IN ($placeholders)
                GROUP BY contestant_id
            ");
            $scoreCountStmt->bind_param($types, ...$params);
            $scoreCountStmt->execute();
            $scoreCountResult = $scoreCountStmt->get_result();
            while ($row = $scoreCountResult->fetch_assoc()) {
                $scoreCounts[(int) $row['contestant_id']] = (int) $row['scored_criteria'];
            }
            $scoreCountStmt->close();
        }

        $nextContestantId = 0;
        foreach ($eligibleContestantIds as $eligibleId) {
            if ((int) $eligibleId === $contestantId) {
                continue;
            }

            if (($scoreCounts[(int) $eligibleId] ?? 0) < $criteriaCount) {
                $nextContestantId = (int) $eligibleId;
                break;
            }
        }

        if ($nextContestantId <= 0) {
            foreach ($eligibleContestantIds as $eligibleId) {
                if ((int) $eligibleId !== $contestantId) {
                    $nextContestantId = (int) $eligibleId;
                    break;
                }
            }
        }

        if ($nextContestantId <= 0) {
            $nextContestantId = $currentContestantId > 0 ? $currentContestantId : $contestantId;
        }

        $_SESSION['judge_flash'] = ['type' => 'success', 'message' => $roundSummary['is_complete']
            ? 'Scores saved. All judges finished this round. Please wait for the organizer to start the next round.'
            : 'Scores saved for contestant #' . (int) $contestantExists['contestant_number'] . '.'];
        header('Location: score-round.php?pageant_id=' . $pageantId . '&round_id=' . $roundId . '&contestant_id=' . $nextContestantId);
        exit;
    } catch (Throwable $e) {
        $conn->rollback();
        $_SESSION['judge_flash'] = ['type' => 'danger', 'message' => $e->getMessage() ?: 'Failed to submit scores.'];
        $fallbackContestantId = $currentContestantId > 0 ? $currentContestantId : $contestantId;
        $redirectUrl = 'score-round.php?pageant_id=' . $pageantId . '&round_id=' . $roundId;
        if ($fallbackContestantId > 0) {
            $redirectUrl .= '&contestant_id=' . $fallbackContestantId;
        }
        header('Location: ' . $redirectUrl);
        exit;
    }
}

$contestants = [];
$eligibleContestantIds = rpFetchEligibleContestantIdsForRound($conn, $pageantId, $roundId);
if (!empty($eligibleContestantIds)) {
    $placeholders = implode(',', array_fill(0, count($eligibleContestantIds), '?'));
    $types = 'iii' . str_repeat('i', count($eligibleContestantIds));
    $params = array_merge([$judgeId, $pageantId, $roundId], $eligibleContestantIds);

    $contestantStmt = $conn->prepare("
        SELECT c.id, c.contestant_number, c.full_name, c.photo_path,
               COUNT(DISTINCT js.criteria_id) AS scored_criteria
        FROM contestants c
        LEFT JOIN judge_scores js
            ON js.contestant_id = c.id
           AND js.judge_id = ?
           AND js.pageant_id = ?
           AND js.round_id = ?
        WHERE c.id IN ($placeholders)
        GROUP BY c.id, c.contestant_number, c.full_name, c.photo_path
        ORDER BY c.contestant_number ASC, c.id ASC
    ");
    $contestantStmt->bind_param($types, ...$params);
    $contestantStmt->execute();
    $contestantResult = $contestantStmt->get_result();
    while ($row = $contestantResult->fetch_assoc()) {
        $contestants[] = [
            'id' => (int) $row['id'],
            'contestant_number' => (int) $row['contestant_number'],
            'full_name' => $row['full_name'],
            'photo_url' => !empty($row['photo_path']) ? '../' . ltrim($row['photo_path'], '/') : null,
            'is_scored' => $criteriaCount > 0 && (int) $row['scored_criteria'] >= $criteriaCount,
        ];
    }
    $contestantStmt->close();
}

$existingScores = [];
if (!empty($contestants)) {
    $scoreMapStmt = $conn->prepare('SELECT contestant_id, criteria_id, score FROM judge_scores WHERE judge_id = ? AND pageant_id = ? AND round_id = ?');
    $scoreMapStmt->bind_param('iii', $judgeId, $pageantId, $roundId);
    $scoreMapStmt->execute();
    $scoreMapResult = $scoreMapStmt->get_result();
    while ($row = $scoreMapResult->fetch_assoc()) {
        $cid = (int) $row['contestant_id'];
        $crid = (int) $row['criteria_id'];
        if (!isset($existingScores[$cid])) {
            $existingScores[$cid] = [];
        }
        $existingScores[$cid][$crid] = $row['score'];
    }
    $scoreMapStmt->close();
}

$flash = $_SESSION['judge_flash'] ?? null;
unset($_SESSION['judge_flash']);
$scoredContestants = 0;
foreach ($contestants as $contestant) {
    if ($contestant['is_scored']) $scoredContestants++;
}
$totalContestants = count($contestants);
$initialContestantIndex = 0;
$roundDisplayTitle = trim((string) ($round['name'] ?? ''));
$defaultRoundTitle = 'Round ' . (int) $round['round_order'];

if ($roundDisplayTitle === '' || strcasecmp($roundDisplayTitle, $defaultRoundTitle) === 0) {
    $roundHeading = $defaultRoundTitle;
} else {
    $roundHeading = $defaultRoundTitle . ': ' . $roundDisplayTitle;
}

if ($requestedContestantId > 0) {
    foreach ($contestants as $index => $contestant) {
        if ((int) $contestant['id'] === $requestedContestantId) {
            $initialContestantIndex = $index;
            break;
        }
    }
} else {
    foreach ($contestants as $index => $contestant) {
        if (!$contestant['is_scored']) {
            $initialContestantIndex = $index;
            break;
        }
    }
}

if ($isJudgingOpen && !$isLocked && $totalContestants > 0) {
    $firstPendingContestantId = 0;
    foreach ($contestants as $contestant) {
        if (!$contestant['is_scored']) {
            $firstPendingContestantId = (int) $contestant['id'];
            break;
        }
    }
    if ($firstPendingContestantId <= 0) {
        $firstPendingContestantId = (int) $contestants[0]['id'];
    }
    upsertJudgeActivity($conn, $judgeId, $pageantId, $firstPendingContestantId, $scoredContestants >= $totalContestants && $totalContestants > 0 ? 'finished' : 'scoring');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Judge Scoring</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="shortcut icon" href="../favicon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/judge-dashboard.css">
</head>
<body class="judge-dashboard-body">
  <div class="judge-layout">
    <aside class="judge-sidebar" data-judge-sidebar>
      <div class="judge-brand">
        <div class="judge-brand-mark">Judge Panel</div>
        <div class="judge-brand-sub"><?php echo htmlspecialchars($context['pageant_title']); ?></div>
      </div>
      <nav class="judge-nav">
        <a href="choose-pageant.php" class="judge-nav-link">Current Pageant</a>
        <a href="rounds.php?pageant_id=<?php echo $pageantId; ?>" class="judge-nav-link active">Scoring Workspace</a>
        <a href="logout.php" class="judge-nav-link logout-link">Logout</a>
      </nav>
    </aside>

    <main class="judge-content">
      <section class="judge-topbar">
        <div class="judge-topbar-copy">
          <h1><?php echo htmlspecialchars($roundHeading); ?></h1>
          <p class="judge-topbar-subtitle">Score each contestant carefully and submit one completed evaluation per contestant.</p>
        </div>
        <div class="judge-topbar-actions">
          <button type="button" class="judge-menu-btn" data-judge-sidebar-toggle aria-label="Open menu">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
              <path d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
          </button>
          <a href="rounds.php?pageant_id=<?php echo $pageantId; ?>" class="btn judge-btn-soft">Back to Rounds</a>
        </div>
      </section>

      <section class="judge-grid judge-page-body">
        <div class="judge-section-span-12">
          <div class="judge-card">
            <div class="judge-card-body">
              <div class="judge-stat-grid">
                <div class="judge-stat">
                  <span class="judge-stat-label">Round Status</span>
                  <div class="judge-stat-value"><?php echo htmlspecialchars($pageantStatus); ?></div>
                </div>
                <div class="judge-stat">
                  <span class="judge-stat-label">Scored</span>
                  <div class="judge-stat-value"><?php echo (int) $scoredContestants; ?> / <?php echo (int) $totalContestants; ?></div>
                </div>
                <div class="judge-stat">
                  <span class="judge-stat-label">Criteria</span>
                  <div class="judge-stat-value"><?php echo $criteriaCount; ?></div>
                </div>
              </div>
              <div class="judge-note mt-3">
                <?php if (!$isJudgingOpen): ?>Judging is currently paused for this round.
                <?php elseif ($isLocked): ?>This round is not active yet. Please wait for the organizer.
                <?php elseif ($criteriaCount === 0): ?>No criteria were found for this round yet.
                <?php else: ?>Complete all criteria for each contestant before moving to the next one.
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <?php if ($flash): ?>
          <div class="judge-section-span-12">
            <div class="alert judge-alert mb-0"><?php echo htmlspecialchars($flash['message']); ?></div>
          </div>
        <?php endif; ?>

        <?php if (empty($contestants)): ?>
          <div class="judge-section-span-12">
            <div class="judge-card">
              <div class="judge-card-body">
                <div class="judge-empty">No contestants are available for this pageant yet.</div>
              </div>
            </div>
          </div>
        <?php else: ?>
          <div class="judge-section-span-12">
            <div class="judge-card">
              <div class="judge-card-body">
                <div class="judge-toolbar judge-toolbar-score">
                  <div>
                    <div class="judge-counter" id="swipeCounter">Contestant 1 of <?php echo count($contestants); ?></div>
                    <div class="judge-hint">Swipe left or right on mobile, or use the buttons to move between contestants.</div>
                  </div>
                  <div class="judge-nav-actions">
                    <button type="button" class="btn judge-btn-soft" id="prevContestantBtn">&#8592; Prev</button>
                    <button type="button" class="btn judge-btn-soft" id="nextContestantBtn">Next &#8594;</button>
                  </div>
                </div>

                <div class="judge-slides" id="contestantSwipeTrack">
                  <?php foreach ($contestants as $index => $contestant):
                    $contestantId = (int) $contestant['id'];
                    $alreadyScored = $contestant['is_scored'];
                    $savedScores = $existingScores[$contestantId] ?? [];
                  ?>
                    <section class="judge-score-card swipe-slide" data-index="<?php echo $index; ?>" data-contestant-id="<?php echo $contestantId; ?>">
                      <div class="judge-score-head judge-score-head-compact">
                        <div class="judge-contestant-meta judge-contestant-meta-compact">
                          <div class="judge-contestant-visual">
                            <?php if (!empty($contestant['photo_url'])): ?>
                              <img src="<?php echo htmlspecialchars($contestant['photo_url']); ?>"
                                   alt="<?php echo htmlspecialchars($contestant['full_name']); ?>"
                                   class="judge-contestant-photo">
                            <?php else: ?>
                              <div class="judge-photo-placeholder">No Photo</div>
                            <?php endif; ?>
                            <a href="contestant-profile.php?contestant_id=<?php echo $contestantId; ?>&round_id=<?php echo $roundId; ?>"
                               class="judge-photo-link">View Info</a>
                          </div>
                          <div class="judge-contestant-copy">
                            <p class="judge-item-meta mb-1">Contestant #<?php echo (int) $contestant['contestant_number']; ?></p>
                            <h3 class="judge-contestant-name"><?php echo htmlspecialchars($contestant['full_name']); ?></h3>
                            <p class="judge-item-meta mb-0">Round: <?php echo htmlspecialchars($round['name']); ?></p>
                          </div>
                        </div>
                        <span class="judge-status-pill <?php echo $alreadyScored ? 'status-completed' : 'status-waiting'; ?>">
                          <?php echo $alreadyScored ? 'Scored' : 'Pending'; ?>
                        </span>
                      </div>

                      <div class="judge-score-body">
                        <div class="judge-score-panel">
                          <div class="judge-score-panel-head">
                            <div>
                              <p class="judge-score-kicker">Scoring Sheet</p>
                              <h4 class="judge-score-panel-title">Enter scores for each criterion</h4>
                            </div>
                            <div class="judge-score-scale">Score range: 1.00 to 10.00</div>
                          </div>

                          <form method="post">
                            <input type="hidden" name="pageant_id" value="<?php echo $pageantId; ?>">
                            <input type="hidden" name="round_id" value="<?php echo $roundId; ?>">
                            <input type="hidden" name="contestant_id" value="<?php echo $contestantId; ?>">
                            <input type="hidden" name="current_contestant_id" value="<?php echo $contestantId; ?>">

                            <div class="judge-form-grid mb-4">
                              <?php foreach ($criteria as $criterion):
                                $criterionId = (int) $criterion['id'];
                              ?>
                                <div class="judge-criteria-row">
                                  <div>
                                    <h4 class="judge-criteria-title"><?php echo htmlspecialchars($criterion['criteria_name']); ?></h4>
                                    <p class="judge-criteria-meta">Weight: <?php echo htmlspecialchars($criterion['percentage']); ?>%</p>
                                  </div>
                                  <div>
                                    <input
                                      type="number"
                                      name="scores[<?php echo $criterionId; ?>]"
                                      class="judge-input judge-score-input"
                                      min="1"
                                      max="10"
                                      step="0.01"
                                      inputmode="decimal"
                                      pattern="[0-9]+([.,][0-9]{1,2})?"
                                      placeholder="1.00 to 10.00"
                                      value="<?php echo htmlspecialchars((string) ($savedScores[$criterionId] ?? '')); ?>"
                                      
                                      <?php echo (!$isJudgingOpen || $isLocked || $alreadyScored || $criteriaCount === 0) ? 'disabled' : 'required'; ?>
                                    >
                                  </div>
                                </div>
                              <?php endforeach; ?>
                            </div>

                            <button type="submit" class="btn judge-btn w-100"
                              <?php echo (!$isJudgingOpen || $isLocked || $alreadyScored || $criteriaCount === 0) ? 'disabled' : ''; ?>>
                              Submit Score
                            </button>
                          </form>
                        </div>
                      </div>
                    </section>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <!-- Mobile bottom navigation -->
  <nav class="judge-bottom-nav" aria-label="Quick navigation">
  <a href="choose-pageant.php" class="judge-bottom-nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
      <polyline points="9 22 9 12 15 12 15 22"/>
    </svg>
    Home
  </a>
  <a href="rounds.php?pageant_id=<?php echo $pageantId; ?>" class="judge-bottom-nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
      <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
    </svg>
    Rounds
  </a>
  <a href="logout.php" class="judge-bottom-nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
      <polyline points="16 17 21 12 16 7"/>
      <line x1="21" y1="12" x2="9" y2="12"/>
    </svg>
    Logout
  </a>
</nav>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/judge-dashboard.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const pageantId = <?php echo (int) $pageantId; ?>;
      let liveSignature = '<?php echo htmlspecialchars(($pageantStatus ?? 'setup') . '|' . (string) ($activeRoundId ?? 0)); ?>';
      const slides = Array.from(document.querySelectorAll('.swipe-slide'));
      const swipeTrack = document.getElementById('contestantSwipeTrack');
      const counter = document.getElementById('swipeCounter');
      const prevBtn = document.getElementById('prevContestantBtn');
      const nextBtn = document.getElementById('nextContestantBtn');
      const totalSlides = slides.length;
      let activeIndex = <?php echo (int) $initialContestantIndex; ?>;
      let scrollSyncTimer = null;
      let isProgrammaticScroll = false;

      const goToIndex = (nextIndex) => {
        if (!slides.length) return;
        const boundedIndex = Math.max(0, Math.min(nextIndex, totalSlides - 1));
        if (boundedIndex === activeIndex) return;
        activeIndex = boundedIndex;
        renderSlides();
      };

      const syncActiveContestantUrl = () => {
        const activeSlide = slides[activeIndex];
        const activeContestantId = activeSlide?.dataset.contestantId || '';
        const url = new URL(window.location.href);
        if (activeContestantId) {
          url.searchParams.set('contestant_id', activeContestantId);
          window.history.replaceState({}, '', url);
        }
      };

      const updateSlideUi = () => {
        if (!slides.length) return;

        if (counter) {
          counter.textContent = `Contestant ${activeIndex + 1} of ${totalSlides}`;
        }

        if (prevBtn) prevBtn.disabled = activeIndex <= 0;
        if (nextBtn) nextBtn.disabled = activeIndex >= totalSlides - 1;
      };

      const renderSlides = (behavior = 'smooth') => {
        if (!slides.length) return;

        updateSlideUi();
        syncActiveContestantUrl();

        if (swipeTrack) {
          const targetLeft = activeIndex * swipeTrack.clientWidth;
          isProgrammaticScroll = true;
          swipeTrack.scrollTo({ left: targetLeft, behavior });
          window.setTimeout(() => {
            isProgrammaticScroll = false;
          }, behavior === 'smooth' ? 320 : 50);
        }
      };

      const pollLiveState = async () => {
        try {
          const response = await fetch(`get-live-state.php?pageant_id=${pageantId}`, { cache: 'no-store' });
          const data = await response.json();
          if (!data.success) return;
          const nextSignature = `${data.status || ''}|${data.current_round_id || 0}`;
          if (nextSignature !== liveSignature) window.location.reload();
        } catch (error) {
          console.error(error);
        }
      };

      window.setInterval(pollLiveState, 3000);

      prevBtn?.addEventListener('click', () => {
        goToIndex(activeIndex - 1);
      });

      nextBtn?.addEventListener('click', () => {
        goToIndex(activeIndex + 1);
      });

      swipeTrack?.addEventListener('scroll', () => {
        if (!swipeTrack || isProgrammaticScroll) return;

        window.clearTimeout(scrollSyncTimer);
        scrollSyncTimer = window.setTimeout(() => {
          const nextIndex = Math.round(swipeTrack.scrollLeft / Math.max(swipeTrack.clientWidth, 1));
          const boundedIndex = Math.max(0, Math.min(nextIndex, totalSlides - 1));
          if (boundedIndex !== activeIndex) {
            activeIndex = boundedIndex;
            updateSlideUi();
            syncActiveContestantUrl();
          }
        }, 70);
      }, { passive: true });

      window.addEventListener('resize', () => {
        renderSlides('auto');
      });

      renderSlides('auto');
    });
  </script>
</body>
</html>
