<?php

/**
 * Pageant archive helpers.
 */
function ensurePageantArchivedColumn(mysqli $conn): void
{
    $result = $conn->query("SHOW COLUMNS FROM pageants LIKE 'archived'");
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    if (!$exists) {
        $conn->query("ALTER TABLE pageants ADD COLUMN archived TINYINT(1) NOT NULL DEFAULT 0");
    }
}

function archivePageantRecord(mysqli $conn, int $pageantId, int $organizerId): bool
{
    ensurePageantArchivedColumn($conn);

    $stmt = $conn->prepare('UPDATE pageants SET archived = 1 WHERE id = ? AND organizer_id = ?');
    $stmt->bind_param('ii', $pageantId, $organizerId);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function restorePageantRecord(mysqli $conn, int $pageantId, int $organizerId): bool
{
    ensurePageantArchivedColumn($conn);

    $stmt = $conn->prepare('UPDATE pageants SET archived = 0 WHERE id = ? AND organizer_id = ?');
    $stmt->bind_param('ii', $pageantId, $organizerId);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}
?>
