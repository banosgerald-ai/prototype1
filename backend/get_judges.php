<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

// Judge list controller. Suggested location long-term: backend/controllers/judges/get_judges_controller.php
function getJudgesResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_GET['pageant_id'] ?? 0);

if ($pageant_id <= 0) {
    getJudgesResponse(['success' => false, 'message' => 'Missing pageant_id']);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

$cleanup = $conn->prepare('DELETE ja1 FROM judge_assignments ja1 INNER JOIN judge_assignments ja2 ON ja1.judge_id = ja2.judge_id AND ja1.pageant_id = ja2.pageant_id AND ja1.id > ja2.id WHERE ja1.pageant_id = ?');
$cleanup->bind_param('i', $pageant_id);
$cleanup->execute();
$cleanup->close();

$stmt = $conn->prepare('
    SELECT u.id, u.username, u.email
    FROM judge_assignments ja
    INNER JOIN users u ON u.id = ja.judge_id
    WHERE ja.pageant_id = ?
    GROUP BY u.id, u.username, u.email
    ORDER BY u.username ASC
');
$stmt->bind_param('i', $pageant_id);
$stmt->execute();
$result = $stmt->get_result();

$judges = [];
while ($row = $result->fetch_assoc()) {
    $judges[] = [
        'id' => $row['id'],
        'name' => $row['username'],
        'email' => $row['email'],
    ];
}

$stmt->close();

getJudgesResponse([
    'success' => true,
    'judges' => $judges,
]);
?>