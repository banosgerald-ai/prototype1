<?php
require_once __DIR__ . '/../config/session.php';
require_once '../backend/auth_check.php';

/**
 * View-level guard.
 * Suggested location long-term: admin/controllers/results/view_results_page_controller.php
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
  <title>View Results</title>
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

    .results-shell {
      max-width: 1240px;
      margin: 40px auto;
      padding: 0 20px 40px;
    }

    .results-header {
      display: flex;
      justify-content: space-between;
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

    .results-header::before {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(140, 106, 47, 0.05), transparent 38%);
      pointer-events: none;
    }

    .results-header h1,
    .sheet-card h2,
    .master-title h2 {
      font-family: 'Cormorant Garamond', serif;
    }

    .results-header h1 {
      color: var(--text-main);
      font-size: clamp(2.2rem, 4vw, 3.2rem);
      line-height: 0.96;
      margin: 0;
    }

    .results-header p,
    .results-header .text-white-50,
    .section-note {
      color: var(--text-muted) !important;
    }

    .sheet-card .text-muted {
      color: var(--text-soft) !important;
      font-weight: 600;
    }

    .sheet-card {
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-md);
      overflow: hidden;
      margin-bottom: 24px;
      background: var(--surface);
      color: var(--text-main);
    }

    .sheet-card .card-header,
    .sheet-card .card-body {
      background: transparent;
      border-color: var(--border);
      color: var(--text-main);
    }

    .sheet-card .card-header {
      padding: 20px 24px;
    }

    .table {
      --bs-table-bg: transparent;
      --bs-table-striped-bg: #fcf8f2;
      --bs-table-hover-bg: #f7f1e9;
      --bs-table-color: var(--text-main);
      margin-bottom: 0;
      color: var(--text-main) !important;
    }

    .table thead th {
      background: #f5eee4;
      color: var(--text-soft);
      border: 0;
      white-space: nowrap;
      vertical-align: middle;
      font-size: 0.88rem;
      font-weight: 800;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .table td,
    .table tbody td,
    .table tbody th,
    .table tbody td *,
    .table tbody th * {
      color: var(--text-main) !important;
      border-color: var(--border);
    }

    .table strong {
      color: var(--text-main) !important;
      font-weight: 800;
    }

    .table .text-muted,
    .table small,
    .judge-col small {
      color: var(--text-soft) !important;
      font-weight: 500;
    }

    .rank-top-1 td {
      background: rgba(140, 106, 47, 0.16) !important;
    }

    .rank-top-2 td {
      background: rgba(140, 106, 47, 0.1) !important;
    }

    .rank-top-3 td {
      background: rgba(140, 106, 47, 0.06) !important;
    }

    .live-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 12px;
      border-radius: 999px;
      background: var(--surface-strong);
      border: 1px solid var(--border);
      font-size: 0.95rem;
      color: var(--text-main);
      font-weight: 700;
    }

    .live-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #4fa96d;
      box-shadow: 0 0 0 4px rgba(79, 169, 109, 0.16);
    }

    .master-title {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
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

    .award-list {
      list-style: none;
      margin: 0;
      padding: 0;
      display: grid;
      gap: 12px;
    }

    .award-item {
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 14px 16px;
      background: linear-gradient(180deg, #fffdfa 0%, #fbf7f1 100%);
    }

    .award-item .fw-semibold,
    .award-item div {
      color: var(--text-main);
    }

    .result-nav {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 24px;
    }

    .result-nav button {
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--accent-strong);
      border-radius: 999px;
      padding: 10px 16px;
      font-weight: 700;
      box-shadow: var(--shadow-sm);
    }

    .result-nav button:hover {
      background: var(--accent-soft);
      transform: translateY(-2px);
      box-shadow: 0 14px 28px rgba(32, 24, 18, 0.12);
    }

    .btn,
    .result-nav button {
      transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
    }

    .btn:not(:disabled):hover,
    .btn-outline-light:not(:disabled):hover {
      transform: translateY(-2px);
      box-shadow: 0 14px 28px rgba(32, 24, 18, 0.12);
    }

    .result-section {
      scroll-margin-top: 24px;
    }

    .tie-cell {
      min-width: 240px;
    }

    .tie-tools {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .tie-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      width: fit-content;
      padding: 6px 10px;
      border-radius: 999px;
      border: 1px solid var(--border);
      background: var(--surface-strong);
      color: var(--accent-strong);
      font-size: 0.76rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      font-weight: 700;
    }

    .tie-badge.tie-badge-resolved {
      background: rgba(79, 169, 109, 0.14);
      border-color: rgba(79, 169, 109, 0.3);
      color: #366e48;
    }

    .tie-actions {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .tie-btn {
      border: 1px solid var(--border);
      background: #fffefd;
      color: var(--accent-strong);
      border-radius: 12px;
      padding: 8px 12px;
      font-size: 0.85rem;
      font-weight: 700;
    }

    .tie-btn:disabled {
      opacity: 0.4;
      cursor: not-allowed;
    }

    .chairman-note {
      color: var(--text-soft);
      font-size: 0.82rem;
      line-height: 1.5;
    }

    @media (max-width: 768px) {
      .results-shell {
        padding: 0 14px 32px;
      }

      .results-header {
        padding: 22px;
      }
    }
  </style>
</head>
<body>
  <div class="results-shell">
    <div class="results-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
      <div>
        <h1 class="h2 mb-2">Detailed Pageant Results</h1>
        <p class="mb-0 text-white-50">Live judging sheets, automatic best-in-criteria analytics, and final rankings.</p>
      </div>
      <div class="d-flex flex-column align-items-lg-end gap-2">
        <div class="live-pill"><span class="live-dot"></span><span>Auto-refresh every 2 seconds</span></div>
        <small class="text-white-50" id="lastUpdatedText">Last updated: waiting...</small>
        <a class="btn btn-outline-light" href="../html/pageant-dashboard.php?pageant_id=<?php echo $pageant_id; ?>">Back to Dashboard</a>
      </div>
    </div>

    <div class="result-nav">
      <button type="button" onclick="scrollToSection('awardsSection')">Best in Criteria</button>
      <button type="button" onclick="scrollToSection('roundsSection')">Round Sheets</button>
      <button type="button" onclick="scrollToSection('finalSection')">Final Rankings</button>
    </div>

    <div id="resultsContent">
      <div class="card sheet-card"><div class="card-body py-5 text-center text-muted">Loading detailed results...</div></div>
    </div>
  </div>

  <script>
    const PAGEANT_ID = <?php echo json_encode($pageant_id); ?>;
    let refreshHandle = null;
    let tieBreakRequestInFlight = false;

    function scrollToSection(id) {
      document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function formatTimestamp(value) {
      if (!value) return 'waiting...';
      const date = new Date(value.replace(' ', 'T'));
      return Number.isNaN(date.getTime())
        ? value
        : date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }

    function formatScore(value) {
      return value === null || value === undefined ? '-' : Number(value).toFixed(2);
    }

    function getRankClass(rank) {
      if (rank === 1) return 'rank-top-1';
      if (rank === 2) return 'rank-top-2';
      if (rank === 3) return 'rank-top-3';
      return '';
    }

    function escapeHtml(value) {
      return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function renderRoundSection(round) {
      const judgeHeaders = round.judges
        .map((judge) => `<th class="judge-col">${judge.label}<small>${judge.name}</small></th>`)
        .join('');

      const rows = round.rows.length > 0
        ? round.rows.map((row) => {
            const judgeCells = row.judge_scores
              .map((score) => `<td>${formatScore(score.value)}</td>`)
              .join('');

            return `<tr><td>#${row.contestant_number} - ${row.contestant_name}</td>${judgeCells}<td><strong>${formatScore(row.round_total)}</strong></td></tr>`;
          }).join('')
        : '<tr><td colspan="99" class="text-center py-4">No scores for this round yet.</td></tr>';

      return `<div class="card sheet-card"><div class="card-header"><div class="d-flex flex-column flex-lg-row justify-content-between gap-2 align-items-lg-center"><div><h2 class="h4 mb-1">Round ${round.round_order} Results</h2><div class="section-note">${round.name}</div></div><div class="section-note">Judge totals are weighted from the 1-10 score scale.</div></div></div><div class="card-body p-0"><div class="table-responsive"><table class="table table-striped table-hover align-middle mb-0"><thead><tr><th>Contestant</th>${judgeHeaders}<th>Round Total</th></tr></thead><tbody>${rows}</tbody></table></div></div></div>`;
    }

    function renderMasterSection(rounds, masterSheet) {
      const roundHeaders = rounds.map((round) => `<th>Round ${round.round_order} Total</th>`).join('');

      const rows = masterSheet.length > 0
        ? masterSheet.map((row) => {
            const roundCells = rounds
              .map((round) => `<td>${formatScore(row.round_totals[round.id] ?? 0)}</td>`)
              .join('');

            let tieControls = '<span class="chairman-note">No tie-break needed.</span>';
            if (row.is_tied) {
              const badge = row.chairman_selected
                ? '<span class="tie-badge tie-badge-resolved">Selected by the chairman</span>'
                : '<span class="tie-badge">Equal score tie</span>';
              const note = row.chairman_selected
                ? '<div class="chairman-note">This placement was manually ordered for tied contestants.</div>'
                : '<div class="chairman-note">Use the controls below to decide the order for this equal score.</div>';
              tieControls = `<div class="tie-tools">${badge}${note}<div class="tie-actions"><button type="button" class="tie-btn" onclick="submitTieBreak(${row.contestant_id}, 'up')" ${row.tie_position <= 1 ? 'disabled' : ''}>Move Up</button><button type="button" class="tie-btn" onclick="submitTieBreak(${row.contestant_id}, 'down')" ${row.tie_position >= row.tie_group_size ? 'disabled' : ''}>Move Down</button></div></div>`;
            }

            return `<tr class="${getRankClass(row.rank)}"><td><strong>${row.rank}</strong></td><td>#${row.contestant_number} - ${escapeHtml(row.contestant_name)}</td>${roundCells}<td><strong>${formatScore(row.grand_total)}</strong></td><td class="tie-cell">${tieControls}</td></tr>`;
          }).join('')
        : '<tr><td colspan="99" class="text-center py-4">No final standings available yet.</td></tr>';

      return `<section id="finalSection" class="result-section"><div class="card sheet-card"><div class="card-header"><div class="master-title"><div><h2 class="h4 mb-1">Final Master Score Sheet</h2><div class="section-note">Final rankings use only the final-round score. Earlier rounds only decide who advances.</div></div><div class="section-note">Only equal-score ties can be reordered by the chairman.</div></div></div><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Rank</th><th>Contestant</th>${roundHeaders}<th>Final Round Score</th><th>Tie-Break Control</th></tr></thead><tbody>${rows}</tbody></table></div></div></div></section>`;
    }

    function renderAwardsSection(awards, isComplete) {
      if (!isComplete) {
        return `<section id="awardsSection" class="result-section"><div class="card sheet-card"><div class="card-header"><h2 class="h4 mb-1">Best in Criteria Rankings</h2><div class="section-note">Rankings are calculated only after all judges finish submitting scores.</div></div><div class="card-body"><div class="text-muted">Waiting for full scoring completion before computing best-in-criteria winners.</div></div></div></section>`;
      }

      if (!Array.isArray(awards) || awards.length === 0) {
        return '';
      }

      const items = awards.map((award) => {
        const winnerNames = award.winners
          .map((winner) => `#${winner.contestant_number} - ${winner.contestant_name}`)
          .join(', ');

        return `<li class="award-item"><div class="fw-semibold">${award.award_name}</div><div class="section-note mb-1">${award.round_name}</div><div>${winnerNames}</div><div class="section-note">${award.is_tie ? 'Tie winner(s)' : 'Winner'} | Score: ${formatScore(award.score)}</div></li>`;
      }).join('');

      return `<section id="awardsSection" class="result-section"><div class="card sheet-card"><div class="card-header"><h2 class="h4 mb-1">Best in Criteria Rankings</h2><div class="section-note">Each criterion inside a round automatically generates its own best-in ranking.</div></div><div class="card-body"><ul class="award-list">${items}</ul></div></div></section>`;
    }

    function renderRoundsContainer(rounds) {
      return `<section id="roundsSection" class="result-section">${rounds.map(renderRoundSection).join('')}</section>`;
    }

    function renderResults(data) {
      const container = document.getElementById('resultsContent');
      const rounds = Array.isArray(data.rounds) ? data.rounds : [];
      const masterSheet = Array.isArray(data.master_sheet) ? data.master_sheet : [];
      const awards = Array.isArray(data.criteria_awards) ? data.criteria_awards : [];

      if (rounds.length === 0) {
        container.innerHTML = '<div class="card sheet-card"><div class="card-body py-5 text-center text-muted">No rounds or scores are available for this pageant yet.</div></div>';
        return;
      }

      container.innerHTML = `${renderAwardsSection(awards, !!data.is_pageant_complete)}${renderRoundsContainer(rounds)}${renderMasterSection(rounds, masterSheet)}`;
    }

    async function loadResults() {
      const container = document.getElementById('resultsContent');
      const lastUpdatedText = document.getElementById('lastUpdatedText');

      try {
        const res = await fetch(`get-results.php?pageant_id=${PAGEANT_ID}`, { cache: 'no-store' });
        const data = await res.json();

        if (!data.success) {
          throw new Error(data.message || 'Failed to load results');
        }

        renderResults(data);
        lastUpdatedText.textContent = `Last updated: ${formatTimestamp(data.generated_at)}`;
      } catch (error) {
        console.error(error);
        container.innerHTML = `<div class="card sheet-card"><div class="card-body py-5 text-center text-danger">${error.message || 'Failed to load results.'}</div></div>`;
        lastUpdatedText.textContent = 'Last updated: failed to refresh';
      }
    }

    async function submitTieBreak(contestantId, direction) {
      if (tieBreakRequestInFlight) return;
      tieBreakRequestInFlight = true;

      try {
        const res = await fetch('update-tie-break.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            pageant_id: PAGEANT_ID,
            contestant_id: contestantId,
            direction
          })
        });
        const data = await res.json();

        if (!data.success) {
          throw new Error(data.message || 'Failed to update chairman selection.');
        }

        await loadResults();
      } catch (error) {
        window.alert(error.message || 'Failed to update chairman selection.');
      } finally {
        tieBreakRequestInFlight = false;
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      loadResults();
      refreshHandle = window.setInterval(loadResults, 2000);
    });

    window.addEventListener('beforeunload', () => {
      if (refreshHandle) {
        window.clearInterval(refreshHandle);
      }
    });
  </script>
</body>
</html>
