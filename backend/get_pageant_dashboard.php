<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'pageant_archive.php';
require_once 'pageant_publication.php';
require_once 'pageant_round_workflow.php';
require_once 'organizer_notifications.php';
require_once __DIR__ . '/../config/mail.php';

header('Content-Type: application/json');

/**
 * Dashboard data helpers.
 * Suggested location long-term: backend/services/pageant_dashboard_service.php
 */
function fetchOrganizerPageantSummary(mysqli $conn, int $pageantId, int $organizerId): ?array
{
    $stmt = $conn->prepare('
        SELECT p.title, p.event_date, p.event_time, p.location, u.username AS organizer_name, u.email AS organizer_email
        FROM pageants p
        INNER JOIN users u ON u.id = p.organizer_id
        WHERE p.id = ? AND p.organizer_id = ? AND p.archived = 0
        LIMIT 1
    ');
    $stmt->bind_param('ii', $pageantId, $organizerId);
    $stmt->execute();
    $pageant = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $pageant ?: null;
}

function fetchCountByPageantId(mysqli $conn, string $sql, int $pageantId): int
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $count;
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_GET['pageant_id'] ?? 0);
ensurePageantArchivedColumn($conn);

if ($pageant_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid pageant id',
    ]);
    exit;
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

try {
    $pageant = fetchOrganizerPageantSummary($conn, $pageant_id, $organizerId);
    if (!$pageant) {
        echo json_encode([
            'success' => false,
            'message' => 'Pageant not found',
        ]);
        exit;
    }

    $workflowState = getPageantWorkflowState($conn, $pageant_id);
    $judgingControl = getPageantJudgingControlState($conn, $pageant_id);

    $currentRound = $judgingControl['current_round'] ?? null;
    $currentSummary = $judgingControl['current_round_summary'] ?? null;
    if ($currentRound && $currentSummary && !empty($currentSummary['is_complete'])) {
        $nextRound = $judgingControl['next_round'] ?? null;
        $notificationTitle = 'Round ' . (int) $currentRound['round_order'] . ' scoring is complete';
        $notificationMessage = $nextRound
            ? 'All judges have finished scoring ' . $currentRound['name'] . ' for ' . $pageant['title'] . '. You may now start round ' . (int) $nextRound['round_order'] . '.'
            : 'All judges have finished scoring the final round for ' . $pageant['title'] . '. You can now finish the pageant.';
        $notificationLink = '../html/pageant-dashboard.php?pageant_id=' . $pageant_id;
        $notificationEventKey = 'round_complete_' . $pageant_id . '_' . (int) $currentRound['id'];

        createOrganizerNotification(
            $conn,
            $organizerId,
            'scoring',
            $notificationTitle,
            $notificationMessage,
            $notificationLink,
            $notificationEventKey
        );

        sendOrganizerNotificationEmailOnce(
            $conn,
            $organizerId,
            $notificationEventKey,
            (string) $pageant['organizer_email'],
            (string) $pageant['organizer_name'],
            $notificationTitle,
            $notificationMessage,
            $notificationLink
        );
    }

    $contestants = fetchCountByPageantId($conn, 'SELECT COUNT(*) as total FROM contestants WHERE pageant_id = ?', $pageant_id);
    $judges = fetchCountByPageantId($conn, 'SELECT COUNT(*) as total FROM judge_assignments WHERE pageant_id = ?', $pageant_id);
    $rounds = fetchCountByPageantId($conn, 'SELECT COUNT(*) as total FROM rounds WHERE pageant_id = ?', $pageant_id);
    $criteria = fetchCountByPageantId(
        $conn,
        'SELECT COUNT(*) as total FROM criteria c JOIN rounds r ON c.round_id = r.id WHERE r.pageant_id = ?',
        $pageant_id
    );

    $publication = getPageantPublicationState($conn, $pageant_id);

    echo json_encode([
        'success' => true,
        'pageant' => $pageant,
        'status' => $workflowState['status'] ?? 'setup',
        'publication' => $publication,
        'judging' => $judgingControl,
        'counts' => [
            'contestants' => $contestants,
            'judges' => $judges,
            'rounds' => $rounds,
            'criteria' => $criteria,
        ],
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}

$conn->close();
?>
