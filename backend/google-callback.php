<?php
require_once __DIR__ . '/../config/session.php';
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Google\Client;

/**
 * Google OAuth callback controller.
 * Suggested location long-term: backend/controllers/auth/google_callback_controller.php
 */
function googleCallbackResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function usersHasIsActiveColumnGoogle(mysqli $conn): bool
{
    static $checked = false;
    static $exists = false;

    if ($checked) {
        return $exists;
    }

    $checked = true;
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'is_active'");
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    return $exists;
}

function hydrateJudgeSessionFromGoogle(mysqli $conn, int $userId, string $username, string $email): ?string
{
    $assignmentStmt = $conn->prepare('
        SELECT ja.pageant_id, p.title
        FROM judge_assignments ja
        INNER JOIN pageants p ON p.id = ja.pageant_id
        WHERE ja.judge_id = ?
        ORDER BY ja.assigned_at DESC, ja.id DESC
        LIMIT 1
    ');
    $assignmentStmt->bind_param('i', $userId);
    $assignmentStmt->execute();
    $assignment = $assignmentStmt->get_result()->fetch_assoc();
    $assignmentStmt->close();

    if (!$assignment) {
        return 'Judge account is not assigned to any pageant yet.';
    }

    $_SESSION['judge_id'] = $userId;
    $_SESSION['judge_name'] = $username;
    $_SESSION['judge_email'] = $email;
    $_SESSION['judge_pageant_id'] = (int) $assignment['pageant_id'];
    $_SESSION['judge_selected_pageant_id'] = (int) $assignment['pageant_id'];
    $_SESSION['judge_pageant_title'] = $assignment['title'];

    return null;
}

function clearAuthenticatedSession(): void
{
    unset(
        $_SESSION['user_id'],
        $_SESSION['username'],
        $_SESSION['logged_in'],
        $_SESSION['role'],
        $_SESSION['judge_id'],
        $_SESSION['judge_name'],
        $_SESSION['judge_email'],
        $_SESSION['judge_pageant_id'],
        $_SESSION['judge_selected_pageant_id'],
        $_SESSION['judge_pageant_title']
    );
}

function makeUsernameFromGoogleName(string $name): string
{
    $username = preg_replace('/[^a-zA-Z0-9_]/', '', strtolower($name));
    if (!$username) {
        return 'user_' . time();
    }

    return $username;
}

function findUserByEmail(mysqli $conn, string $email, bool $hasIsActiveColumn): ?array
{
    $select = $hasIsActiveColumn
        ? 'SELECT id, username, is_verified, role, is_active FROM users WHERE email = ? LIMIT 1'
        : 'SELECT id, username, is_verified, role, 1 AS is_active FROM users WHERE email = ? LIMIT 1';

    $stmt = $conn->prepare($select);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function createUnverifiedGoogleUser(mysqli $conn, string $email, string $name): void
{
    $username = makeUsernameFromGoogleName($name);

    $insert = $conn->prepare('INSERT INTO users (username, email, password, is_verified, created_at) VALUES (?, ?, NULL, 0, NOW())');
    $insert->bind_param('ss', $username, $email);
    $insert->execute();
    $insert->close();
}

function createAndStoreOtp(mysqli $conn, string $email): int
{
    $otp = rand(100000, 999999);
    $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    $delete = $conn->prepare('DELETE FROM otp_codes WHERE email = ?');
    $delete->bind_param('s', $email);
    $delete->execute();
    $delete->close();

    $insertOTP = $conn->prepare('INSERT INTO otp_codes (email, otp, expires_at) VALUES (?, ?, ?)');
    $insertOTP->bind_param('sss', $email, $otp, $expires_at);
    $insertOTP->execute();
    $insertOTP->close();

    return $otp;
}

function verifyGoogleCredential(?string $credential): ?array
{
    if (!$credential) {
        return null;
    }

    $client = new Client();
    $client->setClientId('1081958488568-ea470s2dcnsbp2avv66jue0litrpssq0.apps.googleusercontent.com');

    $payload = $client->verifyIdToken($credential);
    return $payload ?: null;
}

$data = json_decode(file_get_contents('php://input'), true);
$credential = $data['credential'] ?? null;

if (!$credential) {
    googleCallbackResponse([
        'status' => 'error',
        'message' => 'No Google credential received',
    ]);
}

$payload = verifyGoogleCredential($credential);
if (!$payload) {
    googleCallbackResponse([
        'status' => 'error',
        'message' => 'Invalid Google token',
    ]);
}

$email = $payload['email'];
$name = $payload['name'] ?? explode('@', $email)[0];
$hasIsActiveColumn = usersHasIsActiveColumnGoogle($conn);

$user = findUserByEmail($conn, $email, $hasIsActiveColumn);
$isNewUser = false;

if (!$user) {
    $isNewUser = true;
    createUnverifiedGoogleUser($conn, $email, $name);
} else {
    $user_id = (int) $user['id'];
    $username = $user['username'];
    $is_verified = (int) $user['is_verified'];
    $role = $user['role'] ?? 'organizer';
    $is_active = (int) ($user['is_active'] ?? 1);

    if ($is_verified === 1) {
        if ($role === 'organizer' && $is_active !== 1) {
            sendOrganizerActivationPaymentInstructions($email, $username);

            googleCallbackResponse([
                'status' => 'error',
                'message' => 'Your organizer account is still pending Super Admin activation. Please check your Gmail for the payment instructions before activation can be processed.',
            ]);
        }

        $_SESSION['user_id'] = $user_id;
        $_SESSION['username'] = $username;
        $_SESSION['logged_in'] = true;
        $_SESSION['role'] = $role;

        if ($role === 'judge') {
            $judgeSessionError = hydrateJudgeSessionFromGoogle($conn, $user_id, $username, $email);
            if ($judgeSessionError !== null) {
                clearAuthenticatedSession();
                googleCallbackResponse([
                    'status' => 'error',
                    'message' => $judgeSessionError,
                ]);
            }
        }

        googleCallbackResponse([
            'status' => 'success',
            'type' => 'existing',
            'role' => $role,
            'message' => 'Google login successful. Redirecting...',
        ]);
    }
}

$otp = createAndStoreOtp($conn, $email);
$_SESSION['temp_google_email'] = $email;

if (sendOTP($email, $otp)) {
    $_SESSION['otp_last_sent_at'] = time();

    googleCallbackResponse([
        'status' => 'otp_sent',
        'type' => $isNewUser ? 'new' : 'existing',
    ]);
}

googleCallbackResponse([
    'status' => 'error',
    'message' => 'Failed to send OTP',
]);
?>
