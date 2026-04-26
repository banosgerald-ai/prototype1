<?php

require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

function deleteRoundResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();

$round_id = intval($_GET['id'] ?? 0);

if ($round_id <= 0) {
    deleteRoundResponse([
        'success' => false,
        'message' => 'Invalid round ID.'
    ]);
}


// ========================================
// GET PAGEANT ID OF THIS ROUND
// ========================================

$stmt = $conn->prepare("
    SELECT pageant_id
    FROM rounds
    WHERE id = ?
");

$stmt->bind_param("i", $round_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    deleteRoundResponse([
        'success' => false,
        'message' => 'Round not found.'
    ]);
}

$row = $result->fetch_assoc();
$pageant_id = intval($row['pageant_id']);

$stmt->close();


// ========================================
// SECURITY CHECK
// Make sure organizer owns this pageant
// ========================================

requirePageantOwnership($conn, $pageant_id, $organizerId);


// ========================================
// DELETE ROUND
// criteria will auto-delete because of
// ON DELETE CASCADE
// ========================================

$stmt = $conn->prepare("
    DELETE FROM rounds
    WHERE id = ?
");

$stmt->bind_param("i", $round_id);

if ($stmt->execute()) {
    deleteRoundResponse([
        'success' => true,
        'message' => 'Round deleted successfully.'
    ]);
} else {
    deleteRoundResponse([
        'success' => false,
        'message' => 'Failed to delete round.'
    ]);
}

$stmt->close();
$conn->close();

?>