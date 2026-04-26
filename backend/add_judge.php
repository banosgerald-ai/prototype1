<?php
require_once __DIR__ . '/../config/session.php';
require_once '../config/db.php';
require_once '../config/mail.php';
require_once 'pageant_access.php';

header('Content-Type: application/json');

/**
 * Judge management helpers.
 * Suggested location long-term: backend/services/judge_management_service.php
 */
function judgeResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function findUserByEmail(mysqli $conn, string $email): ?array
{
    $stmt = $conn->prepare('SELECT id, role FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

function upsertJudgeUser(mysqli $conn, string $name, string $email, string $hashedPassword): int
{
    $existingUser = null;

    if ($email !== '') {
        $existingUser = findUserByEmail($conn, $email);
    }

    if ($existingUser) {
        if (strtolower((string) ($existingUser['role'] ?? '')) !== 'judge') {
            judgeResponse(['success' => false, 'message' => 'That email is already linked to a non-judge account. Please use a different email for the judge account.']);
        }

        $existingId = (int) $existingUser['id'];
        $update = $conn->prepare("UPDATE users SET username = ?, password = ?, role = 'judge', is_verified = 1 WHERE id = ?");
        $update->bind_param('ssi', $name, $hashedPassword, $existingId);

        if (!$update->execute()) {
            $error = $update->error ?: 'Failed to update judge account';
            $update->close();
            judgeResponse(['success' => false, 'message' => $error]);
        }

        $update->close();
        return $existingId;
    }

    $insert = $conn->prepare("INSERT INTO users (username, email, password, role, is_verified, created_at) VALUES (?, ?, ?, 'judge', 1, NOW())");
    $insert->bind_param('sss', $name, $email, $hashedPassword);

    if (!$insert->execute()) {
        $message = $insert->error ?: 'Failed to create judge account';
        if ((int) $insert->errno === 1062) {
            $message = 'That email is already being used by another account';
        }
        $insert->close();
        judgeResponse(['success' => false, 'message' => $message]);
    }

    $judgeId = (int) $insert->insert_id;
    $insert->close();

    return $judgeId;
}

function cleanupDuplicateAssignments(mysqli $conn, int $pageantId): void
{
    $cleanup = $conn->prepare('DELETE ja1 FROM judge_assignments ja1 INNER JOIN judge_assignments ja2 ON ja1.judge_id = ja2.judge_id AND ja1.pageant_id = ja2.pageant_id AND ja1.id > ja2.id WHERE ja1.pageant_id = ?');
    $cleanup->bind_param('i', $pageantId);
    $cleanup->execute();
    $cleanup->close();
}

function judgeAssignmentExists(mysqli $conn, int $judgeId, int $pageantId): bool
{
    $stmt = $conn->prepare('SELECT id FROM judge_assignments WHERE judge_id = ? AND pageant_id = ? LIMIT 1');
    $stmt->bind_param('ii', $judgeId, $pageantId);
    $stmt->execute();
    $exists = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $exists;
}

function createJudgeAssignment(mysqli $conn, int $judgeId, int $pageantId): void
{
    $link = $conn->prepare('INSERT INTO judge_assignments (judge_id, pageant_id) VALUES (?, ?)');
    $link->bind_param('ii', $judgeId, $pageantId);

    if (!$link->execute()) {
        $message = $link->error ?: 'Failed to assign judge to pageant';
        $link->close();
        judgeResponse(['success' => false, 'message' => $message]);
    }

    $link->close();
}

$organizerId = requireOrganizerSession();
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$pageant_id = intval($_POST['pageant_id'] ?? 0);

if ($name === '' || $pageant_id <= 0) {
    judgeResponse(['success' => false, 'message' => 'Missing required fields']);
}

requirePageantOwnership($conn, $pageant_id, $organizerId);

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    judgeResponse(['success' => false, 'message' => 'Please enter a valid email address']);
}

$temp_password = substr(md5(rand()), 0, 8);
$hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);

$judge_id = upsertJudgeUser($conn, $name, $email, $hashed_password);
cleanupDuplicateAssignments($conn, $pageant_id);

$assignmentAlreadyExists = judgeAssignmentExists($conn, $judge_id, $pageant_id);
if (!$assignmentAlreadyExists) {
    createJudgeAssignment($conn, $judge_id, $pageant_id);
}

$email_sent = false;
if ($email !== '') {
    $email_sent = sendJudgeCredentials($email, $name, $temp_password);
    if (!$email_sent) {
        judgeResponse([
            'success' => false,
            'message' => 'Judge account was created, but the email with login credentials could not be sent.',
        ]);
    }
}

judgeResponse([
    'success' => true,
    'judge_id' => $judge_id,
    'temp_password' => $temp_password,
    'email_sent' => $email_sent,
    'already_assigned' => $assignmentAlreadyExists,
    'message' => $assignmentAlreadyExists
        ? 'Judge is already assigned to this pageant.'
        : ($email !== '' ? 'Judge saved and login credentials were sent to the email address.' : 'Judge saved successfully.'),
]);
?>
