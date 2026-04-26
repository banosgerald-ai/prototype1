<?php
require_once 'auth.php';
require_once 'ui.php';

requireSuperAdmin();
ensureOrganizerStatusColumn($conn);

/**
 * Super Admin dashboard data helpers.
 * Suggested location long-term: superadmin/services/dashboard_service.php
 */
function fetchScalarCount(mysqli $conn, string $sql): int
{
    $result = $conn->query($sql);
    if (!$result instanceof mysqli_result) {
        return 0;
    }

    $count = (int) ($result->fetch_assoc()['total'] ?? 0);
    $result->free();
    return $count;
}

function fetchRecentPageants(mysqli $conn): array
{
    $recentPageants = [];

    $stmt = $conn->prepare('SELECT id, title, location, event_date FROM pageants ORDER BY created_at DESC LIMIT 5');
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $recentPageants[] = $row;
    }

    $stmt->close();
    return $recentPageants;
}

$organizerCount = fetchScalarCount($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'organizer'");
$activeOrganizerCount = fetchScalarCount($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'organizer' AND is_active = 1");
$pageantCount = fetchScalarCount($conn, 'SELECT COUNT(*) AS total FROM pageants');
$ongoingCount = fetchScalarCount($conn, "SELECT COUNT(*) AS total FROM pageant_status WHERE status = 'judging'");
$recentPageants = fetchRecentPageants($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Super Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f5f7fb; }
    .sa-app { display: grid; grid-template-columns: 280px 1fr; min-height: 100vh; }
    .sa-sidebar { background: #0f172a; color: #fff; padding: 28px 22px; }
    .sa-logo { color: #fbbf24; font-size: 2rem; margin: 0; }
    .sa-subtitle { color: #94a3b8; }
    .sa-link { color: #e2e8f0; text-decoration: none; padding: 12px 14px; border-radius: 14px; display: block; }
    .sa-link.active, .sa-link:hover { background: rgba(251, 191, 36, 0.14); color: #fbbf24; }
    .sa-link.logout { color: #fca5a5; }
    .sa-main { padding: 32px; }
    .hero { background: linear-gradient(135deg, #111827, #1f2937 60%, #b45309); color: #fff; border-radius: 24px; padding: 28px; box-shadow: 0 18px 40px rgba(15, 23, 42, 0.16); }
    .stat-card, .panel { border: 0; border-radius: 20px; box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08); }
    @media (max-width: 991px) { .sa-app { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="sa-app">
    <?php renderSuperAdminSidebar('dashboard'); ?>
    <main class="sa-main">
      <section class="hero mb-4">
        <h1 class="display-6 fw-bold mb-2">Super Admin Control Panel</h1>
        <p class="mb-0 text-white-50">Manage organizers, supervise pageants, and control judging across the whole system.</p>
      </section>

      <section class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3"><div class="card stat-card"><div class="card-body p-4"><div class="text-muted">Organizers</div><div class="display-6 fw-bold"><?php echo $organizerCount; ?></div></div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card stat-card"><div class="card-body p-4"><div class="text-muted">Active Organizers</div><div class="display-6 fw-bold"><?php echo $activeOrganizerCount; ?></div></div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card stat-card"><div class="card-body p-4"><div class="text-muted">Pageants</div><div class="display-6 fw-bold"><?php echo $pageantCount; ?></div></div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card stat-card"><div class="card-body p-4"><div class="text-muted">Judging Live</div><div class="display-6 fw-bold"><?php echo $ongoingCount; ?></div></div></div></div>
      </section>

      <section class="card panel">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h4 mb-0">Recent Pageants</h2>
            <a href="pageants.php" class="btn btn-outline-primary">Manage Pageants</a>
          </div>
          <?php if (empty($recentPageants)): ?>
            <div class="text-muted">No pageants found.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead><tr><th>Title</th><th>Location</th><th>Date</th><th></th></tr></thead>
                <tbody>
                  <?php foreach ($recentPageants as $pageant): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($pageant['title']); ?></td>
                      <td><?php echo htmlspecialchars($pageant['location']); ?></td>
                      <td><?php echo htmlspecialchars($pageant['event_date']); ?></td>
                      <td><a class="btn btn-sm btn-primary" href="view-pageant.php?pageant_id=<?php echo (int) $pageant['id']; ?>">View Pageant</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </section>
    </main>
  </div>
</body>
</html>