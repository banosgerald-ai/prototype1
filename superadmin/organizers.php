<?php
require_once 'auth.php';
require_once 'ui.php';
require_once __DIR__ . '/../backend/organizer_password_resets.php';
require_once __DIR__ . '/../backend/user_security.php';
require_once __DIR__ . '/../config/mail.php';

requireSuperAdmin();
ensureOrganizerStatusColumn($conn);
ensureOrganizerPasswordResetRequestsTable($conn);
ensureTemporaryPasswordColumn($conn);

/**
 * Super Admin organizer view helpers.
 * Suggested location long-term: superadmin/services/organizer_admin_service.php
 */
function handleOrganizerActivationAction(mysqli $conn): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return null;
    }

    $organizerId = intval($_POST['organizer_id'] ?? 0);
    $action = trim(strtolower($_POST['action'] ?? ''));

    if (isset($_POST['complete_password_reset'])) {
        return handleOrganizerPasswordResetCompletion($conn);
    }

    if (isset($_POST['reject_password_reset'])) {
        return handleOrganizerPasswordResetRejection($conn);
    }

    if ($organizerId <= 0 || !in_array($action, ['activate', 'deactivate'], true)) {
        return null;
    }

    $nextValue = $action === 'activate' ? 1 : 0;
    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role = 'organizer'");
    $stmt->bind_param('ii', $nextValue, $organizerId);
    $ok = $stmt->execute();
    $stmt->close();

    return [
        'type' => $ok ? 'success' : 'danger',
        'message' => $ok ? 'Organizer status updated.' : 'Failed to update organizer status.',
    ];
}

function handleOrganizerPasswordResetCompletion(mysqli $conn): array
{
    $requestId = intval($_POST['request_id'] ?? 0);
    $newPassword = trim($_POST['new_password'] ?? '');
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    if ($requestId <= 0) {
        return ['type' => 'danger', 'message' => 'Invalid password reset request.'];
    }

    if ($newPassword === '') {
        $newPassword = generateTemporaryPassword();
    }

    if (strlen($newPassword) < 8) {
        return ['type' => 'danger', 'message' => 'Temporary password must be at least 8 characters.'];
    }

    $requestStmt = $conn->prepare("
        SELECT r.id, r.organizer_id, r.organizer_name, r.organizer_email, u.username, u.email
        FROM organizer_password_reset_requests r
        INNER JOIN users u ON u.id = r.organizer_id
        WHERE r.id = ? AND r.status = 'pending' AND u.role = 'organizer'
        LIMIT 1
    ");
    $requestStmt->bind_param('i', $requestId);
    $requestStmt->execute();
    $request = $requestStmt->get_result()->fetch_assoc();
    $requestStmt->close();

    if (!$request) {
        return ['type' => 'warning', 'message' => 'That password reset request is no longer pending.'];
    }

    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $organizerId = (int) $request['organizer_id'];
    $updateUser = $conn->prepare("UPDATE users SET password = ?, temporary_password_required = 1 WHERE id = ? AND role = 'organizer'");
    $updateUser->bind_param('si', $hashedPassword, $organizerId);
    $passwordUpdated = $updateUser->execute();
    $updateUser->close();

    if (!$passwordUpdated) {
        return ['type' => 'danger', 'message' => 'Failed to update organizer password.'];
    }

    $emailSent = sendOrganizerPasswordResetTemporaryPassword($request['email'], $request['username'], $newPassword);
    $notesForSave = $adminNotes;
    if (!$emailSent) {
        $notesForSave = trim(($notesForSave !== '' ? $notesForSave . ' | ' : '') . 'Temporary password email failed to send.');
    }

    $updateRequest = $conn->prepare("
        UPDATE organizer_password_reset_requests
        SET status = 'completed', admin_notes = ?, reviewed_at = NOW()
        WHERE id = ?
    ");
    $updateRequest->bind_param('si', $notesForSave, $requestId);
    $updateRequest->execute();
    $updateRequest->close();

    if (!$emailSent) {
        return [
            'type' => 'warning',
            'message' => 'Password was changed, but the email could not be sent. Temporary password: ' . $newPassword,
        ];
    }

    return ['type' => 'success', 'message' => 'Organizer password changed and temporary password sent by email.'];
}

function handleOrganizerPasswordResetRejection(mysqli $conn): array
{
    $requestId = intval($_POST['request_id'] ?? 0);
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    if ($requestId <= 0) {
        return ['type' => 'danger', 'message' => 'Invalid password reset request.'];
    }

    $stmt = $conn->prepare("
        UPDATE organizer_password_reset_requests
        SET status = 'rejected', admin_notes = ?, reviewed_at = NOW()
        WHERE id = ? AND status = 'pending'
    ");
    $stmt->bind_param('si', $adminNotes, $requestId);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected < 1) {
        return ['type' => 'warning', 'message' => 'That password reset request is no longer pending.'];
    }

    return ['type' => 'success', 'message' => 'Organizer password reset request rejected.'];
}

function fetchOrganizersWithPageantCounts(mysqli $conn): array
{
    $organizers = [];

    $stmt = $conn->prepare("
        SELECT u.id, u.username, u.email, u.is_verified, u.is_active, COUNT(p.id) AS pageant_count
        FROM users u
        LEFT JOIN pageants p ON p.organizer_id = u.id
        WHERE u.role = 'organizer'
        GROUP BY u.id, u.username, u.email, u.is_verified, u.is_active
        ORDER BY u.username ASC
    ");

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $organizers[] = $row;
    }

    $stmt->close();
    return $organizers;
}

function fetchOrganizerPasswordResetRequests(mysqli $conn): array
{
    ensureOrganizerPasswordResetRequestsTable($conn);

    $requests = [];
    $result = $conn->query("
        SELECT r.id, r.organizer_id, r.organizer_name, r.organizer_email, r.reason, r.status,
               r.admin_notes, r.requested_at, r.reviewed_at, u.is_verified, u.is_active
        FROM organizer_password_reset_requests r
        LEFT JOIN users u ON u.id = r.organizer_id
        ORDER BY CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END, r.requested_at DESC
    ");

    if ($result instanceof mysqli_result) {
        while ($row = $result->fetch_assoc()) {
            $requests[] = $row;
        }
        $result->free();
    }

    return $requests;
}

$flash = handleOrganizerActivationAction($conn);
$organizers = fetchOrganizersWithPageantCounts($conn);
$passwordResetRequests = fetchOrganizerPasswordResetRequests($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Organizers</title>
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
    <?php renderSuperAdminSidebar('organizers'); ?>
    <main class="sa-main">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h1 class="h2 mb-1">Manage Organizers</h1>
          <p class="text-muted mb-0">Activate organizers and review password reset requests.</p>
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
                  <th>Organizer</th>
                  <th>Email</th>
                  <th>Verified</th>
                  <th>Status</th>
                  <th>Pageants</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($organizers as $organizer): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($organizer['username']); ?></td>
                    <td><?php echo htmlspecialchars($organizer['email']); ?></td>
                    <td><?php echo (int) $organizer['is_verified'] === 1 ? 'Yes' : 'No'; ?></td>
                    <td>
                      <span class="badge <?php echo (int) $organizer['is_active'] === 1 ? 'bg-success' : 'bg-danger'; ?>">
                        <?php echo (int) $organizer['is_active'] === 1 ? 'Active' : 'Inactive'; ?>
                      </span>
                    </td>
                    <td><?php echo (int) $organizer['pageant_count']; ?></td>
                    <td>
                      <form method="post" class="d-inline">
                        <input type="hidden" name="organizer_id" value="<?php echo (int) $organizer['id']; ?>">
                        <?php if ((int) $organizer['is_active'] === 1): ?>
                          <input type="hidden" name="action" value="deactivate">
                          <button type="submit" class="btn btn-sm btn-outline-danger">Deactivate</button>
                        <?php else: ?>
                          <input type="hidden" name="action" value="activate">
                          <button type="submit" class="btn btn-sm btn-outline-success">Activate</button>
                        <?php endif; ?>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card panel mt-4">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
            <div>
              <h2 class="h4 mb-1">Organizer Password Reset Requests</h2>
              <p class="text-muted mb-0">Complete a verified request by setting a temporary password, or reject it with a note.</p>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th>Organizer</th>
                  <th>Status</th>
                  <th>Requested</th>
                  <th>Reason</th>
                  <th>Super Admin Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($passwordResetRequests) === 0): ?>
                  <tr>
                    <td colspan="5" class="text-muted text-center py-4">No organizer password reset requests yet.</td>
                  </tr>
                <?php endif; ?>

                <?php foreach ($passwordResetRequests as $request): ?>
                  <tr>
                    <td>
                      <strong><?php echo htmlspecialchars($request['organizer_name']); ?></strong><br>
                      <span class="text-muted"><?php echo htmlspecialchars($request['organizer_email']); ?></span>
                    </td>
                    <td>
                      <?php
                        $status = (string) $request['status'];
                        $badgeClass = $status === 'completed' ? 'bg-success' : ($status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark');
                      ?>
                      <span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst(htmlspecialchars($status)); ?></span><br>
                      <small class="text-muted">
                        <?php echo (int) ($request['is_verified'] ?? 0) === 1 ? 'Verified' : 'Not verified'; ?>,
                        <?php echo (int) ($request['is_active'] ?? 1) === 1 ? 'active' : 'inactive'; ?>
                      </small>
                    </td>
                    <td>
                      <?php echo date('M d, Y h:i A', strtotime($request['requested_at'])); ?>
                      <?php if (!empty($request['reviewed_at'])): ?>
                        <br><small class="text-muted">Reviewed: <?php echo date('M d, Y h:i A', strtotime($request['reviewed_at'])); ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if (!empty($request['reason'])): ?>
                        <?php echo nl2br(htmlspecialchars($request['reason'])); ?>
                      <?php else: ?>
                        <span class="text-muted">No reason provided.</span>
                      <?php endif; ?>
                      <?php if (!empty($request['admin_notes'])): ?>
                        <br><small class="text-muted">Note: <?php echo htmlspecialchars($request['admin_notes']); ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($request['status'] === 'pending'): ?>
                        <form method="post" class="d-grid gap-2 mb-2">
                          <input type="hidden" name="request_id" value="<?php echo (int) $request['id']; ?>">
                          <input type="password" name="new_password" class="form-control form-control-sm" placeholder="Temporary password (blank = auto-generate)" minlength="8">
                          <input type="text" name="admin_notes" class="form-control form-control-sm" placeholder="Admin note (optional)">
                          <button type="submit" name="complete_password_reset" class="btn btn-sm btn-success">Change Password</button>
                        </form>
                        <form method="post" class="d-grid gap-2">
                          <input type="hidden" name="request_id" value="<?php echo (int) $request['id']; ?>">
                          <input type="text" name="admin_notes" class="form-control form-control-sm" placeholder="Rejection note (optional)">
                          <button type="submit" name="reject_password_reset" class="btn btn-sm btn-outline-danger">Reject</button>
                        </form>
                      <?php else: ?>
                        <span class="text-muted">No action needed.</span>
                      <?php endif; ?>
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
