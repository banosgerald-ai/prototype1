<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';
require_once '../backend/auth_check.php';
require_once '../backend/pageant_access.php';
require_once '../backend/round_awards.php';
require_once '../backend/organizer_notifications.php';
require_once '../config/mail.php';

header('Content-Type: application/json');

$user_id = intval($_SESSION['user_id'] ?? 0);
$pageant_id = intval($_REQUEST['pageant_id'] ?? 0);
$action = strtolower(trim($_REQUEST['action'] ?? 'check'));

if ($pageant_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid pageant id'
    ]);
    exit;
}

$organizerId = requireOrganizerSession();
requirePageantOwnership($conn, $pageant_id, $organizerId);

$pageantStmt = $conn->prepare('
    SELECT p.organizer_id, p.title, u.username AS organizer_name, u.email AS organizer_email
    FROM pageants p
    INNER JOIN users u ON u.id = p.organizer_id
    WHERE p.id = ?
    LIMIT 1
');
$pageantStmt->bind_param('i', $pageant_id);
$pageantStmt->execute();
$pageant = $pageantStmt->get_result()->fetch_assoc();
$pageantStmt->close();

if (!$pageant) {
    echo json_encode([
        'success' => false,
        'message' => 'Pageant not found'
    ]);
    exit;
}

try {
    // Shared service for expected/actual scoring totals.
    $completion = getPageantScoringSummary($conn, $pageant_id);
    $isComplete = strtoupper($completion['completion_status']) === 'COMPLETE';

    if ($action === 'finish') {
        if (!$isComplete) {
            echo json_encode([
                'success' => false,
                'complete' => false,
                'message' => 'Cannot finish the pageant. Some judges have not completed scoring.',
                'summary' => $completion
            ]);
            exit;
        }

        $checkStatus = $conn->prepare('SELECT id FROM pageant_status WHERE pageant_id = ? LIMIT 1');
        $checkStatus->bind_param('i', $pageant_id);
        $checkStatus->execute();
        $statusRow = $checkStatus->get_result()->fetch_assoc();
        $checkStatus->close();

        if ($statusRow) {
            $updateStatus = $conn->prepare("UPDATE pageant_status SET status = 'completed', updated_at = CURRENT_TIMESTAMP WHERE pageant_id = ?");
            $updateStatus->bind_param('i', $pageant_id);
            $updateStatus->execute();
            $updateStatus->close();
        } else {
            $insertStatus = $conn->prepare("INSERT INTO pageant_status (pageant_id, status) VALUES (?, 'completed')");
            $insertStatus->bind_param('i', $pageant_id);
            $insertStatus->execute();
            $insertStatus->close();
        }

        $notificationTitle = 'Publication is available for ' . $pageant['title'];
        $notificationMessage = 'Your pageant is finished. You can now publish the final results from the pageant dashboard.';
        $notificationLink = '../html/pageant-dashboard.php?pageant_id=' . $pageant_id;
        $notificationEventKey = 'publication_available_' . $pageant_id;

        createOrganizerNotification(
            $conn,
            $organizerId,
            'publication',
            $notificationTitle,
            $notificationMessage,
            $notificationLink,
            $notificationEventKey
        );

        sendOrganizerNotificationEmailOnce(
            $conn,
            $organizerId,
            $notificationEventKey,
            $pageant['organizer_email'],
            $pageant['organizer_name'],
            $notificationTitle,
            $notificationMessage,
            $notificationLink
        );

        echo json_encode([
            'success' => true,
            'complete' => true,
            'message' => 'Pageant finished successfully.',
            'summary' => $completion,
            'pageant_title' => $pageant['title']
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'complete' => $isComplete,
        'message' => $isComplete
            ? 'Judging is complete. You can finish the pageant.'
            : 'Judging is not yet complete. Please wait until all judges submit scores.',
        'summary' => $completion,
        'pageant_title' => $pageant['title']
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>
