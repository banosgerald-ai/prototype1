const templateSelect = document.getElementById('templateSelect');
const certificateCitation = document.getElementById('certificateCitation');
const provinceName = document.getElementById('provinceName');
const municipalityName = document.getElementById('municipalityName');
const officeName = document.getElementById('officeName');
const eventHighlight = document.getElementById('eventHighlight');
const venueName = document.getElementById('venueName');
const chairpersonName = document.getElementById('chairpersonName');
const tourismOfficerName = document.getElementById('tourismOfficerName');
const mayorName = document.getElementById('mayorName');
const pageantTitleText = document.getElementById('pageantTitleText');
const pageantDateText = document.getElementById('pageantDateText');
const generatorStatusText = document.getElementById('generatorStatusText');
const judgeList = document.getElementById('judgeList');
const generatePdfBtn = document.getElementById('generatePdfBtn');
const openAllPreviewBtn = document.getElementById('openAllPreviewBtn');
const backToDashboardLink = document.getElementById('backToDashboardLink');
const generatedList = document.getElementById('generatedList');

let currentPageant = null;
let currentJudges = [];

const templateMap = {
    elegant: '../images/templates/elegant.html',
    'academic-classic': '../images/templates/academic-classic.html',
    'formal-gold-ribbon': '../images/templates/formal-gold-ribbon.html'
};

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function replacePlaceholder(template, key, value) {
    const pattern = new RegExp(`\\{\\{\\s*${key}\\s*\\}\\}`, 'g');
    return template.replace(pattern, escapeHtml(value));
}

function getCertificateDetails() {
    const pageantTitle = currentPageant?.title || 'Pageant';
    const pageantDate = currentPageant?.event_date || new Date().toISOString().slice(0, 10);
    const municipality = municipalityName.value.trim() || 'Municipality';
    const venue = venueName.value.trim() || currentPageant?.location || municipality;
    const highlight = eventHighlight.value.trim();

    return {
        citation: certificateCitation.value.trim() || `Your invaluable time, expertise, and dedication in evaluating the contestants contributed greatly to the success of ${pageantTitle}. Your fairness in selecting the true ambassadors of our municipality is deeply appreciated.`,
        pageant: pageantTitle,
        date: pageantDate,
        province: provinceName.value.trim() || 'Province',
        municipality,
        office: officeName.value.trim() || 'Office of the Municipal Mayor / Tourism Office',
        eventHighlight: highlight || 'Municipal Celebration',
        eventHighlightLine: highlight ? `A Highlight of the ${highlight}` : '',
        venue,
        givenLine: `Given this ${pageantDate} at the ${venue}, Municipality of ${municipality}, Philippines.`,
        chairpersonName: chairpersonName.value.trim() || 'Pageant Committee Chairperson',
        tourismOfficerName: tourismOfficerName.value.trim() || 'Tourism Officer',
        mayorName: mayorName.value.trim() || 'Municipal Mayor'
    };
}

function buildCertificateHtml(template, judge) {
    let html = template;
    const details = getCertificateDetails();

    html = replacePlaceholder(html, 'name', judge.name || 'Judge');
    html = replacePlaceholder(html, 'citation', details.citation);

    for (const [key, value] of Object.entries(details)) {
        html = replacePlaceholder(html, key, value);
    }

    return html;
}

async function getTemplateHtml() {
    const templatePath = templateMap[templateSelect.value] || templateMap.elegant;
    const response = await fetch(templatePath, { cache: 'no-store' });
    if (!response.ok) {
        throw new Error('Failed to load the selected certificate template.');
    }
    return response.text();
}

async function openCertificatePreview(judge) {
    const template = await getTemplateHtml();
    const filledHtml = buildCertificateHtml(template, judge);
    const popup = window.open('', '_blank');

    if (!popup) {
        alert('Popup blocked. Please allow popups so the certificate can open.');
        return;
    }

    popup.document.open();
    popup.document.write(filledHtml);
    popup.document.close();
}

function renderGeneratedFiles(certificates) {
    if (!Array.isArray(certificates) || certificates.length === 0) {
        generatedList.innerHTML = '<div class="judge-empty">No certificate files were returned by the generator.</div>';
        return;
    }

    generatedList.innerHTML = certificates.map(file => `
        <div class="generated-item">
            <div>
                <strong>${escapeHtml(file.name || 'Judge')}</strong>
                <div class="judge-email">${escapeHtml(file.file_name || '')}</div>
            </div>
            <a class="generated-link" href="${escapeHtml(file.url || '#')}" target="_blank" rel="noopener">Open PDF</a>
        </div>
    `).join('');
}

function renderJudges() {
    if (!Array.isArray(currentJudges) || currentJudges.length === 0) {
        judgeList.innerHTML = '<div class="judge-empty">No judges are assigned to this pageant yet.</div>';
        generatorStatusText.textContent = 'Assign judges first before generating certificates.';
        generatePdfBtn.disabled = true;
        openAllPreviewBtn.disabled = true;
        return;
    }

    judgeList.innerHTML = currentJudges.map(judge => `
        <div class="judge-card">
            <div>
                <p class="judge-name">${escapeHtml(judge.name || 'Judge')}</p>
                <p class="judge-email">${escapeHtml(judge.email || 'No email available')}</p>
            </div>
            <button class="judge-action" type="button" data-judge-id="${judge.id}">Open Preview</button>
        </div>
    `).join('');

    generatorStatusText.textContent = `${currentJudges.length} judge certificate${currentJudges.length === 1 ? '' : 's'} ready to generate.`;
    generatePdfBtn.disabled = false;
    openAllPreviewBtn.disabled = false;
}

async function loadPageant() {
    const response = await fetch(`../backend/get_pageant_dashboard.php?pageant_id=${PAGEANT_ID}`, { cache: 'no-store' });
    const data = await response.json();

    if (!data.success) {
        throw new Error(data.message || 'Failed to load pageant details.');
    }

    currentPageant = data.pageant || {};
    pageantTitleText.textContent = currentPageant.title || 'Untitled Pageant';
    pageantDateText.textContent = currentPageant.event_date || 'No date';
    backToDashboardLink.href = `pageant-dashboard.php?pageant_id=${PAGEANT_ID}`;
}

async function loadJudges() {
    const response = await fetch(`../backend/get_judges.php?pageant_id=${PAGEANT_ID}`, { cache: 'no-store' });
    const data = await response.json();

    if (!data.success) {
        throw new Error(data.message || 'Failed to load judges.');
    }

    currentJudges = Array.isArray(data.judges) ? data.judges : [];
    renderJudges();
}

async function generatePdfCertificates() {
    generatePdfBtn.disabled = true;
    generatorStatusText.textContent = 'Generating PDF certificates...';

    try {
        const response = await fetch('../backend/generate_certificates.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                pageant_id: PAGEANT_ID,
                selectedTemplate: templateSelect.value,
                ...getCertificateDetails()
            })
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Failed to generate PDF certificates.');
        }

        renderGeneratedFiles(data.certificates);
        generatorStatusText.textContent = data.message || 'PDF certificates generated successfully.';
    } catch (error) {
        console.error(error);
        generatorStatusText.textContent = error.message || 'Failed to generate PDF certificates.';
        alert(error.message || 'Failed to generate PDF certificates.');
    } finally {
        generatePdfBtn.disabled = currentJudges.length === 0;
    }
}

generatePdfBtn?.addEventListener('click', generatePdfCertificates);

openAllPreviewBtn?.addEventListener('click', async () => {
    if (openAllPreviewBtn.disabled) {
        return;
    }

    try {
        for (const judge of currentJudges) {
            await openCertificatePreview(judge);
        }
    } catch (error) {
        console.error(error);
        alert(error.message || 'Failed to open certificate previews.');
    }
});

judgeList?.addEventListener('click', async event => {
    const button = event.target.closest('.judge-action');
    if (!button) {
        return;
    }

    const judgeId = Number(button.dataset.judgeId);
    const judge = currentJudges.find(item => Number(item.id) === judgeId);
    if (!judge) {
        return;
    }

    try {
        await openCertificatePreview(judge);
    } catch (error) {
        console.error(error);
        alert(error.message || 'Failed to open certificate preview.');
    }
});

async function initGenerator() {
    await loadPageant();
    await loadJudges();
}

initGenerator().catch(error => {
    console.error(error);
    generatorStatusText.textContent = 'Failed to load certificate generation tools.';
    judgeList.innerHTML = `<div class="judge-empty">${escapeHtml(error.message || 'Failed to load certificate generation tools.')}</div>`;
});
