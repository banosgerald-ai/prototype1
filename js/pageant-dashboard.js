// ─── Element refs ────────────────────────────────────────────────────────────
const pageantId           = document.body.dataset.pageantId;
const startJudgingBtn     = document.getElementById('startJudgingBtn');
const viewResultsBtn      = document.getElementById('viewResultsBtn');
const finishPageantBtn    = document.getElementById('finishPageantBtn');
const publishResultsBtn   = document.getElementById('publishResultsBtn');
const generateCertificatesBtn = document.getElementById('generateCertificatesBtn');
const judgingStatusText   = document.getElementById('judgingStatusText');
const roundCompletionNotice = document.getElementById('roundCompletionNotice');
const setupStatusText     = document.getElementById('setupStatusText');
const publicationStatusText = document.getElementById('publicationStatusText');
const manageContestantsBtn  = document.getElementById('manageContestantsBtn');
const manageJudgesBtn       = document.getElementById('manageJudgesBtn');
const manageCriteriaBtn     = document.getElementById('manageCriteriaBtn');
const nextStepTitle       = document.getElementById('nextStepTitle');
const nextStepCopy        = document.getElementById('nextStepCopy');
const pageantHeroName     = document.getElementById('pageantHeroName');
const heroReadyStatus     = document.getElementById('heroReadyStatus');
const stepSetupCard       = document.getElementById('stepSetupCard');
const stepJudgingCard     = document.getElementById('stepJudgingCard');
const stepResultsCard     = document.getElementById('stepResultsCard');
const stepPublishCard     = document.getElementById('stepPublishCard');

// ─── State ────────────────────────────────────────────────────────────────────
let currentPageantStatus  = 'setup';
let currentSetupReady     = false;
let currentCompletion     = false;
let currentPublication    = { is_published: false, published_at: null };
let currentJudging        = null;
let dashboardRefreshHandle = null;

// ─── Toast notification system ────────────────────────────────────────────────
const toastQueue = [];
let toastBusy    = false;

function showToast(message, type = 'info', duration = 4000) {
    toastQueue.push({ message, type, duration });
    if (!toastBusy) drainToastQueue();
}

function drainToastQueue() {
    if (!toastQueue.length) { toastBusy = false; return; }
    toastBusy = true;

    const { message, type, duration } = toastQueue.shift();

    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `pd-toast pd-toast-${type}`;
    toast.textContent = message;
    container.appendChild(toast);

    // Trigger enter animation
    requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('is-visible')));

    setTimeout(() => {
        toast.classList.remove('is-visible');
        toast.addEventListener('transitionend', () => {
            toast.remove();
            setTimeout(drainToastQueue, 120);
        }, { once: true });
    }, duration);
}

// ─── Helpers ──────────────────────────────────────────────────────────────────
function isSetupReady(counts) {
    return counts.contestants > 0 && counts.judges > 0 && counts.rounds > 0 && counts.criteria > 0;
}

function isCompletedStatus(status) {
    return status === 'completed' || status === 'finished';
}

function setStatusTone(element, tone) {
    if (!element) return;
    element.classList.remove('is-success', 'is-danger');
    if (tone) element.classList.add(tone);
}

function setCardState(element, state) {
    if (!element) return;
    element.classList.remove('is-active', 'is-complete', 'is-locked');
    if (state) element.classList.add(state);
}

function setJudgingBtnStyle(variant) {
    // variant: 'success' | 'danger' | 'default'
    startJudgingBtn.classList.remove(
        'dashboard-btn-success', 'dashboard-btn-danger', 'dashboard-btn-secondary'
    );
    startJudgingBtn.classList.add(
        variant === 'danger'  ? 'dashboard-btn-danger'    :
        variant === 'success' ? 'dashboard-btn-success'   :
        'dashboard-btn-secondary'
    );
}

// ─── Overview cards ───────────────────────────────────────────────────────────
function updateOverviewCards(status, setupReady, completionReady, publication) {
    setCardState(stepSetupCard, setupReady ? 'is-complete' : 'is-active');

    if (!setupReady) {
        setCardState(stepJudgingCard, 'is-locked');
        setCardState(stepResultsCard,  'is-locked');
        setCardState(stepPublishCard,  'is-locked');
        return;
    }

    if (status === 'judging') {
        setCardState(stepJudgingCard, 'is-active');
        setCardState(stepResultsCard, completionReady ? 'is-active' : '');
    } else if (status === 'setup') {
        setCardState(stepJudgingCard, 'is-active');
    } else if (isCompletedStatus(status)) {
        setCardState(stepJudgingCard, 'is-complete');
        setCardState(stepResultsCard, 'is-complete');
        setCardState(stepPublishCard, publication?.is_published ? 'is-complete' : 'is-active');
    } else {
        setCardState(stepJudgingCard, completionReady ? 'is-complete' : 'is-active');
        setCardState(stepResultsCard, completionReady ? 'is-active' : '');
        setCardState(stepPublishCard, isCompletedStatus(status) ? 'is-active' : 'is-locked');
    }
}

// ─── Next step guidance ───────────────────────────────────────────────────────
function updateNextStep(status, setupReady, completionReady, publication, counts, judging) {
    if (!nextStepTitle || !nextStepCopy) return;

    const setHeroStatus = text => { if (heroReadyStatus) heroReadyStatus.textContent = text; };

    if (!setupReady) {
        const missing = ['contestants', 'judges', 'rounds', 'criteria']
            .filter(k => counts[k] === 0);
        nextStepTitle.textContent = 'Finish the setup first';
        nextStepCopy.textContent  = `Before judging can begin, add the missing setup items: ${missing.join(', ')}.`;
        setHeroStatus('Setup incomplete');
        return;
    }

    if (status === 'judging') {
        nextStepTitle.textContent = judging?.primary_label || 'Monitor judging progress';
        nextStepCopy.textContent  = 'Judges are currently scoring. Watch progress here, and open the results view once scoring is complete.';
        setHeroStatus('Judging in progress');
        return;
    }

    if (isCompletedStatus(status) && publication?.is_published) {
        nextStepTitle.textContent = 'Results are already published';
        nextStepCopy.textContent  = 'Your pageant is finished and public results are live. You can now generate certificates or review the final records.';
        setHeroStatus('Published');
        return;
    }

    if (isCompletedStatus(status)) {
        nextStepTitle.textContent = 'Publish the final results';
        nextStepCopy.textContent  = 'The pageant is complete. Publish the public results when you are ready to share them.';
        setHeroStatus('Finished');
        return;
    }

    if (completionReady) {
        nextStepTitle.textContent = 'Finish the pageant';
        nextStepCopy.textContent  = 'Scoring appears complete. Review the results, then finish the pageant so you can publish and generate certificates.';
        setHeroStatus('Ready to finish');
        return;
    }

    nextStepTitle.textContent = 'Start judging when everyone is ready';
    nextStepCopy.textContent  = 'Setup is complete. Your next step is to start judging and monitor the event as scores come in.';
    setHeroStatus('Ready for judging');
}

// ─── Setup management ─────────────────────────────────────────────────────────
function setSetupManagementDisabled(disabled) {
    [manageContestantsBtn, manageJudgesBtn, manageCriteriaBtn].forEach(btn => {
        if (btn) btn.disabled = disabled;
    });
}

function applySetupState(status, setupReady) {
    if (!setupStatusText) return;

    if (isCompletedStatus(status)) {
        setupStatusText.textContent = 'Setup: locked — this pageant is already finished';
        setStatusTone(setupStatusText, 'is-danger');
        setSetupManagementDisabled(true);
        return;
    }

    setupStatusText.textContent = setupReady ? 'Setup: complete and editable' : 'Setup: incomplete';
    setStatusTone(setupStatusText, setupReady ? 'is-success' : null);
    setSetupManagementDisabled(false);
}

// ─── Round completion notice ──────────────────────────────────────────────────
function getRoundCompletionMessage(judging) {
    const currentRound   = judging?.current_round;
    const currentSummary = judging?.current_round_summary;

    if (!currentRound || !currentSummary?.is_complete) return null;

    if (judging?.all_rounds_complete) {
        return `Round ${currentRound.round_order} finished. All judges completed the final round. You can finish the pageant now.`;
    }

    if (judging?.next_round) {
        return `Round ${currentRound.round_order} finished. All judges completed scoring. Start round ${judging.next_round.round_order} when you are ready.`;
    }

    return `Round ${currentRound.round_order} finished. All judges completed scoring.`;
}

function updateRoundCompletionNotice(judging) {
    if (!roundCompletionNotice) return;

    const message = getRoundCompletionMessage(judging);
    if (!message) {
        roundCompletionNotice.hidden = true;
        roundCompletionNotice.textContent = '';
        return;
    }

    roundCompletionNotice.hidden = false;
    roundCompletionNotice.textContent = message;

    const roundOrder = judging?.current_round?.round_order;
    if (!roundOrder) return;

    const notificationKey = `pageant:${pageantId}:round-complete:${roundOrder}`;
    if (!sessionStorage.getItem(notificationKey)) {
        sessionStorage.setItem(notificationKey, '1');
        showToast(message, 'success', 6000);
    }
}

// ─── Judging status ───────────────────────────────────────────────────────────
function applyJudgingStatus(status, setupReady, completionReady, judging) {
    currentPageantStatus = status;
    currentSetupReady    = setupReady;
    currentCompletion    = completionReady;
    currentJudging       = judging || null;

    if (judgingStatusText) {
        if (isCompletedStatus(status)) {
            judgingStatusText.textContent = 'Status: completed';
            setStatusTone(judgingStatusText, 'is-success');
        } else if (judging?.status_text) {
            judgingStatusText.textContent = judging.status_text;
            setStatusTone(judgingStatusText, status === 'judging' ? 'is-success' : null);
        } else {
            judgingStatusText.textContent = `Status: ${status}`;
            setStatusTone(judgingStatusText, null);
        }
    }

    updateRoundCompletionNotice(judging);

    if (isCompletedStatus(status)) {
        startJudgingBtn.disabled     = true;
        startJudgingBtn.textContent  = 'Pageant Finished';
        setJudgingBtnStyle('default');
        viewResultsBtn.disabled  = false;
        finishPageantBtn.disabled = true;
        stopPolling(); // no need to keep refreshing once done
        return;
    }

    if (!setupReady) {
        startJudgingBtn.disabled    = true;
        startJudgingBtn.textContent = 'Complete Setup First';
        setJudgingBtnStyle('success');
        viewResultsBtn.disabled   = true;
        finishPageantBtn.disabled = true;
        return;
    }

    const canControlJudging = !!(judging && (judging.can_start || judging.can_stop));
    startJudgingBtn.disabled    = !canControlJudging;
    startJudgingBtn.textContent = judging?.primary_label || 'Start Judging';
    viewResultsBtn.disabled    = false;
    finishPageantBtn.disabled  = !completionReady;
    setJudgingBtnStyle(status === 'judging' ? 'danger' : 'success');
}

// ─── Publication ──────────────────────────────────────────────────────────────
function formatPublicationDate(value) {
    if (!value) return '';
    const date = new Date(value.replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
}

function applyPublicationState(status, publication) {
    currentPublication = publication || { is_published: false, published_at: null };

    if (!publicationStatusText || !publishResultsBtn) return;

    if (currentPublication.is_published) {
        const publishedAt = formatPublicationDate(currentPublication.published_at);
        publicationStatusText.textContent = publishedAt
            ? `Publication: final results published on ${publishedAt}`
            : 'Publication: final results published';
        setStatusTone(publicationStatusText, 'is-success');
        publishResultsBtn.disabled    = true;
        publishResultsBtn.textContent = 'Results Published';
        return;
    }

    if (!isCompletedStatus(status)) {
        publicationStatusText.textContent = 'Publication: finish the pageant first before publishing results';
        setStatusTone(publicationStatusText, null);
        publishResultsBtn.disabled    = true;
        publishResultsBtn.textContent = 'Publish Results';
        return;
    }

    publicationStatusText.textContent = 'Publication: ready to publish final results';
    setStatusTone(publicationStatusText, 'is-success');
    publishResultsBtn.disabled    = false;
    publishResultsBtn.textContent = 'Publish Results';
}

// ─── Skeleton loading ─────────────────────────────────────────────────────────
function showSkeleton() {
    const skeletonIds = [
        'pageantTitle', 'pageantDate', 'pageantTime', 'pageantLocation',
        'contestantCount', 'judgeCount', 'roundCount', 'criteriaCount'
    ];
    skeletonIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.add('is-skeleton');
    });
}

function hideSkeleton() {
    document.querySelectorAll('.is-skeleton').forEach(el => el.classList.remove('is-skeleton'));
}

// ─── API calls ────────────────────────────────────────────────────────────────
async function checkCompletionStatus() {
    try {
        const res  = await fetch(`../admin/check-scoring.php?pageant_id=${pageantId}`, { cache: 'no-store' });
        const data = await res.json();
        return data.success ? !!data.complete : false;
    } catch (err) {
        console.error('checkCompletionStatus:', err);
        return false;
    }
}

async function loadDashboard(isInitial = false) {
    if (isInitial) showSkeleton();

    try {
        const res  = await fetch(`../backend/get_pageant_dashboard.php?pageant_id=${pageantId}`, { cache: 'no-store' });
        const data = await res.json();

        if (!data.success) {
            showToast(data.message || 'Failed to load dashboard.', 'error');
            return;
        }

        const { pageant, counts, publication, judging } = data;
        const status = data.status || 'setup';

        document.getElementById('pageantTitle').textContent    = pageant.title;
        document.getElementById('pageantDate').textContent     = pageant.event_date;
        document.getElementById('pageantTime').textContent     = pageant.event_time;
        document.getElementById('pageantLocation').textContent = pageant.location;
        if (pageantHeroName) pageantHeroName.textContent = pageant.title;

        document.getElementById('contestantCount').textContent = counts.contestants;
        document.getElementById('judgeCount').textContent      = counts.judges;
        document.getElementById('roundCount').textContent      = counts.rounds;
        document.getElementById('criteriaCount').textContent   = counts.criteria;

        const setupReady      = isSetupReady(counts);
        const completionReady = setupReady ? await checkCompletionStatus() : false;

        applySetupState(status, setupReady);
        applyJudgingStatus(status, setupReady, completionReady, judging || null);
        applyPublicationState(status, publication || { is_published: false, published_at: null });
        updateOverviewCards(status, setupReady, completionReady, publication);
        updateNextStep(status, setupReady, completionReady, publication, counts, judging);

        const params = new URLSearchParams(window.location.search);
        if (params.get('setup') === 'done' && !sessionStorage.getItem(`pageant:${pageantId}:setup-done`)) {
            sessionStorage.setItem(`pageant:${pageantId}:setup-done`, '1');
            showToast('Setup finished. Your pageant dashboard is now ready.', 'success');
        }
    } catch (err) {
        console.error('loadDashboard:', err);
        if (isInitial) showToast('Failed to load pageant dashboard.', 'error');
    } finally {
        if (isInitial) hideSkeleton();
    }
}

// ─── Polling ──────────────────────────────────────────────────────────────────
function startPolling() {
    if (dashboardRefreshHandle) return;
    dashboardRefreshHandle = window.setInterval(() => {
        loadDashboard().catch(err => console.error('poll:', err));
    }, 5000);
}

function stopPolling() {
    if (dashboardRefreshHandle) {
        window.clearInterval(dashboardRefreshHandle);
        dashboardRefreshHandle = null;
    }
}

// ─── Navigation guards ────────────────────────────────────────────────────────
function guardSetupNav(btn, page) {
    if (btn?.disabled) {
        showToast('Setup management is locked because this pageant is already finished.', 'warning');
        return;
    }
    window.location.href = `${page}?pageant_id=${pageantId}&from=dashboard`;
}

function goContestants() { guardSetupNav(manageContestantsBtn, 'contestant-setup.html'); }
function goJudges()       { guardSetupNav(manageJudgesBtn,       'judges-setup.html'); }
function goCriteria()     { guardSetupNav(manageCriteriaBtn,     'criteria-setup.html'); }

// ─── Judging control ──────────────────────────────────────────────────────────
async function startJudging() {
    if (isCompletedStatus(currentPageantStatus)) {
        showToast('This pageant is already finished. Judging control is locked.', 'warning');
        return;
    }

    if (startJudgingBtn.disabled) {
        showToast('Finish the setup first before controlling judging.', 'warning');
        return;
    }

    const action = currentPageantStatus === 'judging' ? 'stop' : 'start';

    try {
        const res  = await fetch('../backend/start_pageant_judging.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ pageant_id: pageantId, action })
        });
        const data = await res.json();

        if (!data.success) {
            showToast(data.message || 'Failed to update judging status.', 'error');
            return;
        }

        await loadDashboard();
        showToast(data.message || 'Judging status updated.', 'success');
    } catch (err) {
        console.error('startJudging:', err);
        showToast('Failed to update judging status.', 'error');
    }
}

// ─── Button listeners ─────────────────────────────────────────────────────────
viewResultsBtn?.addEventListener('click', () => {
    if (viewResultsBtn.disabled) {
        showToast('Results will be available after setup is complete.', 'warning');
        return;
    }
    window.location.href = `../admin/view-results.php?pageant_id=${pageantId}`;
});

finishPageantBtn?.addEventListener('click', () => {
    if (isCompletedStatus(currentPageantStatus)) {
        showToast('This pageant is already finished.', 'warning');
        return;
    }
    if (finishPageantBtn.disabled) {
        showToast('Before finishing, all judges must score all contestants and the final result must be complete.', 'warning');
        return;
    }
    window.location.href = `../admin/finish-pageant.php?pageant_id=${pageantId}`;
});

publishResultsBtn?.addEventListener('click', async () => {
    if (publishResultsBtn.disabled) return;

    try {
        const res  = await fetch('../admin/publish-results.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ pageant_id: pageantId })
        });
        const data = await res.json();

        if (!data.success) {
            showToast(data.message || 'Failed to publish final results.', 'error');
            return;
        }

        applyPublicationState(currentPageantStatus, data.publication || currentPublication);
        showToast(data.message || 'Final results published successfully.', 'success');
        window.location.href = `../admin/view-results.php?pageant_id=${pageantId}`;
    } catch (err) {
        console.error('publishResults:', err);
        showToast('Failed to publish final results.', 'error');
    }
});

generateCertificatesBtn?.addEventListener('click', () => {
    window.location.href = `certificate-generator.php?pageant_id=${pageantId}`;
});

// ─── Init ─────────────────────────────────────────────────────────────────────
loadDashboard(true).then(startPolling).catch(err => {
    console.error('init:', err);
    showToast('Failed to load pageant dashboard.', 'error');
});

window.addEventListener('beforeunload', stopPolling);
