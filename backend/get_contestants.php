<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';
require_once 'round_progression.php';

header('Content-Type: application/json');

function getContestantsResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();

$pageant_id = intval($_GET['pageant_id'] ?? 0);
$current_round_id = intval($_GET['round_id'] ?? 0);

if ($pageant_id <= 0) {
    getContestantsResponse([
        'success' => false,
        'message' => 'Missing pageant_id'
    ]);
}

if ($current_round_id <= 0) {
    getContestantsResponse([
        'success' => false,
        'message' => 'Missing round_id'
    ]);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

$currentRound = rpFetchRoundRecord($conn, $pageant_id, $current_round_id);
if (!$currentRound) {
    getContestantsResponse([
        'success' => false,
        'message' => 'Round not found'
    ]);
}

$eligibleContestantIds = rpFetchEligibleContestantIdsForRound($conn, $pageant_id, $current_round_id);
if (empty($eligibleContestantIds)) {
    getContestantsResponse([
        'success' => true,
        'contestants' => []
    ]);
}

$placeholders = implode(',', array_fill(0, count($eligibleContestantIds), '?'));
$types = 'i' . str_repeat('i', count($eligibleContestantIds));
$params = array_merge([$pageant_id], $eligibleContestantIds);

$stmt = $conn->prepare("
    SELECT
        id,
        contestant_number,
        full_name,
        nickname,
        age,
        representing,
        photo_path,
        hometown,
        talent,
        advocacy,
        biography
    FROM contestants
    WHERE pageant_id = ?
      AND id IN ($placeholders)
    ORDER BY contestant_number ASC, id ASC
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$contestants = [];

while ($row = $result->fetch_assoc()) {
    $row['photo_url'] = !empty($row['photo_path'])
        ? '../' . ltrim($row['photo_path'], '/')
        : null;

    $contestants[] = $row;
}

$stmt->close();

getContestantsResponse([
    'success' => true,
    'contestants' => $contestants
]);
?>
