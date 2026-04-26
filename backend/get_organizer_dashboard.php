<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_archive.php';

header('Content-Type: application/json');

// Organizer dashboard controller. Suggested location long-term: backend/controllers/organizer/get_dashboard_controller.php
function organizerDashboardResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function fetchSingleCountForOrganizer(mysqli $conn, string $sql, int $organizerId): int
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $organizerId);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $count;
}

function fetchRecentPageants(mysqli $conn, int $organizerId): array
{
    $stmt = $conn->prepare('
        SELECT id, title, event_date, location
        FROM pageants
        WHERE organizer_id = ? AND archived = 0
        ORDER BY created_at DESC
        LIMIT 5
    ');
    $stmt->bind_param('i', $organizerId);
    $stmt->execute();
    $result = $stmt->get_result();

    $pageants = [];
    while ($row = $result->fetch_assoc()) {
        $pageants[] = $row;
    }

    $stmt->close();
    return $pageants;
}

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0) {
    organizerDashboardResponse([
        'success' => false,
        'message' => 'Not logged in',
    ]);
}

try {
    ensurePageantArchivedColumn($conn);
    $pageants = fetchSingleCountForOrganizer($conn, 'SELECT COUNT(*) AS total FROM pageants WHERE organizer_id = ? AND archived = 0', $user_id);
    $judges = fetchSingleCountForOrganizer(
        $conn,
        'SELECT COUNT(DISTINCT ja.judge_id) AS total FROM judge_assignments ja INNER JOIN pageants p ON p.id = ja.pageant_id WHERE p.organizer_id = ? AND p.archived = 0',
        $user_id
    );
    $contestants = fetchSingleCountForOrganizer(
        $conn,
        'SELECT COUNT(c.id) AS total FROM contestants c INNER JOIN pageants p ON p.id = c.pageant_id WHERE p.organizer_id = ? AND p.archived = 0',
        $user_id
    );

    $recent_pageants = fetchRecentPageants($conn, $user_id);

    organizerDashboardResponse([
        'success' => true,
        'stats' => [
            'pageants' => $pageants,
            'judges' => $judges,
            'contestants' => $contestants,
        ],
        'recent_pageants' => $recent_pageants,
    ]);
} catch (Exception $e) {
    organizerDashboardResponse([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>
