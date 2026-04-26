<?php

require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'round_progression.php';

header('Content-Type: application/json');

function response(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();

$round_id = intval($_POST['round_id'] ?? 0);
$qualified_count = intval($_POST['qualified_count'] ?? 0);

if ($round_id <= 0) {
    response([
        'success' => false,
        'message' => 'Invalid round ID.'
    ]);
}

if ($qualified_count <= 0) {
    response([
        'success' => false,
        'message' => 'Invalid qualified count.'
    ]);
}

/*
Get pageant_id from round first
for ownership validation
*/
$stmt = $conn->prepare("
    SELECT pageant_id
    FROM rounds
    WHERE id = ?
");

$stmt->bind_param("i", $round_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    response([
        'success' => false,
        'message' => 'Round not found.'
    ]);
}

$row = $result->fetch_assoc();
$pageant_id = intval($row['pageant_id']);

$stmt->close();

/*
Security check
*/
requirePageantOwnership($conn, $pageant_id, $organizerId);

$eligibleCount = rpFetchEligibleContestantCountForRound($conn, $pageant_id, $round_id);
if ($eligibleCount > 0 && $qualified_count > $eligibleCount) {
    response([
        'success' => false,
        'message' => 'Qualified count cannot exceed the number of contestants in this round.'
    ]);
}

/*
Save qualified_count inside rounds table
*/
$stmt = $conn->prepare("
    UPDATE rounds
    SET qualified_count = ?
    WHERE id = ?
");

$stmt->bind_param("ii", $qualified_count, $round_id);

if ($stmt->execute()) {
    response([
        'success' => true,
        'message' => 'Qualified count saved successfully.'
    ]);
} else {
    response([
        'success' => false,
        'message' => 'Failed to save qualified count.'
    ]);
}

$stmt->close();
$conn->close();
?>
