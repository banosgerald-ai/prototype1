<?php
require_once __DIR__ . '/../config/session.php';
require_once '../backend/auth_check.php';

/**
 * View-level guard.
 * Suggested location long-term: admin/controllers/pageant/finish_pageant_page_controller.php
 */
function requireValidPageantIdFromQuery(): int
{
    $pageantId = intval($_GET['pageant_id'] ?? 0);
    if ($pageantId <= 0) {
        die('Invalid pageant.');
    }

    return $pageantId;
}

$pageant_id = requireValidPageantIdFromQuery();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Finish Pageant</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="shortcut icon" href="../favicon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --page-bg: linear-gradient(180deg, #fffdf9 0%, #f8f3ec 100%);
      --surface: #fffdfa;
      --surface-alt: #f8f4ee;
      --surface-strong: #f3ede4;
      --border: #d8cec2;
      --border-strong: #c4b5a2;
      --text-main: #1a1a1a;
      --text-muted: #4f4a44;
      --text-soft: #6a635b;
      --accent: #8c6a2f;
      --accent-strong: #6f5221;
      --accent-soft: #efe6d6;
      --focus-ring: rgba(140, 106, 47, 0.2);
      --shadow-sm: 0 10px 24px rgba(32, 24, 18, 0.06);
      --shadow-md: 0 20px 42px rgba(32, 24, 18, 0.08);
      --radius-lg: 24px;
      --radius-md: 18px;
      --radius-sm: 14px;
    }
    body {
      font-family: 'Inter', sans-serif;
      background:
        radial-gradient(circle at top left, rgba(140, 106, 47, 0.08), transparent 18%),
        radial-gradient(circle at right center, rgba(140, 106, 47, 0.05), transparent 16%),
        var(--page-bg);
      color: var(--text-main);
    }
    .finish-shell {
      max-width: 980px;
      margin: 40px auto;
      padding: 0 20px 36px;
    }
    .finish-header {
      background: var(--surface);
      color: var(--text-main);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 28px 30px;
      margin-bottom: 24px;
      box-shadow: var(--shadow-md);
      position: relative;
      overflow: hidden;
    }
    .finish-header::before {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(140, 106, 47, 0.05), transparent 38%);
      pointer-events: none;
    }
    .finish-header h1 {
      font-family: 'Cormorant Garamond', serif;
      color: var(--text-main);
      font-size: clamp(2.2rem, 4vw, 3.1rem);
      line-height: 0.96;
      margin: 0;
    }
    .finish-header p,
    .finish-header .text-white-50 {
      color: var(--text-muted) !important;
    }
    .finish-card {
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-md);
      background: var(--surface);
      color: var(--text-main);
    }
    .summary-box {
      border: 1px solid var(--border) !important;
      border-radius: var(--radius-md) !important;
      background: linear-gradient(180deg, #fffdfa 0%, #fbf7f1 100%) !important;
      color: var(--text-main);
      box-shadow: var(--shadow-sm);
    }
    .summary-box .text-muted {
      color: var(--text-soft) !important;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      font-size: 0.82rem !important;
    }
    .btn-outline-light {
      border-color: var(--border-strong);
      color: var(--accent-strong);
      background: #fffefd;
    }
    .btn-outline-light:hover {
      background: var(--accent-soft);
      border-color: var(--accent);
      color: var(--accent-strong);
    }
    .btn-success {
      background: linear-gradient(180deg, var(--accent) 0%, var(--accent-strong) 100%);
      border-color: transparent;
      box-shadow: 0 14px 28px rgba(111, 82, 33, 0.18);
    }
    .btn-success:hover,
    .btn-success:focus {
      background: linear-gradient(180deg, var(--accent) 0%, var(--accent-strong) 100%);
      filter: brightness(1.03);
      border-color: transparent;
    }
    .btn-outline-secondary {
      border-color: var(--border-strong);
      color: var(--text-main);
      background: #fffefd;
    }
    .btn-outline-secondary:hover,
    .btn-outline-secondary:focus {
      background: var(--surface-alt);
      border-color: var(--accent);
      color: var(--accent-strong);
    }
    .btn {
      border-radius: 14px;
      font-weight: 700;
      transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
    }
    .btn:not(:disabled):hover {
      transform: translateY(-2px);
    }
    .alert {
      border-radius: 16px;
      border-width: 1px;
      font-weight: 500;
    }
    .alert-info {
      background: #f4ede2;
      border-color: #dbcdb8;
      color: #5f4a24;
    }
    .alert-success {
      background: #edf5ee;
      border-color: #c9dfcd;
      color: #2e6840;
    }
    .alert-warning {
      background: #fbf3e2;
      border-color: #ebd8ae;
      color: #7a5a1e;
    }
    .alert-danger {
      background: #fbebec;
      border-color: #e8c3c7;
      color: #8d2f3a;
    }
    @media (max-width: 768px) {
      .finish-shell {
        padding: 0 14px 28px;
      }
      .finish-header {
        padding: 22px;
      }
    }
  </style>
</head>
<body>
  <div class="finish-shell">
    <div class="finish-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
      <div>
        <h1 class="h2 mb-2">Finish Pageant</h1>
        <p class="mb-0 text-white-50">Validate that all judges completed scoring before closing the pageant.</p>
      </div>
      <a class="btn btn-outline-light" href="../html/pageant-dashboard.php?pageant_id=<?php echo $pageant_id; ?>">Back to Dashboard</a>
    </div>

    <div class="card finish-card">
      <div class="card-body p-4">
        <div id="finishAlert" class="alert alert-info mb-4">Checking judging completion...</div>

        <div class="row g-3 mb-4" id="completionSummary">
          <div class="col-md-3">
            <div class="summary-box border rounded p-3 h-100"><div class="text-muted small">Judges</div><div class="fs-3 fw-bold" id="summaryJudges">0</div></div>
          </div>
          <div class="col-md-3">
            <div class="summary-box border rounded p-3 h-100"><div class="text-muted small">Contestants</div><div class="fs-3 fw-bold" id="summaryContestants">0</div></div>
          </div>
          <div class="col-md-3">
            <div class="summary-box border rounded p-3 h-100"><div class="text-muted small">Criteria</div><div class="fs-3 fw-bold" id="summaryCriteria">0</div></div>
          </div>
          <div class="col-md-3">
            <div class="summary-box border rounded p-3 h-100"><div class="text-muted small">Scores Submitted</div><div class="fs-3 fw-bold" id="summaryScores">0 / 0</div></div>
          </div>
        </div>

        <div class="d-flex flex-column flex-sm-row gap-2">
          <button class="btn btn-success" id="finishBtn" disabled>Finish Pageant</button>
          <button class="btn btn-outline-secondary" id="recheckBtn">Recheck Completion</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    const PAGEANT_ID = <?php echo json_encode($pageant_id); ?>;
    const finishAlert = document.getElementById('finishAlert');
    const finishBtn = document.getElementById('finishBtn');
    const recheckBtn = document.getElementById('recheckBtn');

    function updateSummary(summary) {
      document.getElementById('summaryJudges').textContent = summary.judge_count ?? 0;
      document.getElementById('summaryContestants').textContent = summary.contestant_count ?? 0;
      document.getElementById('summaryCriteria').textContent = summary.criteria_count ?? 0;
      document.getElementById('summaryScores').textContent = `${summary.actual_scores ?? 0} / ${summary.expected_scores ?? 0}`;
    }

    function setAlert(type, message) {
      finishAlert.className = `alert alert-${type} mb-4`;
      finishAlert.textContent = message;
    }

    async function checkCompletion() {
      setAlert('info', 'Checking judging completion...');
      finishBtn.disabled = true;

      try {
        const res = await fetch(`check-scoring.php?pageant_id=${PAGEANT_ID}`, { cache: 'no-store' });
        const data = await res.json();

        if (!data.success) {
          throw new Error(data.message || 'Failed to validate scoring completion.');
        }

        updateSummary(data.summary || {});

        if (data.complete) {
          setAlert('success', data.message);
          finishBtn.disabled = false;
        } else {
          setAlert('warning', data.message || 'Cannot finish the pageant. Some judges have not completed scoring.');
          finishBtn.disabled = true;
        }
      } catch (error) {
        console.error(error);
        setAlert('danger', error.message || 'Failed to validate scoring completion.');
      }
    }

    async function finishPageant() {
      finishBtn.disabled = true;
      setAlert('info', 'Finishing pageant...');

      try {
        const res = await fetch('check-scoring.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: new URLSearchParams({
            pageant_id: PAGEANT_ID,
            action: 'finish',
          }),
        });

        const data = await res.json();

        if (!data.success) {
          updateSummary(data.summary || {});
          setAlert('warning', data.message || 'Cannot finish the pageant. Some judges have not completed scoring.');
          return;
        }

        updateSummary(data.summary || {});
        setAlert('success', data.message || 'Pageant finished successfully.');
        window.setTimeout(() => {
          window.location.href = `../html/pageant-dashboard.php?pageant_id=${PAGEANT_ID}`;
        }, 1200);
      } catch (error) {
        console.error(error);
        setAlert('danger', error.message || 'Failed to finish pageant.');
      } finally {
        window.setTimeout(checkCompletion, 800);
      }
    }

    recheckBtn.addEventListener('click', checkCompletion);
    finishBtn.addEventListener('click', finishPageant);
    document.addEventListener('DOMContentLoaded', checkCompletion);
  </script>
</body>
</html>
