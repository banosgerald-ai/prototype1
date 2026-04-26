<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once '../config/mail.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

// Judge password reset controller. Suggested location long-term: backend/controllers/judges/reset_judge_password_controller.php
function resetJudgePasswordResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function fetchAssignedJudgeInfo(mysqli $conn, int $judgeId, int $pageantId): ?array
{
    $stmt = $conn->prepare("\n        SELECT u.username, u.email\n        FROM users u\n        INNER JOIN judge_assignments ja ON ja.judge_id = u.id\n        WHERE u.id = ? AND ja.pageant_id = ? AND u.role = 'judge'\n        LIMIT 1\n    ");
    $stmt->bind_param('ii', $judgeId, $pageantId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

$organizerId = requireOrganizerSession();
$judge_id = intval($_POST['judge_id'] ?? 0);
$pageant_id = intval($_POST['pageant_id'] ?? 0);

if ($judge_id <= 0 || $pageant_id <= 0) {
    resetJudgePasswordResponse(['success' => false, 'message' => 'Missing required fields']);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

$judge = fetchAssignedJudgeInfo($conn, $judge_id, $pageant_id);
if (!$judge) {
    resetJudgePasswordResponse(['success' => false, 'message' => 'Judge not found']);
}

$new_password = substr(md5(rand()), 0, 8);
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

$update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
$update->bind_param('si', $hashed_password, $judge_id);

if (!$update->execute()) {
    $update->close();
    resetJudgePasswordResponse(['success' => false, 'message' => 'Failed to update password']);
}

$update->close();

$name = $judge['username'];
$email = $judge['email'];
$email_sent = false;
if ($email) {
    $email_sent = sendJudgeCredentials($email, $name, $new_password);
}

resetJudgePasswordResponse([
    'success' => true,
    'judge_name' => $name,
    'email' => $email,
    'new_password' => $new_password,
    'email_sent' => $email_sent,
]);
?>