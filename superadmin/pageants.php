<?php
require_once 'auth.php';
require_once 'ui.php';

requireSuperAdmin();

/**
 * Super Admin pageant view helpers.
 * Suggested location long-term: superadmin/services/pageant_admin_service.php
 */
function getSuperAdminPageantActionLabel(string $status): array
{
    if ($status === 'judging') {
        return [
            'action' => 'stop',
            'label' => 'Stop Pageant',
            'class' => 'btn-outline-danger',
            'disabled' => false,
        ];
    }

    if ($status === 'completed') {
        return [
            'action' => 'start',
            'label' => 'Pageant Finished',
            'class' => 'btn-outline-secondary',
            'disabled' => true,
        ];
    }

    return [
        'action' => 'start',
        'label' => 'Start Pageant',
        'class' => 'btn-outline-success',
        'disabled' => false,
    ];
}

function getSuperAdminPageantStatusLabel(string $status): string
{
    return match ($status) {
        'judging' => 'ongoing',
        'stopped' => 'stopped',
        'completed' => 'finished',
        default => 'setup',
    };
}

function handlePageantLifecycleAction(mysqli $conn): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return null;
    }

    $pageantId = intval($_POST['pageant_id'] ?? 0);
    $action = trim(strtolower($_POST['action'] ?? ''));

    if ($pageantId <= 0 || !in_array($action, ['start', 'stop', 'finish'], true)) {
        return null;
    }

    $targetStatus = match ($action) {
        'start' => 'judging',
        'stop' => 'stopped',
        'finish' => 'completed',
    };

    $ok = setPageantLifecycleStatus($conn, $pageantId, $targetStatus);

    return [
        'type' => $ok ? 'success' : 'danger',
        'message' => $ok
            ? match ($action) {
                'start' => 'Pageant started successfully.',
                'stop' => 'Pageant stopped successfully.',
                'finish' => 'Pageant force-finished successfully.',
            }
            : 'Failed to update pageant status.',
    ];
}

function fetchSuperAdminPageants(mysqli $conn): array
{
    $pageants = [];

    $stmt = $conn->prepare('
        SELECT p.id, p.title, p.location, p.event_date, p.event_time, u.username AS organizer_name,
               COUNT(DISTINCT c.id) AS contestant_count,
               COUNT(DISTINCT ja.judge_id) AS judge_count,
               COUNT(DISTINCT r.id) AS round_count
        FROM pageants p
        INNER JOIN users u ON u.id = p.organizer_id
        LEFT JOIN contestants c ON c.pageant_id = p.id
        LEFT JOIN judge_assignments ja ON ja.pageant_id = p.id
        LEFT JOIN rounds r ON r.pageant_id = p.id
        GROUP BY p.id, p.title, p.location, p.event_date, p.event_time, u.username
        ORDER BY p.event_date DESC, p.event_time DESC, p.title ASC
    ');

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $row['status'] = getPageantLifecycleStatus($conn, (int) $row['id']);
        $pageants[] = $row;
    }

    $stmt->close();
    return $pageants;
}

$flash = handlePageantLifecycleAction($conn);
$pageants = fetchSuperAdminPageants($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Pageants</title>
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
    .panel { border: 0; border-radius: 20px; box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08); }
    @media (max-width: 991px) { .sa-app { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="sa-app">
    <?php renderSuperAdminSidebar('pageants'); ?>
    <main class="sa-main">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h1 class="h2 mb-1">Manage Pageants</h1>
          <p class="text-muted mb-0">View all pageants and control pageant status.</p>
        </div>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
      <?php endif; ?>

      <div class="card panel">
        <div class="card-body p-4">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th>Pageant</th>
                  <th>Organizer</th>
                  <th>Status</th>
                  <th>Contestants</th>
                  <th>Judges</th>
                  <th>Rounds</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($pageants as $pageant): ?>
                  <?php $actionConfig = getSuperAdminPageantActionLabel($pageant['status']); ?>
                  <tr>
                    <td>
                      <div class="fw-semibold"><?php echo htmlspecialchars($pageant['title']); ?></div>
                      <div class="text-muted small"><?php echo htmlspecialchars($pageant['location']); ?> | <?php echo htmlspecialchars($pageant['event_date']); ?></div>
                    </td>
                    <td><?php echo htmlspecialchars($pageant['organizer_name']); ?></td>
                    <td><span class="badge bg-dark text-uppercase"><?php echo htmlspecialchars(getSuperAdminPageantStatusLabel($pageant['status'])); ?></span></td>
                    <td><?php echo (int) $pageant['contestant_count']; ?></td>
                    <td><?php echo (int) $pageant['judge_count']; ?></td>
                    <td><?php echo (int) $pageant['round_count']; ?></td>
                    <td>
                      <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-primary" href="view-pageant.php?pageant_id=<?php echo (int) $pageant['id']; ?>">View</a>
                        <form method="post" class="d-inline">
                          <input type="hidden" name="pageant_id" value="<?php echo (int) $pageant['id']; ?>">
                          <input type="hidden" name="action" value="<?php echo htmlspecialchars($actionConfig['action']); ?>">
                          <button type="submit" class="btn btn-sm <?php echo htmlspecialchars($actionConfig['class']); ?>" <?php echo $actionConfig['disabled'] ? 'disabled' : ''; ?>>
                            <?php echo htmlspecialchars($actionConfig['label']); ?>
                          </button>
                        </form>
                        <?php if ($pageant['status'] !== 'completed'): ?>
                          <form method="post" class="d-inline" onsubmit="return confirm('Force finish this pageant? This will mark it as finished even if judging is incomplete.');">
                            <input type="hidden" name="pageant_id" value="<?php echo (int) $pageant['id']; ?>">
                            <input type="hidden" name="action" value="finish">
                            <button type="submit" class="btn btn-sm btn-danger">Force Finish</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>
</body>
</html>