<?php require_once "../backend/auth_check.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Organizer Dashboard</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="shortcut icon" href="../favicon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>

  <div class="sidebar">
    <h2 class="logo">Crown Score</h2>
    <ul>
      <li><a href="../html/organizer-dashboard.php" class="active">Dashboard</a></li>
      <li><a href="../html/create-pageant.html">Create Pageant</a></li>
      <li><a href="../html/manage-pageants.html">Manage Pageants</a></li>
      <li><a href="../html/logout.php" class="logout">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">

    <button class="menu-btn" id="menuBtn">&#9776;</button>

    <div class="dashboard-topbar">
      <div>
        <h1 class="title">Dashboard Overview</h1>
        <p class="subtitle">Here are your overall pageant statistics.</p>
      </div>

      <div class="notification-wrap">
        <button type="button" class="notification-bell" id="notificationBell" aria-label="Notifications">
          <span class="bell-shape" aria-hidden="true"></span>
          <span class="notification-count" id="notificationCount">0</span>
        </button>
        <div class="notification-panel" id="notificationPanel">
          <div class="notification-panel-head">
            <strong>Notifications</strong>
            <button type="button" id="markAllNotificationsRead">Mark all read</button>
          </div>
          <div id="notificationList" class="notification-list">
            <div class="notification-empty">Loading notifications...</div>
          </div>
        </div>
      </div>
    </div>

    <div class="stats-container">
      <div class="stat-card clickable" id="pageantsCard">
        <h2 id="statPageants">0</h2>
        <p>Total Pageants</p>
      </div>

      <div class="stat-card clickable" id="judgesCard">
        <h2 id="statJudges">0</h2>
        <p>Total Judges</p>
      </div>

      <div class="stat-card clickable" id="contestantsCard">
        <h2 id="statContestants">0</h2>
        <p>Total Contestants</p>
      </div>
    </div>

    <div class="card-container">
      <div class="card" id="createPageantCard">
        <h3>Create Pageant</h3>
        <p>Start a new event and move into setup.</p>
      </div>

      <div class="card" id="managePageantsCard">
        <h3>Manage Pageants</h3>
        <p>Open existing pageants and continue setup or judging.</p>
      </div>
    </div>

    <div class="card-container single-row">
      <div class="card recent-card">
        <h3>Recent Pageants</h3>
        <div id="recentPageantsList">Loading recent pageants...</div>
      </div>
    </div>

  </div>

  <script src="../js/dashboard.js?v=3"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
