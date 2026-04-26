<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';
require_once 'pageant_publication.php';

header('Content-Type: application/json');

// Published pageants controller. Suggested location long-term: backend/controllers/public/get_published_pageants_controller.php
function publishedPageantsResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

ensurePageantPublicationColumns($conn);

try {
    $stmt = $conn->prepare('
        SELECT id, title, event_date, event_time, location, results_published_at
        FROM pageants
        WHERE results_published = 1
        ORDER BY results_published_at DESC, event_date DESC, event_time DESC, title ASC
    ');
    $stmt->execute();
    $result = $stmt->get_result();

    $pageants = [];
    while ($row = $result->fetch_assoc()) {
        $pageants[] = [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'event_date' => $row['event_date'],
            'event_time' => $row['event_time'],
            'location' => $row['location'],
            'published_at' => $row['results_published_at'],
        ];
    }
    $stmt->close();

    publishedPageantsResponse([
        'success' => true,
        'pageants' => $pageants,
    ]);
} catch (Throwable $e) {
    publishedPageantsResponse([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>