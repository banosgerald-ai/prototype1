<?php
require_once __DIR__ . '/../config/session.php';

if (isset($_GET['reset'])) {
    unset($_SESSION['organizer_password_reset_pending'], $_SESSION['forgot_password_step']);
    header('Location: forgot-password.php');
    exit;
}

$flash = $_SESSION['forgot_password_flash'] ?? null;
$old = $_SESSION['forgot_password_old'] ?? ['email' => '', 'reason' => ''];
$step = $_SESSION['forgot_password_step'] ?? 'request';
$pending = $_SESSION['organizer_password_reset_pending'] ?? null;
unset($_SESSION['forgot_password_flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password</title>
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
                <h1 class="auth-title">Forgot Password</h1>
                <p class="auth-subtitle">Organizer accounts verify by OTP first, then the Super Admin reviews the reset request.</p>
              </div>

              <?php if ($flash): ?>
                <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>" role="alert">
                  <?php echo htmlspecialchars($flash['message']); ?>
                </div>
              <?php endif; ?>

              <?php if ($step === 'verify' && is_array($pending)): ?>
                <form action="../backend/request_organizer_password_reset.php" method="post" class="row g-3">
                  <input type="hidden" name="action" value="verify_otp">
                  <input type="hidden" name="email" value="<?php echo htmlspecialchars($pending['organizer_email'] ?? ''); ?>">
                  <input type="hidden" name="reason" value="<?php echo htmlspecialchars($pending['reason'] ?? ''); ?>">

                  <div class="col-12">
                    <label class="form-label auth-label">Organizer Email</label>
                    <input type="email" class="form-control auth-control" value="<?php echo htmlspecialchars($pending['organizer_email'] ?? ''); ?>" disabled>
                  </div>

                  <div class="col-12">
                    <label for="otp" class="form-label auth-label">OTP Code</label>
                    <input type="text" id="otp" name="otp" class="form-control auth-control text-center fs-5 fw-semibold" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" required>
                  </div>

                  <div class="col-12">
                    <button type="submit" class="btn auth-btn w-100">Submit Reset Request</button>
                  </div>
                </form>

                <p class="auth-footer-copy text-center mt-4 mb-0">
                  <a href="forgot-password.php?reset=1">Use another email</a>
                </p>
              <?php else: ?>
                <form action="../backend/request_organizer_password_reset.php" method="post" class="row g-3">
                  <input type="hidden" name="action" value="send_otp">

                  <div class="col-12">
                    <label for="email" class="form-label auth-label">Organizer Email</label>
                    <input type="email" id="email" name="email" class="form-control auth-control" value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" required>
                  </div>

                  <div class="col-12">
                    <label for="reason" class="form-label auth-label">Reason</label>
                    <textarea id="reason" name="reason" class="form-control auth-control" rows="4" placeholder="Example: I forgot my password and cannot sign in."><?php echo htmlspecialchars($old['reason'] ?? ''); ?></textarea>
                  </div>

                  <div class="col-12">
                    <button type="submit" class="btn auth-btn w-100">Send OTP</button>
                  </div>
                </form>

                <p class="auth-footer-copy text-center mt-4 mb-0">
                  Remember your password?
                  <a href="login.php">Back to login</a>
                </p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-5 d-none d-lg-block">
        <div class="card auth-helper-card border-0">
          <div class="card-body">
            <span class="auth-badge mb-3">Organizer Recovery</span>
            <h2 class="h2 fw-bold mb-3">Protected by email verification</h2>
            <p class="auth-subtitle mb-4">A reset request only reaches the Super Admin after the organizer confirms the OTP sent to their registered email.</p>
            <ul class="auth-feature-list">
              <li>Verified organizer email required</li>
              <li>Super Admin approval before password changes</li>
              <li>Temporary password sent after approval</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
</body>
</html>
