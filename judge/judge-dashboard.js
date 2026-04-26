/* judge-dashboard.js — Mobile-first UX layer
   - Sidebar toggle with backdrop
   - Scroll-fade topbar subtitle (mobile only)
   - Swipe navigation for score cards
   - Score input validation
   - Contestant card loader
*/

(() => {
  'use strict';

  /* ── Sidebar toggle ─────────────────────────────────── */
  function initSidebar() {
    const sidebar = document.querySelector('[data-judge-sidebar]');
    const toggleBtns = document.querySelectorAll('[data-judge-sidebar-toggle]');
    if (!sidebar) return;

    // Create backdrop if not present
    let backdrop = document.querySelector('.judge-sidebar-backdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.className = 'judge-sidebar-backdrop';
      document.body.appendChild(backdrop);
    }

    function openSidebar() {
      sidebar.classList.add('show');
      backdrop.classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
      sidebar.classList.remove('show');
      backdrop.classList.remove('show');
      document.body.style.overflow = '';
    }

    toggleBtns.forEach(btn => btn.addEventListener('click', () => {
      sidebar.classList.contains('show') ? closeSidebar() : openSidebar();
    }));

    backdrop.addEventListener('click', closeSidebar);

    // Close on ESC
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && sidebar.classList.contains('show')) {
        closeSidebar();
      }
    });

    // Close sidebar on nav link click (mobile navigation)
    sidebar.querySelectorAll('.judge-nav-link').forEach(link => {
      link.addEventListener('click', () => {
        if (window.innerWidth < 992) closeSidebar();
      });
    });
  }

  /* ── Scroll-fade topbar subtitle ────────────────────── */
  function initTopbarFade() {
    const subtitle = document.querySelector('.judge-topbar-subtitle');
    if (!subtitle) return;

    let isMobile = window.innerWidth < 768;
    let ticking = false;
    const SCROLL_THRESHOLD = 30;

    function onScroll() {
      if (!isMobile) return;
      if (!ticking) {
        requestAnimationFrame(() => {
          const scrolled = window.scrollY > SCROLL_THRESHOLD;
          document.body.classList.toggle('topbar-collapsed', scrolled);
          ticking = false;
        });
        ticking = true;
      }
    }

    function onResize() {
      isMobile = window.innerWidth < 768;
      if (!isMobile) {
        // Always show subtitle on desktop
        document.body.classList.remove('topbar-collapsed');
      }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onResize, { passive: true });
    onResize();
  }

  /* ── Swipe / slide navigation ───────────────────────── */
  function initSwipeSlider() {
    const track = document.getElementById('contestantSwipeTrack');
    const counter = document.getElementById('swipeCounter');
    const prevBtn = document.getElementById('prevContestantBtn');
    const nextBtn = document.getElementById('nextContestantBtn');
    if (!track || !counter || !prevBtn || !nextBtn) return;

    const slides = Array.from(track.querySelectorAll('.swipe-slide'));
    if (slides.length === 0) return;

    let currentIndex = 0;

    function updateControls() {
      counter.textContent = `Contestant ${currentIndex + 1} of ${slides.length}`;
      prevBtn.disabled = currentIndex <= 0;
      nextBtn.disabled = currentIndex >= slides.length - 1;
    }

    function goToSlide(index) {
      const bounded = Math.max(0, Math.min(index, slides.length - 1));
      currentIndex = bounded;
      slides[currentIndex].scrollIntoView({ behavior: 'smooth', inline: 'start', block: 'nearest' });
      updateControls();
    }

    prevBtn.addEventListener('click', () => {
      if (currentIndex > 0) goToSlide(currentIndex - 1);
    });

    nextBtn.addEventListener('click', () => {
      if (currentIndex < slides.length - 1) goToSlide(currentIndex + 1);
    });

    track.addEventListener('scroll', () => {
      const trackLeft = track.getBoundingClientRect().left;
      let nearest = 0;
      let nearestDist = Infinity;
      slides.forEach((slide, i) => {
        const dist = Math.abs(slide.getBoundingClientRect().left - trackLeft);
        if (dist < nearestDist) { nearestDist = dist; nearest = i; }
      });
      if (nearest !== currentIndex) {
        currentIndex = nearest;
        updateControls();
      }
    }, { passive: true });

    updateControls();
  }

  /* ── Score input validation ─────────────────────────── */
  function isAllowedScoreDraft(raw) {
    return /^$|^(10(?:\.\d{0,2})?|[1-9](?:\.\d{0,2})?)$/.test(raw);
  }

  function normalizeScoreInput(input, { finalize = false } = {}) {
    if (!input || input.disabled) return true;
    const raw = input.value.trim();
    if (raw === '') return !finalize;
    if (!isAllowedScoreDraft(raw)) return false;
    if (!finalize) return true;
    const num = Number(raw);
    if (!Number.isFinite(num) || num < 1 || num > 10) return false;
    input.value = String(Number(num.toFixed(2)));
    return true;
  }

  function initScoreInputs() {
    const inputs = document.querySelectorAll('.judge-score-input');
    inputs.forEach(input => {
      input.dataset.lastValidValue = input.value.trim();

      input.addEventListener('input', () => {
        const raw = input.value.trim();
        if (isAllowedScoreDraft(raw)) {
          input.dataset.lastValidValue = raw;
        } else {
          input.value = input.dataset.lastValidValue || '';
        }
      });

      input.addEventListener('blur', () => {
        if (!normalizeScoreInput(input, { finalize: true })) {
          input.value = input.dataset.lastValidValue || '';
          normalizeScoreInput(input, { finalize: true });
        }
        input.dataset.lastValidValue = input.value.trim();
      });
    });

    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', e => {
        const formInputs = Array.from(form.querySelectorAll('.judge-score-input'));
        const hasInvalid = formInputs.some(input => {
          const valid = normalizeScoreInput(input, { finalize: true });
          input.dataset.lastValidValue = input.value.trim();
          return !valid;
        });
        if (hasInvalid) {
          e.preventDefault();
          alert('Scores must be decimal values from 1 to 10 only.');
        }
      });
    });
  }

  /* ── Contestant cards (dashboard.php) ───────────────── */
  async function loadContestants() {
    const cards = document.getElementById('contestantCards');
    const progressText = document.getElementById('progressText');
    const progressBar = document.getElementById('progressBar');
    if (!cards) return;

    try {
      const res = await fetch('get-contestants.php', { cache: 'no-store' });
      const data = await res.json();

      if (!data.success) throw new Error(data.message || 'Failed to load contestants.');

      if (!data.contestants || data.contestants.length === 0) {
        cards.innerHTML = '<div class="col-12"><div class="judge-empty">No contestants assigned to this pageant.</div></div>';
        if (progressText) progressText.textContent = '0 / 0 contestants scored';
        if (progressBar) progressBar.style.width = '0%';
        return;
      }

      cards.innerHTML = data.contestants.map(item => `
        <div class="col-12 col-sm-6 col-lg-4">
          <div class="judge-item" style="flex-direction:column;gap:10px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
              <div>
                <div class="judge-item-meta" style="margin-bottom:3px;">Contestant #${item.number}</div>
                <h3 class="judge-item-title" style="font-size:0.95rem;">${item.name}</h3>
                <div class="judge-item-meta">${item.location || 'Location not available'}</div>
              </div>
              <span class="judge-status-pill ${item.status === 'Scored' ? 'status-completed' : 'status-waiting'}">${item.status}</span>
            </div>
            <a class="btn judge-btn w-100" href="contestant-profile.php?contestant_id=${item.id}">See Info</a>
          </div>
        </div>
      `).join('');

      const scored = Number(data.progress?.scored || 0);
      const total = Number(data.progress?.total || 0);
      const pct = total > 0 ? (scored / total) * 100 : 0;

      if (progressText) progressText.textContent = `${scored} / ${total} contestants scored`;
      if (progressBar) {
        progressBar.style.width = `${pct}%`;
        progressBar.setAttribute('aria-valuenow', pct.toFixed(0));
      }
    } catch (err) {
      console.error(err);
      if (cards) cards.innerHTML = `<div class="col-12"><div class="judge-empty" style="color:var(--judge-danger)">${err.message || 'Failed to load contestants.'}</div></div>`;
    }
  }

  /* ── Bottom nav active state ────────────────────────── */
  function initBottomNav() {
    const currentPath = window.location.pathname.split('/').pop().split('?')[0];
    document.querySelectorAll('.judge-bottom-nav-item').forEach(item => {
      const href = item.getAttribute('href') || '';
      const itemPath = href.split('/').pop().split('?')[0];
      if (itemPath && itemPath === currentPath) {
        item.classList.add('active');
      }
    });
  }

  /* ── Boot ───────────────────────────────────────────── */
  document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initTopbarFade();
    initSwipeSlider();
    initScoreInputs();
    loadContestants();
    initBottomNav();
  });
})();