<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/user_security.php';

ensureTemporaryPasswordColumn($conn);

const SUPER_ADMIN_EMAIL = 'SuperAdminCrownScore@gmail.com';
const SUPER_ADMIN_PASSWORD = 'A1b2C3d4';

/**
 * Auth helpers.
 * Suggested location long-term: backend/services/auth_service.php
 */
function jsonAuthResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function usersHasIsActiveColumnLogin(mysqli $conn): bool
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

function isSuperAdminCredential(string $email, string $password): bool
{
    return strcasecmp($email, SUPER_ADMIN_EMAIL) === 0 && hash_equals(SUPER_ADMIN_PASSWORD, $password);
}

function setSuperAdminSession(): void
{
    $_SESSION['super_admin_email'] = SUPER_ADMIN_EMAIL;
    $_SESSION['username'] = 'Super Admin';
    $_SESSION['logged_in'] = true;
    $_SESSION['role'] = 'super_admin';
}

function fetchUserByEmail(mysqli $conn, string $email): ?array
{
    $select = usersHasIsActiveColumnLogin($conn)
        ? 'SELECT id, username, email, password, is_verified, role, is_active, temporary_password_required FROM users WHERE email = ? LIMIT 1'
        : 'SELECT id, username, email, password, is_verified, role, 1 AS is_active, temporary_password_required FROM users WHERE email = ? LIMIT 1';

    $stmt = $conn->prepare($select);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $user ?: null;
}

function fetchLatestJudgeAssignment(mysqli $conn, int $judgeId): ?array
{
    $stmt = $conn->prepare('
        SELECT ja.pageant_id, p.title
        FROM judge_assignments ja
        INNER JOIN pageants p ON p.id = ja.pageant_id
        WHERE ja.judge_id = ?
        ORDER BY ja.assigned_at DESC, ja.id DESC
        LIMIT 1
    ');
    $stmt->bind_param('i', $judgeId);
    $stmt->execute();
    $assignment = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $assignment ?: null;
}

function setAuthenticatedUserSession(array $user): void
{
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['logged_in'] = true;
    $_SESSION['role'] = $user['role'];
}

function setJudgeSession(array $user, array $assignment): void
{
    $_SESSION['judge_id'] = (int) $user['id'];
    $_SESSION['judge_name'] = $user['username'];
    $_SESSION['judge_email'] = $user['email'];
    $_SESSION['judge_pageant_id'] = (int) $assignment['pageant_id'];
    $_SESSION['judge_selected_pageant_id'] = (int) $assignment['pageant_id'];
    $_SESSION['judge_pageant_title'] = $assignment['title'];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonAuthResponse([
        'status' => 'error',
        'message' => 'Invalid request method.',
    ]);
}

$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    jsonAuthResponse([
        'status' => 'error',
        'message' => 'All fields are required.',
    ]);
}

if (isSuperAdminCredential($email, $password)) {
    setSuperAdminSession();
    jsonAuthResponse([
        'status' => 'success',
        'message' => 'Super Admin login successful!',
        'role' => 'super_admin',
    ]);
}

$user = fetchUserByEmail($conn, $email);

if ($user && (int) $user['is_verified'] === 0) {
    jsonAuthResponse([
        'status' => 'error',
        'message' => 'Please verify your email before logging in.',
    ]);
}

if (!$user || empty($user['password']) || !password_verify($password, $user['password'])) {
    jsonAuthResponse([
        'status' => 'error',
        'message' => 'Invalid email or password.',
    ]);
}

if ($user['role'] === 'organizer' && (int) ($user['is_active'] ?? 1) !== 1) {
    sendOrganizerActivationPaymentInstructions($user['email'], $user['username']);

    jsonAuthResponse([
        'status' => 'error',
        'message' => 'Your organizer account is still pending Super Admin activation. Please check your Gmail for the payment instructions before activation can be processed.',
    ]);
}

setAuthenticatedUserSession($user);

$_SESSION['temporary_password_required'] = (int) ($user['temporary_password_required'] ?? 0);

if ($user['role'] === 'judge') {
    $assignment = fetchLatestJudgeAssignment($conn, (int) $user['id']);
    if (!$assignment) {
        jsonAuthResponse([
            'status' => 'error',
            'message' => 'Judge account is not assigned to any pageant yet.',
        ]);
    }

    setJudgeSession($user, $assignment);
}

jsonAuthResponse([
    'status' => 'success',
    'message' => (int) ($user['temporary_password_required'] ?? 0) === 1
        ? 'Temporary password accepted. Please create a new password before continuing.'
        : 'Login successful!',
    'role' => $user['role'],
    'temporary_password_required' => (int) ($user['temporary_password_required'] ?? 0) === 1,
    'redirect_url' => (int) ($user['temporary_password_required'] ?? 0) === 1 ? 'change-password.php' : null,
]);
?>
