<?php
require_once __DIR__ . '/../config/session.php';
require_once "auth.php";

requireJudgeAuth();
$context = getJudgeSessionContext($conn);

$judgeId = (int) $context['judge_id'];
$pageantId = (int) $context['pageant_id'];
$contestantId = intval($_GET['contestant_id'] ?? 0);
$pageantStatus = getPageantWorkflowStatus($conn, $pageantId);
$workflowState = getPageantWorkflowState($conn, $pageantId);
$activeRoundId = (int) ($workflowState['current_round_id'] ?? 0);
$activeRound = $activeRoundId > 0 ? getPageantRoundById($conn, $pageantId, $activeRoundId) : null;

if ($contestantId <= 0) {
    die('Invalid contestant.');
}

$contestantStmt = $conn->prepare("SELECT id, contestant_number, full_name FROM contestants WHERE id = ? AND pageant_id = ? LIMIT 1");
$contestantStmt->bind_param("ii", $contestantId, $pageantId);
$contestantStmt->execute();
$contestant = $contestantStmt->get_result()->fetch_assoc();
$contestantStmt->close();

if (!$contestant) {
    die('Contestant not found for this pageant.');
}

$criteria = [];
if ($activeRound) {
    $criteriaStmt = $conn->prepare(" 
        SELECT c.id, c.criteria_name, c.percentage, r.name AS round_name
        FROM criteria c
        INNER JOIN rounds r ON r.id = c.round_id
        WHERE r.pageant_id = ? AND r.id = ?
        ORDER BY c.id ASC
    ");
    $criteriaStmt->bind_param("ii", $pageantId, $activeRoundId);
    $criteriaStmt->execute();
    $criteriaResult = $criteriaStmt->get_result();
    while ($row = $criteriaResult->fetch_assoc()) {
        $criteria[] = $row;
    }
    $criteriaStmt->close();
}

$scoreCheckStmt = $conn->prepare("SELECT COUNT(*) AS total FROM judge_scores WHERE judge_id = ? AND contestant_id = ? AND pageant_id = ? AND round_id = ?");
$scoreCheckStmt->bind_param("iiii", $judgeId, $contestantId, $pageantId, $activeRoundId);
$scoreCheckStmt->execute();
$existingScoreCount = (int) $scoreCheckStmt->get_result()->fetch_assoc()['total'];
$scoreCheckStmt->close();

$alreadyScored = count($criteria) > 0 && $existingScoreCount >= count($criteria);
$canJudge = $pageantStatus === 'judging' && $activeRound !== null;

if ($canJudge && !$alreadyScored) {
    upsertJudgeActivity($conn, $judgeId, $pageantId, $contestantId, 'scoring');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Score Contestant</title>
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
          <h1>Score Contestant</h1>
          <p class="judge-topbar-subtitle">Submit the active-round scores for contestant #<?php echo (int) $contestant['contestant_number']; ?>.</p>
        </div>
        <div class="judge-topbar-actions">
          <button type="button" class="judge-menu-btn" data-judge-sidebar-toggle aria-label="Toggle sidebar">☰</button>
          <a href="contestant-profile.php?contestant_id=<?php echo (int) $contestant['id']; ?>" class="btn judge-btn-soft">Back to Profile</a>
        </div>
      </section>

      <section class="judge-grid">
        <div class="judge-section-span-4">
          <div class="judge-card">
            <div class="judge-card-body">
              <h2 class="judge-card-title">Contestant</h2>
              <p class="judge-card-text mb-3">Current contestant selected for judging.</p>
              <div class="judge-note mt-0">
                Contestant #<?php echo (int) $contestant['contestant_number']; ?><br>
                <?php echo htmlspecialchars($contestant['full_name']); ?><br>
                <?php if ($activeRound): ?>Active round: <?php echo htmlspecialchars($activeRound['name']); ?><?php else: ?>No active round<?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="judge-section-span-8">
          <div class="judge-card">
            <div class="judge-card-body">
              <?php if (!$activeRound): ?>
                <div class="alert judge-alert mb-0">No active round is available yet. Please wait for the organizer.</div>
              <?php elseif (!$canJudge): ?>
                <div class="alert judge-alert mb-0">Judging is currently closed.</div>
              <?php elseif ($alreadyScored): ?>
                <div class="alert judge-alert mb-4">You have already submitted scores for this contestant in the active round.</div>
              <?php endif; ?>

              <?php if (empty($criteria)): ?>
                <div class="alert judge-alert mb-0">No criteria available for the active round yet.</div>
              <?php else: ?>
                <form method="post" action="submit-score.php" id="scoreForm">
                  <input type="hidden" name="contestant_id" value="<?php echo (int) $contestant['id']; ?>">

                  <div class="table-responsive mb-4">
                    <table class="judge-table">
                      <thead>
                        <tr>
                          <th>Round</th>
                          <th>Criteria</th>
                          <th>Weight</th>
                          <th>Score</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($criteria as $item): ?>
                          <tr>
                            <td><?php echo htmlspecialchars($item['round_name']); ?></td>
                            <td><?php echo htmlspecialchars($item['criteria_name']); ?></td>
                            <td><?php echo htmlspecialchars($item['percentage']); ?>%</td>
                            <td>
                              <input type="number" name="scores[<?php echo (int) $item['id']; ?>]" class="judge-input" min="1" max="10" step="0.01" inputmode="decimal" required <?php echo (!$canJudge || $alreadyScored || !$activeRound) ? 'disabled' : ''; ?>>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>

                  <button type="submit" class="btn judge-btn" <?php echo (!$canJudge || $alreadyScored || !$activeRound) ? 'disabled' : ''; ?>>Submit Score</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/judge-dashboard.js"></script>
</body>
</html>
