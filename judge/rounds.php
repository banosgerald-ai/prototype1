<?php
require_once __DIR__ . '/../config/session.php';
require_once 'auth.php';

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
$pageantStatus = getPageantWorkflowStatus($conn, $pageantId);
$workflowState = getPageantWorkflowState($conn, $pageantId);
$activeRoundId = (int) ($workflowState['current_round_id'] ?? 0);
$rounds = array_values(getJudgeRoundProgress($conn, $judgeId, $pageantId));
$flash = $_SESSION['judge_flash'] ?? null;
unset($_SESSION['judge_flash']);

foreach ($rounds as &$round) {
    $round['is_locked'] = !$round['is_active_round'];
    $round['can_enter'] = $pageantStatus === 'judging'
        && $round['is_active_round']
        && $round['criteria_count'] > 0
        && !$round['all_judges_completed'];
}
unset($round);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Judge Dashboard</title>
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
        <a href="rounds.php?pageant_id=<?php echo $pageantId; ?>" class="judge-nav-link active">Rounds</a>
        <a href="logout.php" class="judge-nav-link logout-link">Logout</a>
      </nav>
    </aside>

    <main class="judge-content">
      <section class="judge-topbar">
        <div class="judge-topbar-copy">
          <h1><?php echo htmlspecialchars($context['pageant_title']); ?></h1>
          <p class="judge-topbar-subtitle">Track the active round, scoring progress, and round availability for this pageant.</p>
        </div>
        <div class="judge-topbar-actions">
          <button type="button" class="judge-menu-btn" data-judge-sidebar-toggle aria-label="Toggle sidebar">☰</button>
          <a href="choose-pageant.php" class="btn judge-btn-soft">Back to Current Pageant</a>
        </div>
      </section>

      <section class="judge-grid">
        <div class="judge-section-span-8">
          <div class="judge-card">
            <div class="judge-card-body">
              <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
                <div>
                  <h2 class="judge-card-title">Round Dashboard</h2>
                  <p class="judge-card-text mb-0">Only the round started by the organizer can be opened for scoring.</p>
                </div>
                <span class="judge-status-pill status-<?php echo $pageantStatus === 'judging' ? 'open' : 'waiting'; ?>"><?php echo htmlspecialchars($pageantStatus); ?></span>
              </div>

              <?php if ($flash): ?>
                <div class="alert judge-alert mb-4"><?php echo htmlspecialchars($flash['message']); ?></div>
              <?php endif; ?>

              <?php if ($pageantStatus !== 'judging'): ?>
                <div class="judge-note mb-4">Judging is paused. Please wait for the organizer to start or resume the active round.</div>
              <?php endif; ?>

              <?php if (empty($rounds)): ?>
                <div class="judge-empty">No judging rounds have been configured for this pageant yet.</div>
              <?php else: ?>
                <div class="judge-list">
                  <?php foreach ($rounds as $round): ?>
                    <?php
                      if ($round['all_judges_completed']) {
                          $statusLabel = 'completed';
                          $statusText = 'Completed';
                      } elseif ($round['is_active_round'] && $pageantStatus === 'judging') {
                          $statusLabel = 'open';
                          $statusText = 'Open';
                      } elseif ($round['is_active_round']) {
                          $statusLabel = 'waiting';
                          $statusText = 'Waiting';
                      } else {
                          $statusLabel = 'locked';
                          $statusText = 'Locked';
                      }
                      $width = $round['total_contestants'] > 0 ? min(100, ($round['scored_contestants'] / $round['total_contestants']) * 100) : 0;
                    ?>
                    <article class="judge-item">
                      <div class="flex-grow-1 w-100">
                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-3">
                          <div>
                            <p class="judge-item-meta mb-1">Round <?php echo (int) $round['round_order']; ?></p>
                            <h3 class="judge-item-title"><?php echo htmlspecialchars($round['name']); ?></h3>
                          </div>
                          <span class="judge-status-pill status-<?php echo $statusLabel; ?>"><?php echo $statusText; ?></span>
                        </div>

                        <div class="row g-3 mb-3">
                          <div class="col-md-4">
                            <p class="judge-item-meta mb-1">Criteria</p>
                            <strong><?php echo (int) $round['criteria_count']; ?></strong>
                          </div>
                          <div class="col-md-4">
                            <p class="judge-item-meta mb-1">Your Progress</p>
                            <strong><?php echo (int) $round['scored_contestants']; ?> / <?php echo (int) $round['total_contestants']; ?></strong>
                          </div>
                          <div class="col-md-4">
                            <p class="judge-item-meta mb-1">Judges Finished</p>
                            <strong><?php echo (int) $round['completed_judges']; ?> / <?php echo (int) $round['judge_count']; ?></strong>
                          </div>
                        </div>

                        <div class="judge-progress mb-3">
                          <div class="judge-progress-bar" style="width: <?php echo $width; ?>%;"></div>
                        </div>

                        <?php if ($round['criteria_count'] <= 0): ?>
                          <div class="judge-note">This round has no criteria yet.</div>
                        <?php elseif ($round['all_judges_completed']): ?>
                          <div class="judge-note">All judges completed this round.</div>
                        <?php elseif ($round['is_active_round'] && $pageantStatus !== 'judging'): ?>
                          <div class="judge-note">This round is waiting for the organizer to resume judging.</div>
                        <?php elseif (!$round['is_active_round']): ?>
                          <div class="judge-note">This round is locked until the organizer starts it.</div>
                        <?php endif; ?>
                      </div>

                      <div class="d-flex flex-column gap-3 align-items-stretch align-items-lg-end">
                        <a href="score-round.php?pageant_id=<?php echo $pageantId; ?>&round_id=<?php echo (int) $round['id']; ?>" class="btn judge-btn <?php echo $round['can_enter'] ? '' : 'disabled'; ?>" <?php echo $round['can_enter'] ? '' : 'aria-disabled="true" tabindex="-1"'; ?>>Enter Round</a>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="judge-section-span-4">
          <div class="judge-card">
            <div class="judge-card-body">
              <h2 class="judge-card-title">Pageant Summary</h2>
              <p class="judge-card-text mb-4">Quick details about the selected pageant and your current judging context.</p>

              <div class="judge-stat-grid">
                <div class="judge-stat">
                  <span class="judge-stat-label">Judge</span>
                  <div class="judge-stat-value"><?php echo htmlspecialchars($context['judge_name']); ?></div>
                </div>
                <div class="judge-stat">
                  <span class="judge-stat-label">Active Round</span>
                  <div class="judge-stat-value"><?php echo $activeRoundId > 0 ? $activeRoundId : '-'; ?></div>
                </div>
                <div class="judge-stat">
                  <span class="judge-stat-label">Total Rounds</span>
                  <div class="judge-stat-value"><?php echo count($rounds); ?></div>
                </div>
              </div>

              <div class="judge-note mt-4">
                Location: <?php echo htmlspecialchars($context['location'] ?: 'Not available'); ?><br>
                Status: <?php echo htmlspecialchars($pageantStatus); ?>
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
  <nav class="judge-bottom-nav" aria-label="Quick navigation">
    <a href="choose-pageant.php" class="judge-bottom-nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      Home
    </a>
    <a href="rounds.php?pageant_id=<?php echo $pageantId; ?>" class="judge-bottom-nav-item active">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      Rounds
    <a href="logout.php" class="judge-bottom-nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
    <polyline points="16 17 21 12 16 7"/>
    <line x1="21" y1="12" x2="9" y2="12"/>
  </svg>
  Logout
  </nav>
</body>
</html>
