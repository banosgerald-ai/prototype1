<?php
require_once __DIR__ . '/../config/session.php';

/**
 * Organizer access guard for admin pages.
 * Suggested location long-term: backend/middleware/organizer_auth_guard.php
 */
function redirectToLoginAndExit(): void
{
    header('Location: ../html/login.php');
    exit;
}

function redirectToJudgeDashboardAndExit(): void
{
    header('Location: ../judge/dashboard.php');
    exit;
}

function redirectToChangePasswordAndExit(): void
{
    header('Location: ../html/change-password.php');
    exit;
}

function destroySessionAndRedirectToLogin(): void
{
    $_SESSION = [];
    session_destroy();
    redirectToLoginAndExit();
}

function usersHasIsActiveColumnAuth(mysqli $conn): bool
{
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'is_active'");
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    return $exists;
}

$role = $_SESSION['role'] ?? '';
if ($role === 'super_admin') {
    return;
}

if (!isset($_SESSION['user_id'])) {
    redirectToLoginAndExit();
}

if ($role === 'judge') {
    redirectToJudgeDashboardAndExit();
}

if ($role !== 'organizer') {
    redirectToLoginAndExit();
}

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/user_security.php';

$userId = (int) ($_SESSION['user_id'] ?? 0);
ensureTemporaryPasswordColumn($conn);

if (!usersHasIsActiveColumnAuth($conn)) {
    return;
}

$stmt = $conn->prepare('SELECT role, is_active, temporary_password_required FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    destroySessionAndRedirectToLogin();
}

if ($user['role'] === 'judge') {
    redirectToJudgeDashboardAndExit();
}

if ($user['role'] === 'organizer' && (int) $user['is_active'] !== 1) {
    destroySessionAndRedirectToLogin();
}

$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
if (
    $user['role'] === 'organizer'
    && (int) ($user['temporary_password_required'] ?? 0) === 1
    && $currentScript !== 'change-password.php'
) {
    $_SESSION['temporary_password_required'] = 1;
    redirectToChangePasswordAndExit();
}
?>
