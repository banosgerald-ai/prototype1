<?php

require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

function response(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_GET['pageant_id'] ?? 0);

if ($pageant_id <= 0) {
    response([
        'success' => false,
        'message' => 'Missing pageant_id'
    ]);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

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
    ORDER BY contestant_number ASC
");

$stmt->bind_param("i", $pageant_id);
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

response([
    'success' => true,
    'contestants' => $contestants
]);
?>