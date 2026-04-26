<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db_connect.php';
require_once 'auth_check.php';

header('Content-Type: application/json');

// Judge activity monitor controller. Suggested location long-term: backend/controllers/judges/get_judge_activity_controller.php
function judgeActivityResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function judgeActivityTableExistsForMonitor(mysqli $conn): bool
{
    static $checked = false;
    static $exists = false;

    if ($checked) {
        return $exists;
    }

    $checked = true;
    $result = $conn->query("SHOW TABLES LIKE 'judge_activity'");
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    return $exists;
}

function prepareJudgeActivityStatement(mysqli $conn, bool $hasJudgeActivityTable): mysqli_stmt
{
    if ($hasJudgeActivityTable) {
        return $conn->prepare("\n            SELECT\n                u.id AS judge_id,\n                u.username AS judge_name,\n                u.email,\n                COALESCE(ja.status, 'waiting') AS activity_status,\n                ja.last_update,\n                c.id AS contestant_id,\n                c.contestant_number,\n                c.full_name AS contestant_name\n            FROM judge_assignments assigns\n            INNER JOIN users u ON u.id = assigns.judge_id\n            LEFT JOIN judge_activity ja\n                ON ja.judge_id = assigns.judge_id\n               AND ja.pageant_id = assigns.pageant_id\n            LEFT JOIN contestants c ON c.id = ja.current_contestant_id\n            WHERE assigns.pageant_id = ?\n            ORDER BY u.username ASC\n        ");
    }

    return $conn->prepare("\n        SELECT\n            u.id AS judge_id,\n            u.username AS judge_name,\n            u.email,\n            'waiting' AS activity_status,\n            NULL AS last_update,\n            NULL AS contestant_id,\n            NULL AS contestant_number,\n            NULL AS contestant_name\n        FROM judge_assignments assigns\n        INNER JOIN users u ON u.id = assigns.judge_id\n        WHERE assigns.pageant_id = ?\n        ORDER BY u.username ASC\n    ");
}

$pageant_id = intval($_GET['pageant_id'] ?? 0);
if ($pageant_id <= 0) {
    judgeActivityResponse([
        'success' => false,
        'message' => 'Invalid pageant id',
    ]);
}

try {
    $stmt = prepareJudgeActivityStatement($conn, judgeActivityTableExistsForMonitor($conn));
    $stmt->bind_param('i', $pageant_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $judges = [];
    while ($row = $result->fetch_assoc()) {
        $judges[] = [
            'judge_id' => (int) $row['judge_id'],
            'judge_name' => $row['judge_name'],
            'email' => $row['email'],
            'status' => $row['activity_status'] ?: 'waiting',
            'last_update' => $row['last_update'],
            'current_contestant' => $row['contestant_id']
                ? [
                    'id' => (int) $row['contestant_id'],
                    'number' => $row['contestant_number'],
                    'name' => $row['contestant_name'],
                ]
                : null,
        ];
    }

    $stmt->close();

    judgeActivityResponse([
        'success' => true,
        'judges' => $judges,
        'server_time' => date('Y-m-d H:i:s'),
    ]);
} catch (Throwable $e) {
    judgeActivityResponse([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>