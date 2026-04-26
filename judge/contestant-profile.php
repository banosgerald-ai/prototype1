<?php
require_once __DIR__ . '/../config/session.php';
require_once "auth.php";

requireJudgeAuth();
$context = getJudgeSessionContext($conn);

$pageantId = (int) $context['pageant_id'];
$contestantId = intval($_GET['contestant_id'] ?? 0);
$returnRoundId = (int) ($_GET['round_id'] ?? 0);
$workflowState = getPageantWorkflowState($conn, $pageantId);
$pageantStatus = getPageantWorkflowStatus($conn, $pageantId);
$activeRoundId = (int) ($workflowState['current_round_id'] ?? 0);
$activeRound = $activeRoundId > 0 ? getPageantRoundById($conn, $pageantId, $activeRoundId) : null;

if ($contestantId <= 0) {
    die('Invalid contestant.');
}

$contestantStmt = $conn->prepare("
    SELECT id, contestant_number, full_name, nickname, age, representing, photo_path, hometown, talent, advocacy, biography
    FROM contestants
    WHERE id = ? AND pageant_id = ?
    LIMIT 1
");
$contestantStmt->bind_param("ii", $contestantId, $pageantId);
$contestantStmt->execute();
$contestant = $contestantStmt->get_result()->fetch_assoc();
$contestantStmt->close();

if (!$contestant) {
    die('Contestant not found for this pageant.');
}

$photoUrl = !empty($contestant['photo_path']) ? '../' . ltrim($contestant['photo_path'], '/') : null;
$judgingStarted = $pageantStatus === 'judging' && $activeRound !== null;
$backUrl = $returnRoundId > 0
    ? 'score-round.php?pageant_id=' . $pageantId . '&round_id=' . $returnRoundId
    : 'choose-pageant.php';
$backLabel = $returnRoundId > 0 ? 'Back to Round' : 'Back to Dashboard';
$judgeActionUrl = $returnRoundId > 0
    ? 'score-round.php?pageant_id=' . $pageantId . '&round_id=' . $returnRoundId
    : 'score-contestant.php?contestant_id=' . (int) $contestant['id'];
$judgeActionLabel = $returnRoundId > 0 ? 'Back to Scoring' : 'Start Judging';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contestant Profile</title>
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
        <a href="rounds.php?pageant_id=<?php echo $pageantId; ?>" class="judge-nav-link active">Contestant Profile</a>
        <a href="logout.php" class="judge-nav-link logout-link">Logout</a>
      </nav>
    </aside>

    <main class="judge-content">
      <section class="judge-topbar">
        <div class="judge-topbar-copy">
          <h1><?php echo htmlspecialchars($contestant['full_name']); ?></h1>
          <p class="judge-topbar-subtitle">Contestant #<?php echo (int) $contestant['contestant_number']; ?> profile for judge review.</p>
        </div>
        <div class="judge-topbar-actions">
          <button type="button" class="judge-menu-btn" data-judge-sidebar-toggle aria-label="Toggle sidebar">☰</button>
          <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn judge-btn-soft"><?php echo htmlspecialchars($backLabel); ?></a>
        </div>
      </section>

      <section class="judge-grid">
        <div class="judge-section-span-12">
          <div class="judge-card">
            <div class="judge-card-body">
              <div class="judge-profile-grid">
                <div class="judge-profile-card judge-profile-photo-wrap">
                  <?php if ($photoUrl): ?>
                    <img src="<?php echo htmlspecialchars($photoUrl); ?>" alt="<?php echo htmlspecialchars($contestant['full_name']); ?>" class="judge-profile-photo">
                  <?php else: ?>
                    <div class="judge-profile-photo-placeholder">No contestant photo uploaded yet.</div>
                  <?php endif; ?>
                </div>

                <div>
                  <div class="judge-details-grid mb-4">
                    <div class="judge-detail-card">
                      <span class="judge-detail-label">Full Name</span>
                      <div class="judge-detail-value"><?php echo htmlspecialchars($contestant['full_name']); ?></div>
                    </div>
                    <div class="judge-detail-card">
                      <span class="judge-detail-label">Nickname</span>
                      <div class="judge-detail-value"><?php echo htmlspecialchars($contestant['nickname'] ?: 'Not available'); ?></div>
                    </div>
                    <div class="judge-detail-card">
                      <span class="judge-detail-label">Age</span>
                      <div class="judge-detail-value"><?php echo $contestant['age'] !== null ? (int) $contestant['age'] : 'Not available'; ?></div>
                    </div>
                    <div class="judge-detail-card">
                      <span class="judge-detail-label">Representing</span>
                      <div class="judge-detail-value"><?php echo htmlspecialchars($contestant['representing'] ?: 'Not available'); ?></div>
                    </div>
                    <div class="judge-detail-card">
                      <span class="judge-detail-label">Hometown</span>
                      <div class="judge-detail-value"><?php echo htmlspecialchars($contestant['hometown'] ?: 'Not available'); ?></div>
                    </div>
                    <div class="judge-detail-card">
                      <span class="judge-detail-label">Talent</span>
                      <div class="judge-detail-value"><?php echo htmlspecialchars($contestant['talent'] ?: 'Not available'); ?></div>
                    </div>
                    <div class="judge-detail-card judge-section-span-12">
                      <span class="judge-detail-label">Advocacy</span>
                      <div class="judge-detail-value"><?php echo htmlspecialchars($contestant['advocacy'] ?: 'Not available'); ?></div>
                    </div>
                    <div class="judge-detail-card judge-section-span-12">
                      <span class="judge-detail-label">Biography / Bio Data</span>
                      <div class="judge-detail-value"><?php echo nl2br(htmlspecialchars($contestant['biography'] ?: 'No biography was provided.')); ?></div>
                    </div>
                  </div>

                  <?php if (!$judgingStarted): ?>
                    <div class="judge-note">Judging has not started for an active round yet. Please wait for the organizer.</div>
                  <?php elseif ($activeRound): ?>
                    <div class="judge-note">Active round: Round <?php echo (int) $activeRound['round_order']; ?> - <?php echo htmlspecialchars($activeRound['name']); ?></div>
                  <?php endif; ?>

                  <div class="judge-nav-actions mt-4">
                    <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn judge-btn-outline">Return</a>
                    <button class="btn judge-btn" <?php echo $judgingStarted ? '' : 'disabled'; ?> onclick="window.location.href='<?php echo htmlspecialchars($judgeActionUrl); ?>'">
                      <?php echo htmlspecialchars($judgeActionLabel); ?>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/judge-dashboard.js"></script>
  <script>
    (() => {
      const pageantId = <?php echo (int) $pageantId; ?>;
      let liveSignature = '<?php echo htmlspecialchars(($pageantStatus ?? 'setup') . '|' . (string) ($activeRoundId ?? 0)); ?>';
      const poll = async () => {
        try {
          const response = await fetch(`get-live-state.php?pageant_id=${pageantId}`, { cache: 'no-store' });
          const data = await response.json();
          if (!data.success) {
            return;
          }

          const nextSignature = `${data.status || ''}|${data.current_round_id || 0}`;
          if (nextSignature !== liveSignature) {
            window.location.reload();
          }
        } catch (error) {
          console.error(error);
        }
      };

      window.setInterval(poll, 3000);
    })();
  </script>
</body>
</html>
