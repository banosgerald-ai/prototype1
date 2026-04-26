<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pageant Results</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="shortcut icon" href="../favicon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Great+Vibes&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root { --bg-main: linear-gradient(180deg, #eadcc7 0%, #d9c0a1 46%, #cfb28e 100%); --panel-bg: linear-gradient(180deg, rgba(245, 233, 215, 0.98), rgba(224, 201, 170, 0.97)); --panel-border: rgba(120, 76, 30, 0.28); --panel-shadow: 0 24px 48px rgba(82, 52, 24, 0.18); --gold-main: #b77717; --gold-soft: #cf932e; --gold-bright: #ffd978; --text-main: #24170f; --text-muted: #65482e; --stage-top: rgba(197, 145, 66, 0.24); --spotlight: rgba(173, 116, 37, 0.18); --velvet: linear-gradient(90deg, rgba(255,255,255,0.12) 0, rgba(255,255,255,0.03) 8%, transparent 16%, rgba(126,82,32,0.09) 24%, transparent 32%, rgba(255,255,255,0.04) 40%, transparent 48%, rgba(126,82,32,0.08) 56%, transparent 64%, rgba(255,255,255,0.08) 72%, transparent 80%, rgba(255,255,255,0.04) 88%, transparent 100%); }
    body { background: var(--bg-main); color: var(--text-main); min-height: 100vh; font-family: "Inter", sans-serif; }
    body::before { content: ""; position: fixed; inset: 0; background: radial-gradient(circle at top, rgba(176, 121, 43, 0.26), transparent 22%), var(--velvet); opacity: 0.95; pointer-events: none; }
    .results-shell { max-width: 1540px; margin: 0 auto; padding: 26px 18px 52px; position: relative; z-index: 1; }
    .results-header, .panel-card, .sheet-card { background: var(--panel-bg); border: 1px solid var(--panel-border); border-radius: 30px; box-shadow: var(--panel-shadow); color: var(--text-main); backdrop-filter: blur(8px); }
    .results-header { padding: 44px 40px 34px; margin-bottom: 28px; position: relative; overflow: hidden; background:
      linear-gradient(180deg, rgba(255,255,255,0.34), transparent 40%),
      radial-gradient(circle at 50% -10%, rgba(193, 139, 55, 0.26), transparent 28%),
      var(--panel-bg); }
    .results-header::before,
    .results-header::after { content: ""; position: absolute; top: -30px; width: 240px; height: 360px; background: linear-gradient(180deg, rgba(188, 133, 58, 0.26), rgba(188, 133, 58, 0.04) 70%, transparent); filter: blur(6px); opacity: 0.54; clip-path: polygon(50% 0%, 100% 0%, 72% 100%, 28% 100%, 0% 0%); animation: glowBeam 6s ease-in-out infinite alternate; pointer-events: none; }
    .results-header::before { left: 8%; transform: rotate(7deg); }
    .results-header::after { right: 10%; transform: rotate(-7deg); animation-delay: 1.6s; }
    .results-header h1 { color: #6c4314; font-weight: 700; letter-spacing: 0.01em; font-size: clamp(3.7rem, 6vw, 5.8rem); font-family: "Cormorant Garamond", serif; line-height: 0.95; text-shadow: 0 0 10px rgba(255, 217, 120, 0.12); }
    .results-header p, .muted-text, .sheet-card .section-note { color: var(--text-muted) !important; }
    .results-hero-note { display: inline-flex; align-items: center; gap: 10px; border: 1px solid rgba(159, 107, 31, 0.28); border-radius: 999px; padding: 8px 16px; margin-bottom: 16px; background: rgba(240, 221, 194, 0.9); color: var(--gold-soft); font-size: 0.82rem; letter-spacing: 0.22em; text-transform: uppercase; }
    .results-header-subtitle { display: block; margin-top: 10px; font-size: clamp(1rem, 1.6vw, 1.3rem); letter-spacing: 0.45em; text-transform: uppercase; color: #8a5a1d; font-weight: 700; }
    .results-header-copy { max-width: 760px; font-size: 1.02rem; }
    .layout-grid { display: grid; grid-template-columns: minmax(0, 1.3fr) 330px; gap: 24px; align-items: start; }
    .panel-card { padding: 20px; height: fit-content; position: sticky; top: 24px; background: linear-gradient(180deg, rgba(238, 221, 198, 0.98), rgba(213, 185, 150, 0.97)); }
    .results-stage { display: grid; gap: 20px; }
    .pageant-list { display: grid; gap: 12px; margin-top: 18px; }
    .pager { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 14px; flex-wrap: wrap; }
    .pager-info { color: var(--text-muted); font-size: 0.92rem; }
    .pager-actions { display: flex; gap: 10px; }
    .pager-btn { border: 1px solid rgba(159, 107, 31, 0.3); border-radius: 12px; background: rgba(244, 229, 207, 0.92); color: #5a381a; padding: 9px 14px; }
    .pager-btn:hover:not(:disabled) { background: rgba(201, 155, 73, 0.46); border-color: var(--gold-main); color: #2f1b0d; }
    .pager-btn:disabled { opacity: 0.45; cursor: not-allowed; }
    .search-box { margin-top: 18px; }
    .search-box input { width: 100%; border-radius: 16px; border: 1px solid rgba(159, 107, 31, 0.24); background: rgba(244, 229, 207, 0.88); color: var(--text-main); padding: 13px 15px; outline: none; }
    .search-box input::placeholder { color: var(--text-muted); }
    .pageant-item { border: 1px solid rgba(159, 107, 31, 0.18); border-radius: 20px; padding: 14px 16px; background: linear-gradient(180deg, rgba(241, 226, 205, 0.96), rgba(220, 196, 164, 0.92)); text-decoration: none; color: var(--text-main); transition: transform 0.22s ease, border-color 0.22s ease, background 0.22s ease, box-shadow 0.22s ease; }
    .pageant-item:hover, .pageant-item.active { transform: translateY(-2px); border-color: rgba(159, 107, 31, 0.52); background: linear-gradient(180deg, rgba(213, 176, 124, 0.96), rgba(235, 216, 188, 0.96)); color: var(--text-main); box-shadow: 0 18px 24px rgba(82, 52, 24, 0.16); }
    .sheet-card { overflow: hidden; margin-bottom: 24px; }
    .sheet-card .card-header, .sheet-card .card-body { background: transparent; border-color: rgba(184, 134, 47, 0.1); color: var(--text-main); }
    .stage-scene { position: relative; padding: 34px 26px 28px; border-radius: 34px; overflow: hidden; background:
      radial-gradient(circle at top, rgba(197, 145, 66, 0.34), transparent 24%),
      linear-gradient(180deg, rgba(255,255,255,0.26), transparent 30%),
      linear-gradient(180deg, rgba(236, 219, 195, 0.98), rgba(207, 176, 138, 0.97)); }
    .stage-scene::before { content: ""; position: absolute; inset: 0; background: var(--velvet); opacity: 0.22; pointer-events: none; }
    .stage-scene::after { content: ""; position: absolute; left: 4%; right: 4%; bottom: 10px; height: 120px; background: radial-gradient(ellipse at center, rgba(173, 116, 37, 0.26), rgba(0, 0, 0, 0) 68%); pointer-events: none; }
    .spotlight-beams { position: absolute; inset: 0; pointer-events: none; }
    .spotlight-beam { position: absolute; top: -24px; width: 18%; height: 74%; transform-origin: top center; opacity: 0.68; filter: blur(4px); background: linear-gradient(180deg, rgba(173, 116, 37, 0.34), rgba(173, 116, 37, 0.1) 55%, transparent); clip-path: polygon(48% 0%, 76% 0%, 100% 18%, 70% 100%, 30% 100%, 0% 18%); animation: beamDrift 8s ease-in-out infinite; }
    .spotlight-beam::before { content: ""; position: absolute; top: -18px; left: 50%; transform: translateX(-50%); width: 46px; height: 24px; border-radius: 999px; background: radial-gradient(circle, rgba(184, 125, 44, 1) 0%, rgba(184, 125, 44, 0.42) 52%, transparent 72%); box-shadow: 0 0 20px rgba(173, 116, 37, 0.48); }
    .spotlight-beam.beam-1 { left: 2%; transform: rotate(10deg); }
    .spotlight-beam.beam-2 { left: 21%; transform: rotate(4deg); animation-delay: 1s; }
    .spotlight-beam.beam-3 { left: 41%; transform: rotate(0deg); animation-delay: 2s; }
    .spotlight-beam.beam-4 { right: 21%; transform: rotate(-4deg); animation-delay: 1.4s; }
    .spotlight-beam.beam-5 { right: 2%; transform: rotate(-10deg); animation-delay: 2.4s; }
    .stage-headline { text-align: center; position: relative; z-index: 1; padding-top: 18px; margin-bottom: 28px; animation: fadeRise 0.8s ease both; }
    .stage-headline .script-title { display: block; font-family: "Cormorant Garamond", serif; font-size: clamp(3rem, 5vw, 5rem); color: #6c4314; line-height: 0.9; text-shadow: 0 0 10px rgba(255, 217, 120, 0.1); font-weight: 700; }
    .stage-headline .stage-subtitle { display: block; margin-top: 8px; font-family: "Cormorant Garamond", serif; font-size: clamp(1.1rem, 1.8vw, 1.5rem); letter-spacing: 0.45em; text-transform: uppercase; color: #8a5a1d; }
    .stage-layout { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(0, 1.5fr) 320px; gap: 20px; align-items: end; }
    .podium-stage { --podium-count: 5; position: relative; min-height: 560px; padding: 16px 6px 0; display: flex; align-items: end; justify-content: center; gap: 16px; }
    .podium-stage::before { content: ""; position: absolute; left: 6%; right: 6%; bottom: 8px; height: 56px; border-radius: 999px; background: linear-gradient(180deg, rgba(156, 107, 47, 0.74), rgba(98, 63, 33, 0.9)); box-shadow: inset 0 10px 18px rgba(255,255,255,0.12), 0 22px 34px rgba(82,52,24,0.16); }
    .podium-slot { position: relative; display: flex; align-items: end; justify-content: center; flex: 1; min-width: 0; animation: fadeRise 0.8s ease both; }
    .podium-slot.rank-1 { z-index: 5; margin-bottom: 34px; }
    .podium-slot.rank-2, .podium-slot.rank-3 { z-index: 4; margin-bottom: 22px; }
    .podium-slot.rank-4, .podium-slot.rank-5 { z-index: 3; margin-bottom: 8px; }
    .podium-slot.rank-6, .podium-slot.rank-7 { z-index: 2; margin-bottom: 0; }
    .podium-card { width: min(100%, clamp(112px, calc(900px / var(--podium-count, 5)), 180px)); display: flex; flex-direction: column; align-items: center; gap: 12px; text-align: center; transition: transform 0.24s ease, filter 0.24s ease; }
    .podium-card:hover { transform: translateY(-6px) scale(1.01); filter: drop-shadow(0 16px 20px rgba(111,80,43,0.16)); }
    .crown-mark { font-size: clamp(1.8rem, 3vw, 2.6rem); color: var(--gold-main); text-shadow: 0 0 12px rgba(159, 107, 31, 0.22); animation: crownPulse 3.6s ease-in-out infinite; }
    .podium-meta { display: grid; gap: 5px; min-height: 112px; align-content: end; }
    .podium-label { font-size: 0.82rem; letter-spacing: 0.18em; text-transform: uppercase; color: var(--gold-bright); text-shadow: 0 0 10px rgba(255, 217, 120, 0.12); }
    .podium-name { font-family: "Cormorant Garamond", serif; font-size: clamp(1.3rem, 1.8vw, 1.8rem); font-weight: 700; line-height: 1.02; color: #4b2c13; text-shadow: 0 0 10px rgba(255, 217, 120, 0.1); }
    .podium-score { font-size: 0.92rem; color: var(--text-muted); letter-spacing: 0.06em; }
    .podium-chairman { display: inline-flex; align-items: center; justify-content: center; padding: 5px 10px; border-radius: 999px; border: 1px solid rgba(159, 107, 31, 0.28); background: rgba(211, 177, 124, 0.42); color: #5a381a; font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase; }
    .podium-base { width: 100%; position: relative; border-radius: 26px 26px 14px 14px; background:
      linear-gradient(180deg, rgba(138, 94, 46, 0.96), rgba(88, 56, 29, 0.99)),
      linear-gradient(90deg, rgba(255,255,255,0.16), transparent 28%, rgba(255,255,255,0.08) 50%, transparent 74%, rgba(255,255,255,0.14)); border: 1px solid rgba(120, 76, 30, 0.22); box-shadow: inset 0 10px 26px rgba(255,255,255,0.08), inset 0 -20px 26px rgba(56, 33, 15, 0.24), 0 18px 28px rgba(82, 52, 24, 0.18); overflow: hidden; }
    .podium-base::before { content: ""; position: absolute; inset: 0; background:
      radial-gradient(circle at 50% 12%, rgba(255,255,255,0.08), transparent 32%),
      linear-gradient(90deg, rgba(255,255,255,0.05) 0%, transparent 18%, rgba(255,255,255,0.02) 42%, transparent 65%, rgba(255,255,255,0.04) 100%); opacity: 0.75; }
    .podium-top-glow { position: absolute; top: 10px; left: 12%; right: 12%; height: 10px; border-radius: 999px; background: linear-gradient(90deg, transparent, rgba(242, 213, 138, 0.85), transparent); box-shadow: 0 0 12px rgba(184, 134, 47, 0.18); }
    .podium-rank-badge { position: absolute; top: 18px; right: 16px; width: 36px; height: 36px; display: grid; place-items: center; border-radius: 50%; border: 1px solid rgba(244, 229, 207, 0.72); background: rgba(244, 229, 207, 0.9); color: #5a381a; font-weight: 700; box-shadow: 0 0 14px rgba(120, 76, 30, 0.12); }
    .podium-base.rank-1 { height: 255px; }
    .podium-base.rank-2, .podium-base.rank-3 { height: 205px; }
    .podium-base.rank-4, .podium-base.rank-5 { height: 150px; }
    .podium-base.rank-6, .podium-base.rank-7 { height: 120px; }
    .special-awards-card { align-self: end; position: relative; padding: 24px 22px; border: 1px solid rgba(120, 76, 30, 0.28); border-radius: 28px; background: linear-gradient(180deg, rgba(235, 216, 188, 0.98), rgba(202, 168, 126, 0.97)); box-shadow: inset 0 0 0 1px rgba(255,255,255,0.16), 0 26px 34px rgba(82, 52, 24, 0.14); animation: fadeRise 1s ease both; }
    .special-awards-card::before { content: ""; position: absolute; inset: 10px; border: 1px solid rgba(120, 76, 30, 0.14); border-radius: 20px; pointer-events: none; }
    .special-awards-card h3 { margin: 0 0 14px; text-align: center; font-family: "Cormorant Garamond", serif; font-size: 2rem; color: #6c4314; text-shadow: 0 0 8px rgba(255, 217, 120, 0.08); }
    .special-awards-card ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
    .special-awards-card li { position: relative; padding-left: 18px; color: var(--text-main); font-family: "Cormorant Garamond", serif; font-size: 1.18rem; }
    .special-awards-card li::before { content: "•"; position: absolute; left: 0; color: var(--gold-bright); }
    .table { --bs-table-bg: transparent; --bs-table-striped-bg: rgba(188, 133, 58, 0.12); --bs-table-hover-bg: rgba(188, 133, 58, 0.2); --bs-table-color: var(--text-main); margin-bottom: 0; }
    .table thead th { background: rgba(188, 133, 58, 0.42); color: #4b2c13; border: 0; white-space: nowrap; vertical-align: middle; font-size: 0.92rem; text-transform: uppercase; letter-spacing: 0.05em; }
    .table td { border-color: rgba(184, 134, 47, 0.08); font-size: 1rem; }
    .table tbody tr { transition: background 0.18s ease, transform 0.18s ease; }
    .table tbody tr:hover { background: rgba(242, 213, 122, 0.08); }
    .rank-top-1 { background: linear-gradient(90deg, rgba(188, 133, 58, 0.52), rgba(188, 133, 58, 0.16)) !important; }
    .rank-top-2 { background: linear-gradient(90deg, rgba(241, 226, 205, 0.7), rgba(241, 226, 205, 0.24)) !important; }
    .rank-top-3 { background: linear-gradient(90deg, rgba(159, 107, 31, 0.3), rgba(159, 107, 31, 0.1)) !important; }
    .status-banner { border: 1px solid rgba(120, 76, 30, 0.18); background: linear-gradient(135deg, rgba(201, 155, 73, 0.34), rgba(235, 216, 188, 0.94)); border-radius: 22px; padding: 20px 22px; margin-bottom: 0; color: var(--text-main); font-size: 1.02rem; }
    .status-banner strong { display: block; font-size: 1.2rem; color: #2a180c; margin-bottom: 4px; }
    .btn-outline-light { border-color: rgba(120, 76, 30, 0.42); color: #5a381a; background: rgba(241, 226, 205, 0.76); }
    .btn-outline-light:hover { background: rgba(188, 133, 58, 0.34); border-color: var(--gold-main); color: #2f1b0d; }
    .award-section-card { padding: 22px; }
    .award-section-card h3 { margin: 0 0 14px; font-family: "Cormorant Garamond", serif; font-size: 2rem; color: #6c4314; text-shadow: 0 0 8px rgba(255, 217, 120, 0.08); }
    .award-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
    .award-item { border: 1px solid rgba(120, 76, 30, 0.14); border-radius: 18px; padding: 16px 18px; background: rgba(239, 223, 201, 0.88); }
    .results-panel-title { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 22px 24px 0; }
    .results-panel-title h3 { margin: 0; font-size: 1.15rem; color: var(--gold-bright); text-transform: uppercase; letter-spacing: 0.08em; text-shadow: 0 0 8px rgba(255, 217, 120, 0.12); }
    .results-panel-title .muted-text { font-size: 0.95rem; }
    .table-wrap-emphasis { padding: 0 16px 16px; }
    .chairman-inline-note { display: inline-flex; align-items: center; margin-top: 6px; padding: 4px 9px; border-radius: 999px; background: rgba(211, 177, 124, 0.4); border: 1px solid rgba(120, 76, 30, 0.22); color: #5a381a; font-size: 0.74rem; letter-spacing: 0.08em; text-transform: uppercase; }
    .fade-in { animation: fadeRise 0.9s ease both; }
    @keyframes fadeRise { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes beamDrift { 0% { opacity: 0.72; transform: translateY(0) rotate(var(--beam-rotate, 0deg)); } 50% { opacity: 1; } 100% { opacity: 0.78; transform: translateY(3px) rotate(calc(var(--beam-rotate, 0deg) * 1.04)); } }
    @keyframes glowBeam { from { opacity: 0.42; } to { opacity: 0.66; } }
    @keyframes crownPulse { 0%, 100% { text-shadow: 0 0 18px rgba(212, 175, 55, 0.44), 0 0 34px rgba(212, 175, 55, 0.22); transform: translateY(0); } 50% { text-shadow: 0 0 24px rgba(255, 230, 157, 0.62), 0 0 42px rgba(212, 175, 55, 0.28); transform: translateY(-2px); } }
    @media (max-width: 1100px) { .stage-layout { grid-template-columns: 1fr; } .special-awards-card { max-width: 420px; width: 100%; justify-self: end; } }
    @media (max-width: 991px) { .layout-grid { grid-template-columns: 1fr; } .panel-card { position: static; order: 2; } .results-stage { order: 1; } .results-header { padding: 28px 24px; } .results-header::before, .results-header::after { display: none; } .podium-stage { min-height: auto; gap: 10px; overflow-x: auto; justify-content: flex-start; padding-bottom: 18px; } .podium-slot { min-width: 140px; } .podium-base.rank-1 { height: 220px; } .podium-base.rank-2, .podium-base.rank-3 { height: 190px; } .podium-base.rank-4, .podium-base.rank-5 { height: 140px; } .podium-base.rank-6, .podium-base.rank-7 { height: 118px; } }
    @media (max-width: 680px) { .results-shell { padding-inline: 12px; } .stage-scene { padding: 24px 16px 20px; } .stage-headline .script-title { font-size: 3.1rem; } .stage-layout { gap: 16px; } .special-awards-card { justify-self: stretch; } .results-panel-title { flex-direction: column; align-items: flex-start; } }
  </style>
</head>
<body>
  <div class="results-shell">
    <div class="results-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
      <div>
        <div class="results-hero-note">Official Public Rankings</div>
        <h1 class="mb-0">Pageant Results</h1>
        <span class="results-header-subtitle">Champion</span>
        <p class="results-header-copy mb-0 mt-3">A stage-inspired results experience with luxury lighting, podium winners, and a clear spotlight on the official placements.</p>
      </div>
      <a class="btn btn-outline-light" href="../index.html">Back to Homepage</a>
    </div>

    <div class="layout-grid">
      <main class="results-stage">
        <div id="publicationBanner" class="status-banner">Select a published pageant to view the official final rankings.</div>
        <div id="resultsContent" class="sheet-card"><div class="card-body py-5 text-center muted-text">Choose a pageant from the list to load the published final rankings.</div></div>
      </main>

      <aside class="panel-card">
        <h2 class="h4 mb-2">Available Pageants</h2>
        <p class="muted-text mb-0">Browse published events here, then focus on the highlighted result panel.</p>
        <div class="search-box"><input type="search" id="pageantSearch" placeholder="Search pageant name, place, or date"></div>
        <div id="pageantList" class="pageant-list"><div class="text-center muted-text py-4">Loading published pageants...</div></div>
        <div id="pageantPager" class="pager" style="display:none;">
          <div id="pageantPagerInfo" class="pager-info"></div>
          <div class="pager-actions">
            <button type="button" id="pageantPrevBtn" class="pager-btn">Previous</button>
            <button type="button" id="pageantNextBtn" class="pager-btn">Next</button>
          </div>
        </div>
      </aside>
    </div>
  </div>

  <script>
    const params = new URLSearchParams(window.location.search);
    let selectedPageantId = parseInt(params.get('pageant_id') || '0', 10) || 0;
    let allPageants = [];
    let visiblePageants = [];
    let currentPageantPage = 1;
    let currentResultPage = 1;
    let latestResultsData = null;
    const PAGEANTS_PER_PAGE = 1;
    const RESULTS_PER_PAGE = 1;
    function formatTimestamp(value) { if (!value) return 'waiting...'; const date = new Date(value.replace(' ', 'T')); return isNaN(date.getTime()) ? value : date.toLocaleString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', year: 'numeric', month: 'short', day: 'numeric' }); }
    function formatScore(value) { return value === null || value === undefined ? '-' : Number(value).toFixed(2); }
    function getRankClass(rank) { if (rank === 1) return 'rank-top-1'; if (rank === 2) return 'rank-top-2'; if (rank === 3) return 'rank-top-3'; return ''; }

    function clampPage(page, totalPages) {
      if (totalPages <= 0) return 1;
      return Math.min(Math.max(page, 1), totalPages);
    }

    function renderPageantPager(totalItems) {
      const pager = document.getElementById('pageantPager');
      const info = document.getElementById('pageantPagerInfo');
      const prevBtn = document.getElementById('pageantPrevBtn');
      const nextBtn = document.getElementById('pageantNextBtn');

      if (!totalItems) {
        pager.style.display = 'none';
        return;
      }

      const totalPages = Math.max(1, Math.ceil(totalItems / PAGEANTS_PER_PAGE));
      currentPageantPage = clampPage(currentPageantPage, totalPages);
      pager.style.display = 'flex';
      info.textContent = `Pageant ${currentPageantPage} of ${totalPages}`;
      prevBtn.disabled = currentPageantPage <= 1;
      nextBtn.disabled = currentPageantPage >= totalPages;
    }

    function renderPageantList(pageants) {
      const list = document.getElementById('pageantList');
      visiblePageants = Array.isArray(pageants) ? pageants : [];
      if (!visiblePageants.length) {
        list.innerHTML = '<div class="text-center muted-text py-4">No published pageants yet.</div>';
        renderPageantPager(0);
        return;
      }

      const totalPages = Math.max(1, Math.ceil(visiblePageants.length / PAGEANTS_PER_PAGE));
      currentPageantPage = clampPage(currentPageantPage, totalPages);
      const start = (currentPageantPage - 1) * PAGEANTS_PER_PAGE;
      const pageItems = visiblePageants.slice(start, start + PAGEANTS_PER_PAGE);

      if (!selectedPageantId) selectedPageantId = pageItems[0].id;
      list.innerHTML = pageItems.map(pageant => `<a class="pageant-item ${pageant.id === selectedPageantId ? 'active' : ''}" href="?pageant_id=${pageant.id}"><div class="fw-semibold">${pageant.title}</div><div class="small muted-text">${pageant.location}</div><div class="small muted-text">${pageant.event_date} ${pageant.event_time || ''}</div><div class="small muted-text">Published: ${formatTimestamp(pageant.published_at)}</div></a>`).join('');
      renderPageantPager(visiblePageants.length);
    }

    function filterPageants(query) {
      const keyword = (query || '').trim().toLowerCase();
      currentPageantPage = 1;
      if (!keyword) { renderPageantList(allPageants); return; }
      const filtered = allPageants.filter(pageant => [pageant.title, pageant.location, pageant.event_date, pageant.event_time].join(' ').toLowerCase().includes(keyword));
      const list = document.getElementById('pageantList');
      if (!filtered.length) {
        list.innerHTML = '<div class="text-center muted-text py-4">No published pageants match your search.</div>';
        renderPageantPager(0);
        return;
      }
      renderPageantList(filtered.slice(0, 1));
    }

    function renderAwardsSection(awards) {
      if (!Array.isArray(awards) || awards.length === 0) return '';
      const items = awards.map(award => {
        const winnerNames = award.winners.map(winner => `#${winner.contestant_number} - ${winner.contestant_name}`).join(', ');
        return `<li class="award-item"><div class="fw-semibold">${award.award_name}</div><div class="section-note mb-1">${award.round_name}</div><div>${winnerNames}</div><div class="section-note">${award.is_tie ? 'Tie winner(s)' : 'Winner'} • Score: ${formatScore(award.score)}</div></li>`;
      }).join('');
      return `<section class="sheet-card award-section-card fade-in"><h3>Detailed Special Awards</h3><ul class="award-list">${items}</ul></section>`;
    }

    function getPlacementLabel(rank) {
      if (rank === 1) return 'Winner';
      if (rank === 2) return '1st Runner-Up';
      if (rank === 3) return '2nd Runner-Up';
      if (rank === 4) return '3rd Runner-Up';
      if (rank === 5) return '4th Runner-Up';
      return `Rank ${rank}`;
    }

    function getPodiumDisplayOrder(count) {
      const leftSide = [];
      const rightSide = [];
      for (let rank = 2; rank <= count; rank += 1) {
        if (rank % 2 === 0) {
          leftSide.unshift(rank);
        } else {
          rightSide.push(rank);
        }
      }
      return [...leftSide, 1, ...rightSide];
    }

    function getTopPlacements(masterSheet) {
      const rankedRows = masterSheet
        .filter(row => row && Number.isFinite(Number(row.rank)) && Number(row.rank) >= 1 && Number(row.rank) <= 7)
        .sort((a, b) => Number(a.rank) - Number(b.rank));

      if (!rankedRows.length) return [];

      const topCount = Math.min(Math.max(...rankedRows.map(row => Number(row.rank))), 7);
      const topByRank = new Map(rankedRows.slice(0, topCount).map(row => [Number(row.rank), row]));

      return getPodiumDisplayOrder(topCount)
        .map(rank => topByRank.get(rank))
        .filter(Boolean)
        .map(row => ({ ...row, placementLabel: getPlacementLabel(Number(row.rank)), is_empty: false }));
    }

    function renderStageSection(masterSheet, awards) {
      const podiums = getTopPlacements(masterSheet);
      const podiumCount = Math.max(podiums.length, 1);
      const podiumMarkup = podiums.map((row, index) => `
        <div class="podium-slot rank-${row.rank}" style="animation-delay:${index * 0.08}s;">
          <article class="podium-card">
            <div class="crown-mark">&#9819;</div>
            <div class="podium-meta">
              <div class="podium-label">${row.placementLabel}</div>
              <div class="podium-name">${row.contestant_name}</div>
              <div class="podium-score">${row.grand_total === null || row.grand_total === undefined ? 'Awaiting final total' : `Score ${formatScore(row.grand_total)}`}</div>
              ${row.chairman_selected ? '<div class="podium-chairman">Selected by the chairman</div>' : ''}
            </div>
            <div class="podium-base rank-${row.rank}">
              <div class="podium-top-glow"></div>
              <div class="podium-rank-badge">${row.rank}</div>
            </div>
          </article>
        </div>
      `).join('');

      const awardItems = Array.isArray(awards) && awards.length
        ? awards.slice(0, 6).map(award => `<li>${award.award_name}</li>`).join('')
        : '<li>Best in Evening Gown</li><li>Best in Talent</li><li>Best in Photogenic</li>';

      return `
        <section class="sheet-card stage-scene fade-in">
          <div class="spotlight-beams">
            <div class="spotlight-beam beam-1" style="--beam-rotate:10deg;"></div>
            <div class="spotlight-beam beam-2" style="--beam-rotate:4deg;"></div>
            <div class="spotlight-beam beam-3" style="--beam-rotate:0deg;"></div>
            <div class="spotlight-beam beam-4" style="--beam-rotate:-4deg;"></div>
            <div class="spotlight-beam beam-5" style="--beam-rotate:-10deg;"></div>
          </div>
          <div class="stage-headline">
            <span class="script-title">Pageant Results</span>
            <span class="stage-subtitle">Champion</span>
          </div>
          <div class="stage-layout">
            <div class="podium-stage" style="--podium-count:${podiumCount};">${podiumMarkup}</div>
            <aside class="special-awards-card">
              <h3>Special Awards</h3>
              <ul>${awardItems}</ul>
            </aside>
          </div>
        </section>
      `;
    }

    function renderMasterSection(rounds, masterSheet) {
      const roundHeaders = rounds.map(round => `<th>Round ${round.round_order} Total</th>`).join('');
      const totalPages = Math.max(1, Math.ceil(masterSheet.length / RESULTS_PER_PAGE));
      currentResultPage = clampPage(currentResultPage, totalPages);
      const start = (currentResultPage - 1) * RESULTS_PER_PAGE;
      const pageRows = masterSheet.slice(start, start + RESULTS_PER_PAGE);
      const rows = pageRows.length > 0 ? pageRows.map(row => { const roundCells = rounds.map(round => `<td>${formatScore(row.round_totals[round.id] ?? 0)}</td>`).join(''); return `<tr class="${getRankClass(row.rank)}"><td><strong>${row.rank}</strong></td><td>#${row.contestant_number} - ${row.contestant_name}${row.chairman_selected ? '<div class="chairman-inline-note">Selected by the chairman</div>' : ''}</td>${roundCells}<td><strong>${formatScore(row.grand_total)}</strong></td></tr>`; }).join('') : '<tr><td colspan="99" class="text-center py-4">No published final standings available yet.</td></tr>';
      const prevDisabled = currentResultPage <= 1 ? 'disabled' : '';
      const nextDisabled = currentResultPage >= totalPages ? 'disabled' : '';
      return `<div class="card sheet-card"><div class="results-panel-title"><h3>Final Published Rankings</h3><div class="muted-text">Top 3 contestants are highlighted for quick viewing.</div></div><div class="card-header"><div class="d-flex flex-column flex-lg-row justify-content-between gap-2 align-items-lg-center"><div><h2 class="h4 mb-1">Official Placement Board</h2><div class="section-note">Official placements are based on the final round only. Earlier rounds only decide who advances.</div></div><div class="section-note">Showing one published result at a time.</div></div></div><div class="card-body p-0"><div class="table-wrap-emphasis"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Rank</th><th>Contestant</th>${roundHeaders}<th>Final Round Score</th></tr></thead><tbody>${rows}</tbody></table></div></div><div class="pager px-3 py-3"><div class="pager-info">Result ${currentResultPage} of ${totalPages}</div><div class="pager-actions"><button type="button" class="pager-btn" data-result-page="prev" ${prevDisabled}>Previous</button><button type="button" class="pager-btn" data-result-page="next" ${nextDisabled}>Next</button></div></div></div></div>`;
    }

    function renderResults(data) {
      const container = document.getElementById('resultsContent');
      const rounds = Array.isArray(data.rounds) ? data.rounds : [];
      const masterSheet = Array.isArray(data.master_sheet) ? data.master_sheet : [];
      const awards = Array.isArray(data.criteria_awards) ? data.criteria_awards : [];
      latestResultsData = data;
      if (rounds.length === 0 || masterSheet.length === 0) { container.innerHTML = '<div class="card-body py-5 text-center muted-text">No published final rankings are available for this pageant yet.</div>'; return; }
      container.className = '';
      container.innerHTML = `${renderStageSection(masterSheet, awards)}${renderAwardsSection(awards)}${renderMasterSection(rounds, masterSheet)}`;
    }

    async function loadPublishedPageants() {
      const res = await fetch('../backend/get_published_pageants.php', { cache: 'no-store' });
      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Failed to load published pageants.');
      const pageants = Array.isArray(data.pageants) ? data.pageants : [];
      allPageants = pageants;
      renderPageantList(pageants);
      return pageants;
    }

    async function loadPublishedResults(pageantId) {
      const banner = document.getElementById('publicationBanner');
      const container = document.getElementById('resultsContent');
      currentResultPage = 1;
      banner.textContent = 'Loading published final rankings...';
      container.className = 'sheet-card';
      container.innerHTML = '<div class="card-body py-5 text-center muted-text">Loading published final rankings...</div>';
      const res = await fetch(`../backend/get_public_results.php?pageant_id=${pageantId}`, { cache: 'no-store' });
      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Failed to load published results.');
      banner.innerHTML = `<strong>${data.pageant.title}</strong><br>Published: ${formatTimestamp(data.publication?.published_at || null)}<br>${data.pageant.location} | ${data.pageant.event_date} ${data.pageant.event_time || ''}`;
      renderResults(data);
    }

    document.addEventListener('DOMContentLoaded', async () => {
      document.getElementById('pageantSearch')?.addEventListener('input', event => filterPageants(event.target.value));
      document.getElementById('pageantPrevBtn')?.addEventListener('click', () => {
        currentPageantPage -= 1;
        renderPageantList(visiblePageants);
      });
      document.getElementById('pageantNextBtn')?.addEventListener('click', () => {
        currentPageantPage += 1;
        renderPageantList(visiblePageants);
      });
      document.getElementById('resultsContent')?.addEventListener('click', event => {
        const button = event.target.closest('[data-result-page]');
        if (!button || !latestResultsData) return;
        currentResultPage += button.getAttribute('data-result-page') === 'next' ? 1 : -1;
        renderResults(latestResultsData);
      });
      try {
        const pageants = await loadPublishedPageants();
        if (!pageants.length) return;
        if (!selectedPageantId) { selectedPageantId = pageants[0].id; window.history.replaceState({}, '', `?pageant_id=${selectedPageantId}`); renderPageantList(pageants); }
        await loadPublishedResults(selectedPageantId);
      } catch (error) {
        console.error(error);
        document.getElementById('publicationBanner').textContent = error.message || 'Failed to load published pageants.';
        document.getElementById('resultsContent').className = 'sheet-card';
        document.getElementById('resultsContent').innerHTML = `<div class="card-body py-5 text-center text-danger">${error.message || 'Failed to load published results.'}</div>`;
      }
    });
  </script>
</body>
</html>
