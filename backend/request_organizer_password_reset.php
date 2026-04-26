<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/organizer_password_resets.php';

ensureOrganizerPasswordResetRequestsTable($conn);

function redirectForgotPassword(string $type, string $message): void
{
    $_SESSION['forgot_password_flash'] = [
        'type' => $type,
        'message' => $message,
    ];

    header('Location: ../html/forgot-password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../html/forgot-password.php');
    exit;
}

$action = trim($_POST['action'] ?? 'send_otp');
$email = strtolower(trim($_POST['email'] ?? ''));
$reason = trim($_POST['reason'] ?? '');
$otp = trim($_POST['otp'] ?? '');

$_SESSION['forgot_password_old'] = [
    'email' => $email,
    'reason' => $reason,
];

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectForgotPassword('danger', 'Please enter a valid organizer email address.');
}

$organizerSelect = usersHasIsActiveColumnForPasswordReset($conn)
    ? "SELECT id, username, email, is_verified, role, is_active FROM users WHERE email = ? AND role = 'organizer' LIMIT 1"
    : "SELECT id, username, email, is_verified, role, 1 AS is_active FROM users WHERE email = ? AND role = 'organizer' LIMIT 1";

$stmt = $conn->prepare($organizerSelect);
$stmt->bind_param('s', $email);
$stmt->execute();
$organizer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$organizer) {
    redirectForgotPassword('danger', 'We could not find an organizer account with that email.');
}

if ((int) ($organizer['is_verified'] ?? 0) !== 1) {
    redirectForgotPassword('danger', 'This organizer account is not verified yet.');
}

if ((int) ($organizer['is_active'] ?? 1) !== 1) {
    redirectForgotPassword('danger', 'This organizer account is not active yet. Please wait for Super Admin activation.');
}

if (fetchPendingOrganizerPasswordRequest($conn, (int) $organizer['id'])) {
    redirectForgotPassword('warning', 'A password reset request for this organizer is already waiting for Super Admin review.');
}

if ($action === 'send_otp') {
    $generatedOtp = (string) random_int(100000, 999999);

    $_SESSION['organizer_password_reset_pending'] = [
        'organizer_id' => (int) $organizer['id'],
        'organizer_name' => (string) $organizer['username'],
        'organizer_email' => (string) $organizer['email'],
        'reason' => $reason,
        'otp' => $generatedOtp,
        'expires_at' => time() + 300,
    ];
    $_SESSION['forgot_password_step'] = 'verify';

    if (!sendOTP($organizer['email'], $generatedOtp)) {
        unset($_SESSION['organizer_password_reset_pending'], $_SESSION['forgot_password_step']);
        redirectForgotPassword('danger', 'The OTP email could not be sent right now. Please try again.');
    }

    redirectForgotPassword('success', 'A 6-digit OTP was sent to your email. Enter it below to submit your reset request.');
}

if ($action !== 'verify_otp') {
    redirectForgotPassword('danger', 'Invalid password reset action.');
}

$pending = $_SESSION['organizer_password_reset_pending'] ?? null;
if (
    !is_array($pending)
    || (int) ($pending['organizer_id'] ?? 0) !== (int) $organizer['id']
    || strtolower((string) ($pending['organizer_email'] ?? '')) !== strtolower((string) $organizer['email'])
) {
    unset($_SESSION['organizer_password_reset_pending'], $_SESSION['forgot_password_step']);
    redirectForgotPassword('danger', 'Your OTP session expired. Please request a new OTP.');
}

if ($otp === '' || !preg_match('/^\d{6}$/', $otp)) {
    $_SESSION['forgot_password_step'] = 'verify';
    redirectForgotPassword('danger', 'Please enter the 6-digit OTP sent to your email.');
}

if ((int) ($pending['expires_at'] ?? 0) < time() || !hash_equals((string) ($pending['otp'] ?? ''), $otp)) {
    $_SESSION['forgot_password_step'] = 'verify';
    redirectForgotPassword('danger', 'Invalid or expired OTP. Please request a new code and try again.');
}

$organizerId = (int) $organizer['id'];
$organizerName = (string) $organizer['username'];
$organizerEmail = (string) $organizer['email'];

$insert = $conn->prepare("
    INSERT INTO organizer_password_reset_requests
        (organizer_id, organizer_name, organizer_email, reason)
    VALUES (?, ?, ?, ?)
");
$finalReason = (string) ($pending['reason'] ?? $reason);
$insert->bind_param('isss', $organizerId, $organizerName, $organizerEmail, $finalReason);
$ok = $insert->execute();
$insert->close();

unset($_SESSION['forgot_password_old'], $_SESSION['organizer_password_reset_pending'], $_SESSION['forgot_password_step']);

if (!$ok) {
    redirectForgotPassword('danger', 'The request could not be submitted right now. Please try again.');
}

redirectForgotPassword('success', 'Your password reset request has been submitted. Please wait for the Super Admin to review it.');
?>
