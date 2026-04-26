<?php
require_once __DIR__ . '/../config/session.php';
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

/**
 * OTP verification helpers.
 * Suggested location long-term: backend/services/registration_verification_service.php
 */
function otpResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function usersHasIsActiveColumnVerify(mysqli $conn): bool
{
    $columnResult = $conn->query("SHOW COLUMNS FROM users LIKE 'is_active'");
    $exists = $columnResult instanceof mysqli_result && $columnResult->num_rows > 0;

    if ($columnResult instanceof mysqli_result) {
        $columnResult->free();
    }

    return $exists;
}

function fetchOtpRowByEmail(mysqli $conn, string $email): ?array
{
    $stmt = $conn->prepare('SELECT otp, expires_at FROM otp_codes WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function fetchOrganizerNameByEmail(mysqli $conn, string $email): string
{
    $stmt = $conn->prepare('SELECT username FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row['username'] ?? $email;
}

function clearOtpByEmail(mysqli $conn, string $email): void
{
    $stmt = $conn->prepare('DELETE FROM otp_codes WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->close();
}

function activateGoogleVerifiedOrganizer(mysqli $conn, string $email, bool $hasIsActiveColumn): void
{
    if ($hasIsActiveColumn) {
        $update = $conn->prepare("UPDATE users SET role = 'organizer', is_verified = 1, is_active = 0, temporary_password_required = 0 WHERE email = ?");
    } else {
        $update = $conn->prepare("UPDATE users SET role = 'organizer', is_verified = 1, temporary_password_required = 0 WHERE email = ?");
    }

    $update->bind_param('s', $email);
    $update->execute();
    $update->close();
}

function createManualSignupUserAndDeactivate(mysqli $conn, string $username, string $email, string $password, bool $hasIsActiveColumn): void
{
    $lookup = $conn->prepare('SELECT id, role FROM users WHERE email = ? LIMIT 1');
    $lookup->bind_param('s', $email);
    $lookup->execute();
    $existingUser = $lookup->get_result()->fetch_assoc();
    $lookup->close();

    if ($existingUser) {
        if ($hasIsActiveColumn) {
            $update = $conn->prepare("UPDATE users SET username = ?, password = ?, role = 'organizer', is_verified = 1, is_active = 0, temporary_password_required = 0 WHERE email = ?");
        } else {
            $update = $conn->prepare("UPDATE users SET username = ?, password = ?, role = 'organizer', is_verified = 1, temporary_password_required = 0 WHERE email = ?");
        }

        $update->bind_param('sss', $username, $password, $email);
        $update->execute();
        $update->close();
        return;
    }

    if ($hasIsActiveColumn) {
        $create = $conn->prepare("INSERT INTO users (username, email, password, role, is_verified, is_active, temporary_password_required, created_at) VALUES (?, ?, ?, 'organizer', 1, 0, 0, NOW())");
    } else {
        $create = $conn->prepare("INSERT INTO users (username, email, password, role, is_verified, temporary_password_required, created_at) VALUES (?, ?, ?, 'organizer', 1, 0, NOW())");
    }
    $create->bind_param('sss', $username, $email, $password);
    $create->execute();
    $create->close();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    otpResponse(['status' => 'error', 'message' => 'Invalid request']);
}

$otp = trim($_POST['otp'] ?? '');
if ($otp === '') {
    otpResponse(['status' => 'error', 'message' => 'OTP required']);
}

$isManual = isset($_SESSION['temp_user']);
$isGoogle = isset($_SESSION['temp_google_email']);

if (!$isManual && !$isGoogle) {
    otpResponse([
        'status' => 'error',
        'message' => 'Session expired. Please register again.',
    ]);
}

$email = $isManual ? $_SESSION['temp_user']['email'] : $_SESSION['temp_google_email'];
$otpRow = fetchOtpRowByEmail($conn, $email);

if (!$otpRow) {
    otpResponse([
        'status' => 'error',
        'message' => 'OTP not found',
    ]);
}

if ((string) $otpRow['otp'] !== (string) $otp) {
    otpResponse([
        'status' => 'error',
        'message' => 'Invalid OTP',
    ]);
}

if (strtotime($otpRow['expires_at']) < time()) {
    otpResponse([
        'status' => 'error',
        'message' => 'OTP expired',
    ]);
}

$hasIsActiveColumn = usersHasIsActiveColumnVerify($conn);
$registrationSource = $isManual ? 'manual signup' : 'Google signup';
$organizerName = '';

if ($isManual) {
    $username = $_SESSION['temp_user']['username'];
    $password = $_SESSION['temp_user']['password'];
    $organizerName = $username;

    createManualSignupUserAndDeactivate($conn, $username, $email, $password, $hasIsActiveColumn);
    unset($_SESSION['temp_user']);
}

if ($isGoogle) {
    activateGoogleVerifiedOrganizer($conn, $email, $hasIsActiveColumn);
    $organizerName = fetchOrganizerNameByEmail($conn, $email);
    unset($_SESSION['temp_google_email']);
}

unset($_SESSION['otp_last_sent_at']);

if ($organizerName === '') {
    $organizerName = fetchOrganizerNameByEmail($conn, $email);
}

clearOtpByEmail($conn, $email);
sendSuperAdminOrganizerInterestNotice($organizerName, $email, $registrationSource);

otpResponse([
    'status' => 'success',
    'message' => 'OTP verified successfully. Your organizer account is now waiting for Super Admin activation before you can log in.',
]);
?>
