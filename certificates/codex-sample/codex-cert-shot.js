const fs = require('fs');
const puppeteer = require('puppeteer');
const templatePath = 'C:\\xampp\\htdocs\\prototype\\images\\templates\\elegant.html';
const outPath = 'C:\\xampp\\htdocs\\prototype\\certificates\\codex-sample\\elegant-preview.png';
function escapeHtml(value) {
  return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\"/g, '&quot;').replace(/'/g, '&#39;');
}
function fillTemplate(template, replacements) {
  let output = template;
  for (const [key, value] of Object.entries(replacements)) {
    output = output.replace(new RegExp('\\{\\{\\s*' + key + '\\s*\\}\\}', 'g'), escapeHtml(value));
  }
  return output;
}
(async () => {
  const html = fillTemplate(fs.readFileSync(templatePath, 'utf8'), {
    name: 'JUDGE SAMPLE NAME',
    citation: 'Your invaluable time, expertise, and dedication in evaluating the contestants contributed greatly to the success of this event. Your fairness in selecting the true ambassadors of our municipality is deeply appreciated.',
    pageant: 'SEARCH FOR MISS MUNICIPALITY 2026',
    eventHighlightLine: 'A Highlight of the Annual Municipal Town Fiesta',
    givenLine: 'Given this 2026-03-29 at the Municipal Gymnasium, Municipality of Municipality Name, Philippines.',
    province: 'Province Name',
    municipality: 'Municipality Name',
    office: 'Office of the Municipal Mayor / Tourism Office',
    chairpersonName: 'CHAIRPERSON NAME',
    tourismOfficerName: 'TOURISM OFFICER NAME',
    mayorName: 'HON. MAYOR NAME'
  });
  const browser = await puppeteer.launch({ headless: true });
  const page = await browser.newPage();
  await page.setViewport({ width: 1123, height: 794, deviceScaleFactor: 1 });
  await page.setContent(html, { waitUntil: 'load' });
  await page.screenshot({ path: outPath, fullPage: false });
  await browser.close();
})();
