<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../backend/user_security.php';

ensureTemporaryPasswordColumn($conn);

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'organizer') {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$flash = null;

$stmt = $conn->prepare("SELECT username, temporary_password_required FROM users WHERE id = ? AND role = 'organizer' LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$organizer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$organizer) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

if ((int) ($organizer['temporary_password_required'] ?? 0) !== 1 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: organizer-dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($newPassword === '' || $confirmPassword === '') {
        $flash = ['type' => 'danger', 'message' => 'Please fill in both password fields.'];
    } elseif ($newPassword !== $confirmPassword) {
        $flash = ['type' => 'danger', 'message' => 'Passwords do not match.'];
    } elseif (!passwordMeetsOrganizerPolicy($newPassword)) {
        $flash = ['type' => 'danger', 'message' => 'Password must be at least 8 characters.'];
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $conn->prepare('UPDATE users SET password = ?, temporary_password_required = 0 WHERE id = ? AND role = "organizer"');
        $update->bind_param('si', $hashedPassword, $userId);
        $ok = $update->execute();
        $update->close();

        if ($ok) {
            $_SESSION['temporary_password_required'] = 0;
            header('Location: organizer-dashboard.php');
            exit;
        }

        $flash = ['type' => 'danger', 'message' => 'Failed to update password. Please try again.'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Change Password</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="shortcut icon" href="../favicon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/signup.css?v=20260408e">
  <link rel="stylesheet" href="../css/auth-notify.css?v=20260408e">
</head>
<body class="auth-page">
<main class="auth-shell d-flex align-items-center">
  <div class="container">
    <div class="row justify-content-center align-items-center g-4 g-lg-5">
      <div class="col-12 col-lg-5">
        <div class="auth-panel-wrap">
          <div class="card auth-card border-0">
            <div class="card-body">
              <div class="text-center mb-4">
                <h1 class="auth-title">Reset Temporary Password</h1>
                <p class="auth-subtitle">Your temporary password was accepted. Confirm a new password to continue to your dashboard.</p>
              </div>

              <?php if ($flash): ?>
                <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>" role="alert">
                  <?php echo htmlspecialchars($flash['message']); ?>
                </div>
              <?php endif; ?>

              <form method="post" class="row g-3">
                <div class="col-12">
                  <label for="new_password" class="form-label auth-label">New Password</label>
                  <input type="password" id="new_password" name="new_password" class="form-control auth-control" minlength="8" required>
                </div>

                <div class="col-12">
                  <label for="confirm_password" class="form-label auth-label">Confirm Password</label>
                  <input type="password" id="confirm_password" name="confirm_password" class="form-control auth-control" minlength="8" required>
                </div>

                <div class="col-12">
                  <button type="submit" class="btn auth-btn w-100">Update Password</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-5 d-none d-lg-block">
        <div class="card auth-helper-card border-0">
          <div class="card-body">
            <span class="auth-badge mb-3">Account Security</span>
            <h2 class="h2 fw-bold mb-3">Secure your organizer access</h2>
            <p class="auth-subtitle mb-4">Temporary passwords are only used to recover access. Choose a private password that only you know.</p>
            <ul class="auth-feature-list">
              <li>Use at least 8 characters</li>
              <li>Avoid reusing your temporary password</li>
              <li>Keep your organizer account private</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
</body>
</html>
