<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

// Rounds + criteria list controller. Suggested location long-term: backend/controllers/rounds/get_rounds_criteria_controller.php
function getRoundsCriteriaResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

$organizerId = requireOrganizerSession();
$pageant_id = intval($_GET['pageant_id'] ?? 0);

if ($pageant_id <= 0) {
    getRoundsCriteriaResponse(['success' => false, 'message' => 'Invalid pageant id']);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

$stmt = $conn->prepare('
    SELECT r.id AS round_id, r.name AS round_name, r.round_order, r.qualified_count, c.id AS criteria_id, c.criteria_name, c.percentage
    FROM rounds r
    LEFT JOIN criteria c ON c.round_id = r.id
    WHERE r.pageant_id = ?
    ORDER BY r.round_order ASC, c.id ASC
');
$stmt->bind_param('i', $pageant_id);
$stmt->execute();
$result = $stmt->get_result();

$rounds = [];
while ($row = $result->fetch_assoc()) {
    $roundId = (int) $row['round_id'];

    if (!isset($rounds[$roundId])) {
        $rounds[$roundId] = [
            'id' => $roundId,
            'name' => $row['round_name'],
            'round_order' => (int) $row['round_order'],
            'qualified_count' => $row['qualified_count'] !== null ? (int) $row['qualified_count'] : null,
            'total_percentage' => 0,
            'criteria' => [],
        ];
    }

    if ($row['criteria_id'] !== null) {
        $percentage = (float) $row['percentage'];
        $rounds[$roundId]['criteria'][] = [
            'id' => (int) $row['criteria_id'],
            'name' => $row['criteria_name'],
            'percentage' => $percentage,
        ];
        $rounds[$roundId]['total_percentage'] += $percentage;
    }
}

$stmt->close();

getRoundsCriteriaResponse([
    'success' => true,
    'rounds' => array_values($rounds),
]);
?>
