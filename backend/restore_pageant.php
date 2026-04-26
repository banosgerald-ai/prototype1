<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'pageant_archive.php';

header('Content-Type: application/json');

function restorePageantResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$pageantId = intval($_GET['id'] ?? 0);

if ($pageantId <= 0) {
    restorePageantResponse([
        'success' => false,
        'message' => 'Pageant ID missing',
    ]);
}

requirePageantOwnership($conn, $pageantId, $organizerId);
ensurePageantArchivedColumn($conn);

try {
    $ok = restorePageantRecord($conn, $pageantId, $organizerId);
    restorePageantResponse([
        'success' => $ok,
        'message' => $ok ? 'Pageant restored successfully.' : 'Failed to restore pageant.',
    ]);
} catch (Exception $e) {
    restorePageantResponse([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>
