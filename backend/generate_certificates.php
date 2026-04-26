<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'organizer_notifications.php';
require_once '../config/mail.php';

header('Content-Type: application/json');

/**
 * Certificate generation controller.
 * Suggested location long-term: backend/controllers/certificates/generate_certificates_controller.php
 */
function certificatesResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function readCertificatePayload(): array
{
    $payload = json_decode(file_get_contents('php://input'), true);
    return is_array($payload) ? $payload : [];
}

function fetchPageantForCertificates(mysqli $conn, int $pageantId, int $organizerId): ?array
{
    $stmt = $conn->prepare('
        SELECT p.title, p.event_date, p.location, u.username AS organizer_name, u.email AS organizer_email
        FROM pageants p
        INNER JOIN users u ON u.id = p.organizer_id
        WHERE p.id = ? AND p.organizer_id = ?
        LIMIT 1
    ');
    $stmt->bind_param('ii', $pageantId, $organizerId);
    $stmt->execute();
    $pageant = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $pageant ?: null;
}

function fetchJudgesForCertificates(mysqli $conn, int $pageantId): array
{
    $stmt = $conn->prepare('
        SELECT u.username AS name
        FROM judge_assignments ja
        INNER JOIN users u ON u.id = ja.judge_id
        WHERE ja.pageant_id = ?
        ORDER BY u.username ASC
    ');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $result = $stmt->get_result();

    $judges = [];
    while ($row = $result->fetch_assoc()) {
        $judges[] = ['name' => $row['name']];
    }

    $stmt->close();
    return $judges;
}

function resolveTemplatePath(string $selectedTemplate): ?string
{
    $path = realpath(__DIR__ . '/../images/templates/' . $selectedTemplate . '.html');
    if ($path === false || !is_file($path)) {
        return null;
    }

    return $path;
}

function resolveNodeBinary(): ?string
{
    $nodePath = trim((string) shell_exec('where node 2>NUL'));
    if ($nodePath === '') {
        return null;
    }

    return strtok($nodePath, PHP_EOL);
}

function ensureDirectoryExists(string $path): bool
{
    if (is_dir($path)) {
        return true;
    }

    return mkdir($path, 0777, true) || is_dir($path);
}

function runCertificateGenerator(string $nodeBinary, string $scriptPath, array $payloadData): array
{
    $tempPayloadPath = tempnam(sys_get_temp_dir(), 'cert_payload_');
    $resultPath = $tempPayloadPath . '.result.json';

    $payloadData['resultPath'] = $resultPath;
    file_put_contents($tempPayloadPath, json_encode($payloadData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    $command = escapeshellarg($nodeBinary) . ' ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($tempPayloadPath) . ' 2>&1';
    $output = [];
    $exitCode = 0;
    exec($command, $output, $exitCode);

    @unlink($tempPayloadPath);

    return [
        'result_path' => $resultPath,
        'output' => $output,
        'exit_code' => $exitCode,
    ];
}

function buildAbsoluteCertificateUrl(string $relativeUrl): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = dirname($_SERVER['SCRIPT_NAME'] ?? '/prototype1/backend/generate_certificates.php');
    $basePath = preg_replace('#/backend$#', '', str_replace('\\', '/', $path));
    $normalized = preg_replace('#^\.\./#', '', $relativeUrl);

    return $scheme . '://' . $host . rtrim($basePath, '/') . '/' . ltrim($normalized, '/');
}

$organizerId = requireOrganizerSession();
$payload = readCertificatePayload();

$pageantId = intval($payload['pageant_id'] ?? 0);
$selectedTemplate = trim((string) ($payload['selectedTemplate'] ?? ''));
$citation = trim((string) ($payload['citation'] ?? ''));
$province = trim((string) ($payload['province'] ?? ''));
$municipality = trim((string) ($payload['municipality'] ?? ''));
$office = trim((string) ($payload['office'] ?? ''));
$eventHighlight = trim((string) ($payload['eventHighlight'] ?? ''));
$eventHighlightLine = trim((string) ($payload['eventHighlightLine'] ?? ''));
$venue = trim((string) ($payload['venue'] ?? ''));
$givenLine = trim((string) ($payload['givenLine'] ?? ''));
$chairpersonName = trim((string) ($payload['chairpersonName'] ?? ''));
$tourismOfficerName = trim((string) ($payload['tourismOfficerName'] ?? ''));
$mayorName = trim((string) ($payload['mayorName'] ?? ''));

if ($pageantId <= 0) {
    certificatesResponse(['success' => false, 'message' => 'Missing pageant_id.'], 422);
}

if ($selectedTemplate === '') {
    certificatesResponse(['success' => false, 'message' => 'Select a certificate template first.'], 422);
}

requirePageantOwnership($conn, $pageantId, $organizerId);

$templatePath = resolveTemplatePath($selectedTemplate);
if ($templatePath === null) {
    certificatesResponse(['success' => false, 'message' => 'The selected certificate template does not exist.'], 404);
}

$pageant = fetchPageantForCertificates($conn, $pageantId, $organizerId);
if (!$pageant) {
    certificatesResponse(['success' => false, 'message' => 'Pageant not found.'], 404);
}

$judges = fetchJudgesForCertificates($conn, $pageantId);
if (count($judges) === 0) {
    certificatesResponse(['success' => false, 'message' => 'No judges are assigned to this pageant yet.'], 422);
}

$nodeBinary = resolveNodeBinary();
if ($nodeBinary === null) {
    certificatesResponse([
        'success' => false,
        'message' => 'Node.js is not installed on this server yet, so PDF generation cannot run. Install Node.js and npm, then run npm install to enable certificate PDFs.',
    ], 500);
}

$outputDir = __DIR__ . '/../certificates/pageant-' . $pageantId;
if (!ensureDirectoryExists($outputDir)) {
    certificatesResponse(['success' => false, 'message' => 'Failed to prepare the certificate output folder.'], 500);
}

$scriptPath = realpath(__DIR__ . '/../scripts/generate-certificates.js');
if ($scriptPath === false || !is_file($scriptPath)) {
    certificatesResponse(['success' => false, 'message' => 'Certificate generator script is missing.'], 500);
}

$generatorPayload = [
    'selectedTemplate' => $selectedTemplate,
    'citation' => $citation,
    'judges' => $judges,
    'pageant' => $pageant['title'],
    'date' => $pageant['event_date'],
    'province' => $province !== '' ? $province : 'Province',
    'municipality' => $municipality !== '' ? $municipality : 'Municipality',
    'office' => $office !== '' ? $office : 'Office of the Municipal Mayor / Tourism Office',
    'eventHighlight' => $eventHighlight !== '' ? $eventHighlight : 'Municipal Celebration',
    'eventHighlightLine' => $eventHighlightLine,
    'venue' => $venue !== '' ? $venue : ($pageant['location'] ?: 'Municipality'),
    'givenLine' => $givenLine,
    'chairpersonName' => $chairpersonName !== '' ? $chairpersonName : 'Pageant Committee Chairperson',
    'tourismOfficerName' => $tourismOfficerName !== '' ? $tourismOfficerName : 'Tourism Officer',
    'mayorName' => $mayorName !== '' ? $mayorName : 'Municipal Mayor',
    'templatePath' => $templatePath,
    'outputDir' => realpath($outputDir) ?: $outputDir,
];

$run = runCertificateGenerator($nodeBinary, $scriptPath, $generatorPayload);
$resultPath = $run['result_path'];

if ((int) $run['exit_code'] !== 0 || !is_file($resultPath)) {
    $details = trim(implode("\n", $run['output']));
    certificatesResponse([
        'success' => false,
        'message' => $details !== '' ? $details : 'PDF generation failed.',
    ], 500);
}

$resultData = json_decode(file_get_contents($resultPath), true);
@unlink($resultPath);

if (!is_array($resultData) || !($resultData['success'] ?? false)) {
    certificatesResponse([
        'success' => false,
        'message' => $resultData['message'] ?? 'PDF generation failed.',
    ], 500);
}

$certificates = [];
foreach ($resultData['certificates'] ?? [] as $certificate) {
    $fileName = $certificate['fileName'] ?? '';
    if ($fileName === '') {
        continue;
    }

    $certificates[] = [
        'name' => $certificate['name'] ?? 'Judge',
        'file_name' => $fileName,
        'url' => '../certificates/pageant-' . $pageantId . '/' . rawurlencode($fileName),
    ];
}

foreach ($certificates as $index => $certificate) {
    $certificates[$index]['absolute_url'] = buildAbsoluteCertificateUrl($certificate['url']);
}

if (!empty($certificates)) {
    $certificateEmailSent = sendOrganizerCertificateLinks(
        $pageant['organizer_email'],
        $pageant['organizer_name'],
        $pageant['title'],
        $certificates
    );

    $notificationTitle = 'Certificates generated for ' . $pageant['title'];
    $notificationMessage = $certificateEmailSent
        ? 'Your judge certificate PDFs are ready and the certificate links were sent to your Gmail.'
        : 'Your judge certificate PDFs are ready, but the Gmail with certificate links could not be sent. You can still open the certificate link here.';

    createOrganizerNotification(
        $conn,
        $organizerId,
        'certificate',
        $notificationTitle,
        $notificationMessage,
        $certificates[0]['url'],
        'certificates_generated_' . $pageantId . '_' . date('YmdHis')
    );
}

certificatesResponse([
    'success' => true,
    'message' => 'PDF certificates generated successfully.',
    'certificates' => $certificates,
]);
?>
