<?php

function ensureOrganizerNotificationsTable(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS organizer_notifications (
            id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
            organizer_id INT(11) NOT NULL,
            type VARCHAR(40) NOT NULL DEFAULT 'info',
            title VARCHAR(160) NOT NULL,
            message TEXT NOT NULL,
            link_url VARCHAR(255) DEFAULT NULL,
            event_key VARCHAR(120) DEFAULT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            emailed_at DATETIME DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_org_notifications_user (organizer_id),
            INDEX idx_org_notifications_read (is_read),
            UNIQUE KEY uq_org_notification_event (organizer_id, event_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    $emailColumn = $conn->query("SHOW COLUMNS FROM organizer_notifications LIKE 'emailed_at'");
    $hasEmailColumn = $emailColumn instanceof mysqli_result && $emailColumn->num_rows > 0;
    if ($emailColumn instanceof mysqli_result) {
        $emailColumn->free();
    }

    if (!$hasEmailColumn) {
        $conn->query('ALTER TABLE organizer_notifications ADD COLUMN emailed_at DATETIME DEFAULT NULL AFTER is_read');
    }
}

function createOrganizerNotification(
    mysqli $conn,
    int $organizerId,
    string $type,
    string $title,
    string $message,
    ?string $linkUrl = null,
    ?string $eventKey = null
): bool {
    ensureOrganizerNotificationsTable($conn);

    if ($organizerId <= 0 || trim($title) === '' || trim($message) === '') {
        return false;
    }

    if ($eventKey !== null && $eventKey !== '') {
        $stmt = $conn->prepare("
            INSERT INTO organizer_notifications
                (organizer_id, type, title, message, link_url, event_key)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                message = VALUES(message),
                link_url = VALUES(link_url)
        ");
        $stmt->bind_param('isssss', $organizerId, $type, $title, $message, $linkUrl, $eventKey);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO organizer_notifications
                (organizer_id, type, title, message, link_url)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('issss', $organizerId, $type, $title, $message, $linkUrl);
    }

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function buildOrganizerNotificationAbsoluteUrl(?string $linkUrl): ?string
{
    if (!$linkUrl) {
        return null;
    }

    if (preg_match('#^https?://#i', $linkUrl)) {
        return $linkUrl;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptPath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/prototype1/backend/index.php'));
    $basePath = preg_replace('#/(backend|judge|html)$#', '', $scriptPath);
    $normalized = preg_replace('#^\.\./#', '', $linkUrl);

    return $scheme . '://' . $host . rtrim($basePath, '/') . '/' . ltrim($normalized, '/');
}

function sendOrganizerNotificationEmailOnce(
    mysqli $conn,
    int $organizerId,
    string $eventKey,
    string $organizerEmail,
    string $organizerName,
    string $title,
    string $message,
    ?string $linkUrl = null
): bool {
    ensureOrganizerNotificationsTable($conn);

    if (!function_exists('sendOrganizerSystemNotificationEmail')) {
        return false;
    }

    $check = $conn->prepare('SELECT id, emailed_at FROM organizer_notifications WHERE organizer_id = ? AND event_key = ? LIMIT 1');
    $check->bind_param('is', $organizerId, $eventKey);
    $check->execute();
    $notification = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$notification || !empty($notification['emailed_at'])) {
        return false;
    }

    $sent = sendOrganizerSystemNotificationEmail(
        $organizerEmail,
        $organizerName,
        $title,
        $message,
        buildOrganizerNotificationAbsoluteUrl($linkUrl)
    );

    if ($sent) {
        $notificationId = (int) $notification['id'];
        $update = $conn->prepare('UPDATE organizer_notifications SET emailed_at = NOW() WHERE id = ?');
        $update->bind_param('i', $notificationId);
        $update->execute();
        $update->close();
    }

    return $sent;
}

function syncIncompletePageantSetupNotifications(mysqli $conn, int $organizerId): void
{
    ensureOrganizerNotificationsTable($conn);

    $archiveResult = $conn->query("SHOW COLUMNS FROM pageants LIKE 'archived'");
    $hasArchivedColumn = $archiveResult instanceof mysqli_result && $archiveResult->num_rows > 0;
    if ($archiveResult instanceof mysqli_result) {
        $archiveResult->free();
    }

    $archiveFilter = $hasArchivedColumn ? 'AND COALESCE(p.archived, 0) = 0' : '';

    $stmt = $conn->prepare("
        SELECT p.id, p.title, u.username AS organizer_name, u.email AS organizer_email,
               COUNT(DISTINCT c.id) AS contestant_count,
               COUNT(DISTINCT ja.judge_id) AS judge_count,
               COUNT(DISTINCT r.id) AS round_count,
               COUNT(DISTINCT cr.id) AS criteria_count
        FROM pageants p
        INNER JOIN users u ON u.id = p.organizer_id
        LEFT JOIN contestants c ON c.pageant_id = p.id
        LEFT JOIN judge_assignments ja ON ja.pageant_id = p.id
        LEFT JOIN rounds r ON r.pageant_id = p.id
        LEFT JOIN criteria cr ON cr.round_id = r.id
        WHERE p.organizer_id = ? {$archiveFilter}
        GROUP BY p.id, p.title, u.username, u.email
        HAVING contestant_count = 0 OR judge_count = 0 OR round_count = 0 OR criteria_count = 0
        ORDER BY p.created_at DESC
    ");
    $stmt->bind_param('i', $organizerId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($pageant = $result->fetch_assoc()) {
        $missing = [];
        if ((int) $pageant['contestant_count'] === 0) {
            $missing[] = 'contestants';
        }
        if ((int) $pageant['judge_count'] === 0) {
            $missing[] = 'judges';
        }
        if ((int) $pageant['round_count'] === 0) {
            $missing[] = 'rounds';
        }
        if ((int) $pageant['criteria_count'] === 0) {
            $missing[] = 'criteria';
        }

        $title = 'Finish setting up ' . $pageant['title'];
        $message = 'This pageant still needs ' . implode(', ', $missing) . ' before judging can run smoothly.';
        $linkUrl = '../html/pageant-dashboard.php?pageant_id=' . (int) $pageant['id'];
        $eventKey = 'setup_incomplete_' . (int) $pageant['id'];

        createOrganizerNotification(
            $conn,
            $organizerId,
            'setup',
            $title,
            $message,
            $linkUrl,
            $eventKey
        );

        sendOrganizerNotificationEmailOnce(
            $conn,
            $organizerId,
            $eventKey,
            $pageant['organizer_email'],
            $pageant['organizer_name'],
            $title,
            $message,
            $linkUrl
        );
    }

    $stmt->close();
}

function fetchOrganizerNotifications(mysqli $conn, int $organizerId, int $limit = 20): array
{
    ensureOrganizerNotificationsTable($conn);
    syncIncompletePageantSetupNotifications($conn, $organizerId);

    $stmt = $conn->prepare("
        SELECT id, type, title, message, link_url, is_read, created_at
        FROM organizer_notifications
        WHERE organizer_id = ?
        ORDER BY is_read ASC, created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param('ii', $organizerId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = [
            'id' => (int) $row['id'],
            'type' => $row['type'],
            'title' => $row['title'],
            'message' => $row['message'],
            'link_url' => $row['link_url'],
            'is_read' => (int) $row['is_read'],
            'created_at' => $row['created_at'],
        ];
    }

    $stmt->close();
    return $notifications;
}

function getOrganizerUnreadNotificationCount(mysqli $conn, int $organizerId): int
{
    ensureOrganizerNotificationsTable($conn);

    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM organizer_notifications WHERE organizer_id = ? AND is_read = 0');
    $stmt->bind_param('i', $organizerId);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $count;
}
?>
