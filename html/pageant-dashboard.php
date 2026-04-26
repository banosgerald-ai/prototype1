<?php require_once '../backend/auth_check.php'; ?>
<?php
$pageant_id = $_GET['pageant_id'] ?? null;

if (!$pageant_id) {
    die('Invalid pageant.');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pageant Dashboard</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="shortcut icon" href="../favicon.svg">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/main.css">
<link rel="stylesheet" href="../css/dashboard.css?v=20260408b">
<link rel="stylesheet" href="../css/pageant-dashboard.css?v=20260408b">

</head>

<body data-pageant-id="<?php echo htmlspecialchars($pageant_id, ENT_QUOTES, 'UTF-8'); ?>">

<div class="sidebar">
    <h2 class="logo">Crown Score</h2>
    <ul>
        <li><a href="../html/organizer-dashboard.php">Dashboard</a></li>
        <li><a href="../html/create-pageant.html">Create Pageant</a></li>
        <li><a href="../html/manage-pageants.html" class="active">Manage Pageants</a></li>
        <li><a href="../html/logout.php" class="logout">Logout</a></li>
    </ul>
</div>

<div class="main-content">

    <button class="menu-btn" id="menuBtn">&#9776;</button>

    <div class="dashboard-hero">
        <div class="hero-panel">
            <p class="dashboard-kicker">Organizer Workspace</p>
            <h1 class="dashboard-heading">Pageant Dashboard</h1>
            <p class="dashboard-summary">Guide your event from setup to published results. This dashboard shows what is ready, what still needs attention, and what action makes sense next.</p>
            <div class="hero-meta">
                <div class="meta-pill">
                    <span>Current Event</span>
                    <strong id="pageantHeroName">Loading...</strong>
                </div>
                <div class="meta-pill">
                    <span>Ready Status</span>
                    <strong id="heroReadyStatus">Checking...</strong>
                </div>
            </div>
        </div>

        <div class="next-step-card">
            <div>
                <div class="next-step-label">Suggested Next Step</div>
                <div class="next-step-title" id="nextStepTitle">Checking pageant progress...</div>
                <p class="next-step-copy" id="nextStepCopy">We are reviewing your setup so the dashboard can guide you to the right next action.</p>
            </div>
        </div>
    </div>

    <div class="workflow-grid">
        <div class="overview-card" id="stepSetupCard">
            <div class="overview-step">1</div>
            <h3>Complete Setup</h3>
            <p>Add contestants, assign judges, create rounds, and define scoring criteria.</p>
        </div>

        <div class="overview-card" id="stepJudgingCard">
            <div class="overview-step">2</div>
            <h3>Run Judging</h3>
            <p>Start judging only when the setup is complete and judges are ready.</p>
        </div>

        <div class="overview-card" id="stepResultsCard">
            <div class="overview-step">3</div>
            <h3>Review Results</h3>
            <p>Open rankings and summaries after scores are complete.</p>
        </div>

        <div class="overview-card" id="stepPublishCard">
            <div class="overview-step">4</div>
            <h3>Publish and Finish</h3>
            <p>Finalize the pageant, publish public results, and generate judge certificates.</p>
        </div>
    </div>

    <div class="pageant-header">
        <div class="pageant-title" id="pageantTitle">
            Loading...
        </div>

        <div class="pageant-info">
            <div>
                <strong>Date:</strong>
                <span id="pageantDate">Loading...</span>
            </div>

            <div>
                <strong>Time:</strong>
                <span id="pageantTime">Loading...</span>
            </div>

            <div>
                <strong>Location:</strong>
                <span id="pageantLocation">Loading...</span>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-head">
            <div>
                <div class="section-title">
                    Setup Progress
                </div>
                <p class="section-description">Use these counts to see whether the pageant is ready for judging. All four items should be greater than zero before you begin.</p>
            </div>
        </div>

        <div class="progress-grid">
            <div class="progress-item">
                <span class="progress-label">Contestants</span>
                <div class="progress-number" id="contestantCount">0</div>
                <div class="progress-note">Profiles added</div>
            </div>

            <div class="progress-item">
                <span class="progress-label">Judges</span>
                <div class="progress-number" id="judgeCount">0</div>
                <div class="progress-note">Assigned accounts</div>
            </div>

            <div class="progress-item">
                <span class="progress-label">Rounds</span>
                <div class="progress-number" id="roundCount">0</div>
                <div class="progress-note">Scoring stages</div>
            </div>

            <div class="progress-item">
                <span class="progress-label">Criteria</span>
                <div class="progress-number" id="criteriaCount">0</div>
                <div class="progress-note">Judging metrics</div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-head">
            <div>
                <div class="section-title">
                    Setup Management
                </div>
                <p class="section-description">Prepare the pageant structure here. You can return to these tools anytime before the event is finished.</p>
            </div>
        </div>

        <div class="status-pill-wrap">
            <div id="setupStatusText" class="status-pill">Setup: loading...</div>
        </div>
        <p class="helper-copy">If the setup is incomplete, start with the section that still has zero items above.</p>

        <div class="action-grid action-grid-three">
            <button class="dashboard-btn dashboard-btn-primary" id="manageContestantsBtn" onclick="goContestants()">
                Manage Contestants
            </button>

            <button class="dashboard-btn dashboard-btn-primary" id="manageJudgesBtn" onclick="goJudges()">
                Manage Judges
            </button>

            <button class="dashboard-btn dashboard-btn-primary" id="manageCriteriaBtn" onclick="goCriteria()">
                Manage Criteria
            </button>
        </div>
    </div>

    <div class="section-card">
        <div class="section-head">
            <div>
                <div class="section-title">
                    Judging Control
                </div>
                <p class="section-description">Start judging when setup is complete, then monitor progress and open the results view once scoring is available.</p>
            </div>
        </div>

        <div class="status-pill-wrap">
            <div id="judgingStatusText" class="status-pill">Status: loading...</div>
        </div>
        <p class="helper-copy">The primary button here changes based on the current judging state, so you always see the right next control.</p>
        <div id="roundCompletionNotice" class="round-notice" hidden></div>

        <div class="action-grid action-grid-three">
            <button class="dashboard-btn dashboard-btn-success"
                id="startJudgingBtn"
                onclick="startJudging()"
                disabled>
                Start Judging
            </button>

            <button class="dashboard-btn dashboard-btn-secondary" id="viewResultsBtn" disabled>
                View Results
            </button>

            <button class="dashboard-btn dashboard-btn-danger" id="finishPageantBtn" disabled>
                Finish Pageant
            </button>
        </div>
    </div>

    <div class="section-card">
        <div class="section-head">
            <div>
                <div class="section-title">
                    Publication Control
                </div>
                <p class="section-description">Public results should only be published after the pageant has been completed and verified.</p>
            </div>
        </div>

        <div class="status-pill-wrap">
            <div id="publicationStatusText" class="status-pill">Publication: loading...</div>
        </div>
        <p class="helper-copy">Publishing makes your final results available to viewers outside the organizer dashboard.</p>

        <div class="action-grid">
            <button class="dashboard-btn dashboard-btn-primary" id="publishResultsBtn" disabled>
                Publish Results
            </button>
        </div>
    </div>

    <div class="section-card">
        <div class="section-head">
            <div>
                <div class="section-title">
                    Certificate Generation
                </div>
                <p class="section-description">Open the certificate generator to prepare judge certificates using the current pageant information.</p>
            </div>
        </div>

        <div class="status-pill-wrap">
            <div id="certificateStatusText" class="status-pill">Certificates: generate judge certificates for this pageant</div>
        </div>
        <p class="helper-copy">This is useful after you finish the event and want printable certificate outputs.</p>

        <div class="action-grid">
            <button class="dashboard-btn dashboard-btn-primary" id="generateCertificatesBtn">
                Generate Certificates
            </button>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/dashboard.js"></script>
<script src="../js/pageant-dashboard.js?v=20260426a"></script>

</body>
</html>
