<?php
require_once 'auth.php';
require_once 'ui.php';

requireSuperAdmin();

/**
 * Super Admin pageant detail page.
 * Suggested location long-term: superadmin/controllers/pageants/view_pageant_controller.php
 */
function requireValidPageantIdOrRedirect(): int
{
    $pageantId = intval($_GET['pageant_id'] ?? 0);
    if ($pageantId <= 0) {
        header('Location: pageants.php');
        exit;
    }

    return $pageantId;
}

function fetchPageantWithOrganizer(mysqli $conn, int $pageantId): ?array
{
    $stmt = $conn->prepare('SELECT p.*, u.username AS organizer_name FROM pageants p INNER JOIN users u ON u.id = p.organizer_id WHERE p.id = ? LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $pageant = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $pageant ?: null;
}

function fetchContestantsForPageant(mysqli $conn, int $pageantId): array
{
    $contestants = [];

    $stmt = $conn->prepare('SELECT contestant_number, full_name, age, representing FROM contestants WHERE pageant_id = ? ORDER BY contestant_number ASC');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $contestants[] = $row;
    }

    $stmt->close();
    return $contestants;
}

function fetchJudgesForPageant(mysqli $conn, int $pageantId): array
{
    $judges = [];

    $stmt = $conn->prepare('SELECT u.username, u.email FROM judge_assignments ja INNER JOIN users u ON u.id = ja.judge_id WHERE ja.pageant_id = ? ORDER BY u.username ASC');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $judges[] = $row;
    }

    $stmt->close();
    return $judges;
}

function fetchRoundsWithCriteria(mysqli $conn, int $pageantId): array
{
    $roundsById = [];

    $stmt = $conn->prepare('
        SELECT
            r.id,
            r.name,
            r.round_order,
            c.criteria_name,
            c.percentage
        FROM rounds r
        LEFT JOIN criteria c ON c.round_id = r.id
        WHERE r.pageant_id = ?
        ORDER BY r.round_order ASC, r.id ASC, c.id ASC
    ');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $roundId = (int) $row['id'];

        if (!isset($roundsById[$roundId])) {
            $roundsById[$roundId] = [
                'id' => $roundId,
                'name' => $row['name'],
                'round_order' => (int) $row['round_order'],
                'criteria' => [],
            ];
        }

        if ($row['criteria_name'] !== null) {
            $roundsById[$roundId]['criteria'][] = [
                'criteria_name' => $row['criteria_name'],
                'percentage' => $row['percentage'],
            ];
        }
    }

    $stmt->close();
    return array_values($roundsById);
}

$pageantId = requireValidPageantIdOrRedirect();
$pageant = fetchPageantWithOrganizer($conn, $pageantId);

if (!$pageant) {
    header('Location: pageants.php');
    exit;
}

$status = getPageantLifecycleStatus($conn, $pageantId);
$contestants = fetchContestantsForPageant($conn, $pageantId);
$judges = fetchJudgesForPageant($conn, $pageantId);
$rounds = fetchRoundsWithCriteria($conn, $pageantId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>View Pageant</title>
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
    .hero { background: linear-gradient(135deg, #111827, #1f2937 55%, #1d4ed8); color: #fff; border-radius: 24px; padding: 28px; box-shadow: 0 18px 40px rgba(15, 23, 42, 0.16); }
    @media (max-width: 991px) { .sa-app { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="sa-app">
    <?php renderSuperAdminSidebar('view-pageant', $pageantId); ?>
    <main class="sa-main">
      <section class="hero mb-4">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
          <div>
            <h1 class="display-6 fw-bold mb-2"><?php echo htmlspecialchars($pageant['title']); ?></h1>
            <div class="text-white-50">Organizer: <?php echo htmlspecialchars($pageant['organizer_name']); ?></div>
            <div class="text-white-50">Location: <?php echo htmlspecialchars($pageant['location']); ?></div>
            <div class="text-white-50">Date: <?php echo htmlspecialchars($pageant['event_date']); ?> | Time: <?php echo htmlspecialchars($pageant['event_time']); ?></div>
          </div>
          <span class="badge bg-light text-dark text-uppercase"><?php echo htmlspecialchars($status); ?></span>
        </div>
      </section>

      <section class="row g-4">
        <div class="col-12">
          <div class="card panel"><div class="card-body p-4"><h2 class="h4 mb-3">Pageant Information</h2><p class="mb-0 text-muted"><?php echo nl2br(htmlspecialchars($pageant['description'] ?? 'No description provided.')); ?></p></div></div>
        </div>
        <div class="col-xl-6">
          <div class="card panel h-100"><div class="card-body p-4"><h2 class="h4 mb-3">Contestants</h2><?php if (empty($contestants)): ?><div class="text-muted">No contestants yet.</div><?php else: ?><ul class="list-group list-group-flush"><?php foreach ($contestants as $contestant): ?><li class="list-group-item px-0"><strong>#<?php echo (int) $contestant['contestant_number']; ?></strong> <?php echo htmlspecialchars($contestant['full_name']); ?><div class="text-muted small">Age: <?php echo $contestant['age'] !== null ? (int) $contestant['age'] : 'N/A'; ?> | Representing: <?php echo htmlspecialchars($contestant['representing'] ?: 'N/A'); ?></div></li><?php endforeach; ?></ul><?php endif; ?></div></div>
        </div>
        <div class="col-xl-6">
          <div class="card panel h-100"><div class="card-body p-4"><h2 class="h4 mb-3">Judges</h2><?php if (empty($judges)): ?><div class="text-muted">No judges assigned yet.</div><?php else: ?><ul class="list-group list-group-flush"><?php foreach ($judges as $judge): ?><li class="list-group-item px-0"><strong><?php echo htmlspecialchars($judge['username']); ?></strong><div class="text-muted small"><?php echo htmlspecialchars($judge['email']); ?></div></li><?php endforeach; ?></ul><?php endif; ?></div></div>
        </div>
        <div class="col-12">
          <div class="card panel"><div class="card-body p-4"><h2 class="h4 mb-3">Rounds</h2><?php if (empty($rounds)): ?><div class="text-muted">No rounds configured yet.</div><?php else: ?><div class="accordion" id="roundsAccordion"><?php foreach ($rounds as $index => $round): ?><div class="accordion-item"><h2 class="accordion-header" id="heading<?php echo $index; ?>"><button class="accordion-button <?php echo $index === 0 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>">Round <?php echo (int) $round['round_order']; ?> - <?php echo htmlspecialchars($round['name']); ?></button></h2><div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" data-bs-parent="#roundsAccordion"><div class="accordion-body"><?php if (empty($round['criteria'])): ?><div class="text-muted">No criteria for this round yet.</div><?php else: ?><ul class="mb-0"><?php foreach ($round['criteria'] as $criterion): ?><li><?php echo htmlspecialchars($criterion['criteria_name']); ?> - <?php echo htmlspecialchars($criterion['percentage']); ?>%</li><?php endforeach; ?></ul><?php endif; ?></div></div></div><?php endforeach; ?></div><?php endif; ?></div></div>
        </div>
      </section>
    </main>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>