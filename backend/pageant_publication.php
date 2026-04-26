<?php

/**
 * Publication state helpers for public results.
 * Suggested location long-term: backend/services/pageant_publication_service.php
 */
function pageantColumnExists(mysqli $conn, string $columnName): bool
{
    $stmt = $conn->query("SHOW COLUMNS FROM pageants LIKE '" . $conn->real_escape_string($columnName) . "'");
    $exists = $stmt instanceof mysqli_result && $stmt->num_rows > 0;

    if ($stmt instanceof mysqli_result) {
        $stmt->free();
    }

    return $exists;
}

function ensurePageantPublicationColumns(mysqli $conn): void
{
    if (!pageantColumnExists($conn, 'results_published')) {
        $conn->query("ALTER TABLE pageants ADD COLUMN results_published TINYINT(1) NOT NULL DEFAULT 0");
    }

    if (!pageantColumnExists($conn, 'results_published_at')) {
        $conn->query("ALTER TABLE pageants ADD COLUMN results_published_at DATETIME NULL DEFAULT NULL");
    }
}

function getPageantPublicationState(mysqli $conn, int $pageantId): array
{
    ensurePageantPublicationColumns($conn);

    $stmt = $conn->prepare('SELECT results_published, results_published_at FROM pageants WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $pageantId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return [
        'is_published' => (bool) ($row['results_published'] ?? false),
        'published_at' => $row['results_published_at'] ?? null,
    ];
}

function publishPageantResults(mysqli $conn, int $pageantId): bool
{
    ensurePageantPublicationColumns($conn);

    $stmt = $conn->prepare('
        UPDATE pageants
        SET results_published = 1,
            results_published_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ');
    $stmt->bind_param('i', $pageantId);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}
?>