<?php require_once '../backend/auth_check.php'; ?>
<?php
$pageant_id = intval($_GET['pageant_id'] ?? 0);

if ($pageant_id <= 0) {
    die('Invalid pageant.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Generate Certificates</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="shortcut icon" href="../favicon.svg">
<link rel="stylesheet" href="../css/main.css">
<link rel="stylesheet" href="../css/dashboard.css">
<link rel="stylesheet" href="../css/certificate-generator.css?v=20260426a">
</head>
<body>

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

    <div class="generator-header">
        <div>
            <p class="eyebrow">Reporting and Analytics</p>
            <h1>Generate Judge Certificates</h1>
            <p class="header-copy">Choose a certificate template, write the citation once, and open print-ready certificates for every assigned judge.</p>
        </div>
        <a class="back-link" id="backToDashboardLink" href="#">Back to Pageant Dashboard</a>
    </div>

    <div class="generator-grid">
        <section class="panel-card">
            <div class="panel-title">Certificate Setup</div>

            <div class="field-block">
                <label for="templateSelect">Certificate Template</label>
                <select id="templateSelect">
                    <option value="elegant">Elegant</option>
                    <option value="academic-classic">Academic Classic</option>
                    <option value="formal-gold-ribbon">Formal Gold Ribbon</option>
                </select>
            </div>

            <div class="field-block">
                <label for="certificateCitation">Citation</label>
                <textarea id="certificateCitation" rows="7" placeholder="Enter the appreciation message that will appear on every judge certificate."></textarea>
            </div>

            <div class="section-label">Municipal Details</div>

            <div class="field-two-column">
                <div class="field-block">
                    <label for="provinceName">Province</label>
                    <input id="provinceName" type="text" placeholder="e.g., Province Name">
                </div>

                <div class="field-block">
                    <label for="municipalityName">Municipality</label>
                    <input id="municipalityName" type="text" placeholder="e.g., Municipality Name">
                </div>
            </div>

            <div class="field-block">
                <label for="officeName">Office / Organizer</label>
                <input id="officeName" type="text" value="Office of the Municipal Mayor / Tourism Office">
            </div>

            <div class="field-block">
                <label for="eventHighlight">Fiesta / Foundation Highlight</label>
                <input id="eventHighlight" type="text" placeholder="e.g., Annual Municipal Town Fiesta">
            </div>

            <div class="field-block">
                <label for="venueName">Venue</label>
                <input id="venueName" type="text" placeholder="Uses the pageant location if left blank">
            </div>

            <div class="section-label">Signatories</div>

            <div class="field-block">
                <label for="chairpersonName">Pageant Committee Chairperson</label>
                <input id="chairpersonName" type="text" placeholder="Enter chairperson name">
            </div>

            <div class="field-block">
                <label for="tourismOfficerName">Tourism Officer</label>
                <input id="tourismOfficerName" type="text" placeholder="Enter tourism officer name">
            </div>

            <div class="field-block">
                <label for="mayorName">Municipal Mayor</label>
                <input id="mayorName" type="text" placeholder="Enter mayor name">
            </div>

            <div class="field-inline">
                <div class="meta-chip">
                    <span class="meta-label">Pageant</span>
                    <strong id="pageantTitleText">Loading...</strong>
                </div>

                <div class="meta-chip">
                    <span class="meta-label">Date</span>
                    <strong id="pageantDateText">Loading...</strong>
                </div>
            </div>

            <div class="action-row">
                <button class="primary-action" id="generatePdfBtn" type="button" disabled>Generate PDF Certificates</button>
                <button class="secondary-action" id="openAllPreviewBtn" type="button" disabled>Open All Previews</button>
                <span class="status-note" id="generatorStatusText">Loading judges...</span>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-title">Assigned Judges</div>
            <div class="judge-list" id="judgeList">
                <div class="judge-empty">Loading judge assignments...</div>
            </div>
        </section>
    </div>

    <section class="panel-card generated-panel">
        <div class="panel-title">Generated Certificate Files</div>
        <div class="generated-list" id="generatedList">
            <div class="judge-empty">Generate PDF certificates to see download links here.</div>
        </div>
    </section>
</div>

<script>
const PAGEANT_ID = <?php echo json_encode($pageant_id); ?>;
</script>
<script src="../js/dashboard.js"></script>
<script src="../js/certificate-generator.js?v=2"></script>
</body>
</html>
