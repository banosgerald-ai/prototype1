const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer');

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function sanitizeFileName(value) {
  return String(value ?? 'certificate')
    .replace(/[<>:"/\\|?*\u0000-\u001F]/g, '')
    .replace(/\s+/g, ' ')
    .trim()
    .replace(/\./g, '')
    .replace(/ /g, '_') || 'certificate';
}

function fillTemplate(template, replacements) {
  let output = template;

  for (const [key, value] of Object.entries(replacements)) {
    const pattern = new RegExp(`\\{\\{\\s*${key}\\s*\\}\\}`, 'g');
    output = output.replace(pattern, escapeHtml(value));
  }

  return output;
}

async function generateCertificates() {
  const payloadPath = process.argv[2];
  if (!payloadPath || !fs.existsSync(payloadPath)) {
    throw new Error('Missing certificate generation payload.');
  }

  const payload = JSON.parse(fs.readFileSync(payloadPath, 'utf8'));
  const {
    selectedTemplate,
    citation = '',
    judges = [],
    pageant = '',
    date = '',
    province = '',
    municipality = '',
    office = '',
    eventHighlight = '',
    eventHighlightLine = '',
    venue = '',
    givenLine = '',
    chairpersonName = '',
    tourismOfficerName = '',
    mayorName = '',
    templatePath,
    outputDir,
    resultPath
  } = payload;

  if (!selectedTemplate) {
    throw new Error('Missing selectedTemplate.');
  }

  if (!templatePath || !fs.existsSync(templatePath)) {
    throw new Error('Selected certificate template does not exist.');
  }

  if (!Array.isArray(judges) || judges.length === 0) {
    throw new Error('No judges were provided for certificate generation.');
  }

  fs.mkdirSync(outputDir, { recursive: true });

  const templateHtml = fs.readFileSync(templatePath, 'utf8');
  const browser = await puppeteer.launch({ headless: true });
  const certificates = [];

  try {
    for (const judge of judges) {
      const page = await browser.newPage();
      await page.setViewport({ width: 1123, height: 794, deviceScaleFactor: 1 });

      const filledHtml = fillTemplate(templateHtml, {
        name: judge.name || 'Judge',
        citation: citation || `Your invaluable time, expertise, and dedication in evaluating the contestants contributed greatly to the success of ${pageant || 'the pageant'}. Your fairness in selecting the true ambassadors of our municipality is deeply appreciated.`,
        pageant: pageant || 'Pageant',
        date: date || new Date().toISOString().slice(0, 10),
        province: province || 'Province',
        municipality: municipality || 'Municipality',
        office: office || 'Office of the Municipal Mayor / Tourism Office',
        eventHighlight: eventHighlight || 'Municipal Celebration',
        eventHighlightLine: eventHighlightLine || '',
        venue: venue || municipality || 'Municipality',
        givenLine: givenLine || `Given this ${date || new Date().toISOString().slice(0, 10)} at the ${venue || municipality || 'Municipality'}, Municipality of ${municipality || 'Municipality'}, Philippines.`,
        chairpersonName: chairpersonName || 'Pageant Committee Chairperson',
        tourismOfficerName: tourismOfficerName || 'Tourism Officer',
        mayorName: mayorName || 'Municipal Mayor'
      });

      await page.setContent(filledHtml, { waitUntil: 'load' });

      const fileName = `${sanitizeFileName(judge.name || 'Judge')}.pdf`;
      const filePath = path.join(outputDir, fileName);

      await page.pdf({
        path: filePath,
        format: 'A4',
        landscape: true,
        printBackground: true,
        preferCSSPageSize: true,
        margin: {
          top: '0',
          right: '0',
          bottom: '0',
          left: '0'
        }
      });

      await page.close();

      certificates.push({
        name: judge.name || 'Judge',
        fileName,
        filePath
      });

      console.log(`Generated certificate: ${fileName}`);
    }
  } finally {
    await browser.close();
  }

  if (resultPath) {
    fs.writeFileSync(resultPath, JSON.stringify({
      success: true,
      certificates
    }, null, 2));
  }
}

generateCertificates().catch(error => {
  const payloadPath = process.argv[2];
  let resultPath = null;

  if (payloadPath && fs.existsSync(payloadPath)) {
    try {
      const payload = JSON.parse(fs.readFileSync(payloadPath, 'utf8'));
      resultPath = payload.resultPath || null;
    } catch (readError) {
      // Ignore resultPath lookup errors and fall through to stderr.
    }
  }

  if (resultPath) {
    fs.writeFileSync(resultPath, JSON.stringify({
      success: false,
      message: error.message
    }, null, 2));
  }

  console.error(error.message);
  process.exit(1);
});


