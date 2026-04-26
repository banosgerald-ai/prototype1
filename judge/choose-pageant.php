<?php
require_once __DIR__ . '/../config/session.php';
require_once 'auth.php';

requireJudgeAuth();
$judge = getJudgeBaseContext($conn);
$pageants = getAssignedPageants($conn, (int) $judge['judge_id']);
$flash = $_SESSION['judge_flash'] ?? null;
unset($_SESSION['judge_flash']);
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
        <div class="judge-brand-sub">Pageant Scoring System</div>
      </div>

      <nav class="judge-nav">
        <a href="choose-pageant.php" class="judge-nav-link active">Current Pageant</a>
        <a href="logout.php" class="judge-nav-link logout-link">Logout</a>
      </nav>
    </aside>

    <main class="judge-content">
      <section class="judge-topbar">
        <div class="judge-topbar-copy">
          <h1>Judge Dashboard</h1>
          <p class="judge-topbar-subtitle">Open your current assigned pageant for judging.</p>
        </div>
        <div class="judge-topbar-actions">
         <button type="button" class="judge-menu-btn" data-judge-sidebar-toggle aria-label="Toggle sidebar">☰</button>
          <a href="logout.php" class="btn judge-btn-outline">Logout</a>
        </div>
      </section>

      <section class="judge-grid">
        <div class="judge-section-span-12">
          <div class="judge-card">
            <div class="judge-card-body">
              <div class="judge-stat-grid">
                <div class="judge-stat">
                  <span class="judge-stat-label">Judge</span>
                  <div class="judge-stat-value"><?php echo htmlspecialchars($judge['judge_name']); ?></div>
                </div>
                <div class="judge-stat">
                  <span class="judge-stat-label">Current Pageant</span>
                  <div class="judge-stat-value"><?php echo count($pageants); ?></div>
                </div>
                <div class="judge-stat">
                  <span class="judge-stat-label">Dashboard</span>
                  <div class="judge-stat-value">Ready</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <?php if ($flash): ?>
          <div class="judge-section-span-12">
            <div class="alert judge-alert mb-0"><?php echo htmlspecialchars($flash['message']); ?></div>
          </div>
        <?php endif; ?>

        <div class="judge-section-span-12">
          <div class="judge-card">
            <div class="judge-card-body">
              <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
                <div>
                  <h2 class="judge-card-title">Current Pageant</h2>
                  <p class="judge-card-text mb-0">This is the latest pageant assigned to your judge account.</p>
                </div>
              </div>

              <?php if (empty($pageants)): ?>
                <div class="judge-empty">No pageant is assigned to your judge account yet.</div>
              <?php else: ?>
                <div class="judge-list">
                  <?php foreach ($pageants as $pageant): ?>
                    <article class="judge-item">
                      <div class="flex-grow-1">
                        <h3 class="judge-item-title"><?php echo htmlspecialchars($pageant['title']); ?></h3>
                        <p class="judge-item-meta mb-2"><strong>Location:</strong> <?php echo htmlspecialchars($pageant['location'] ?: 'Not available'); ?></p>
                        <p class="judge-item-meta mb-2"><strong>Date:</strong> <?php echo htmlspecialchars($pageant['event_date'] ?: 'Not set'); ?></p>
                        <p class="judge-item-meta mb-0"><strong>Time:</strong> <?php echo htmlspecialchars($pageant['event_time'] ?: 'Not set'); ?></p>
                      </div>
                      <div class="d-flex flex-column align-items-stretch align-items-lg-end gap-3">
                        <span class="judge-status-pill status-<?php echo htmlspecialchars($pageant['status']); ?>"><?php echo htmlspecialchars($pageant['status']); ?></span>
                        <a href="rounds.php?pageant_id=<?php echo (int) $pageant['pageant_id']; ?>" class="btn judge-btn">Open Dashboard</a>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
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
