<?php
require_once __DIR__ . '/../config/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign Up</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="shortcut icon" href="../favicon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/signup.css?v=20260408e">
  <link rel="stylesheet" href="../css/auth-notify.css?v=20260426a">

  <script>
    (function () {
      var smallScreen = Math.min(window.screen.width || 0, window.screen.height || 0) <= 576;
      if (smallScreen) {
        document.addEventListener('DOMContentLoaded', function () {
          document.body.classList.add('force-mobile-auth');
        });
      }
    })();
  </script>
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
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Organizer signup requires OTP verification and Super Admin activation before full access.</p>
              </div>

              <form id="signupForm" class="row g-3">
                <div class="col-12">
                  <label for="username" class="form-label auth-label">Username</label>
                  <input type="text" id="username" name="username" class="form-control auth-control" required>
                </div>

                <div class="col-12">
                  <label for="email" class="form-label auth-label">Email</label>
                  <input type="email" id="email" name="email" class="form-control auth-control" required>
                </div>

                <div class="col-12">
                  <label for="password" class="form-label auth-label">Password</label>
                  <input type="password" id="password" name="password" class="form-control auth-control" required>
                </div>

                <div class="col-12">
                  <label for="confirmPassword" class="form-label auth-label">Confirm Password</label>
                  <input type="password" id="confirmPassword" name="confirmPassword" class="form-control auth-control" required>
                </div>

                <div class="col-12">
                  <button type="submit" class="btn auth-btn w-100">Sign Up</button>
                </div>
              </form>

              <div id="message" class="auth-notice mt-3" aria-live="polite"></div>

              <p class="auth-footer-copy text-center mt-4 mb-0">
                Already have an account?
                <a href="login.php">Back to login</a>
              </p>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-5 d-none d-lg-block">
        <div class="card auth-helper-card border-0">
          <div class="card-body">
            <span class="auth-badge mb-3">CrownScore Access</span>
            <h2 class="h2 fw-bold mb-3">Built for organizers on desktop and mobile</h2>
            <p class="auth-subtitle mb-4">Create events, manage judges, and follow the scoring flow with a layout that adapts cleanly across screen sizes.</p>
            <ul class="auth-feature-list">
          
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<script src="../js/auth-notify.js"></script>
<script src="../js/signup.js"></script>
</body>
</html>
