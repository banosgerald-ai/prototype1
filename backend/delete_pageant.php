<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'pageant_archive.php';

header('Content-Type: application/json');

/**
 * Pageant archive controller.
 */
function deletePageantResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_GET['id'] ?? 0);

if ($pageant_id <= 0) {
    deletePageantResponse([
        'success' => false,
        'message' => 'Pageant ID missing',
    ]);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);
ensurePageantArchivedColumn($conn);

try {
    $ok = archivePageantRecord($conn, $pageant_id, $organizerId);
    deletePageantResponse([
        'success' => $ok,
        'message' => $ok ? 'Pageant archived successfully.' : 'Failed to archive pageant.',
    ]);
} catch (Exception $e) {
    deletePageantResponse([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>
