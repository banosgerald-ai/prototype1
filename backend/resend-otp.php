<?php
require_once __DIR__ . '/../config/session.php';
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

const OTP_RESEND_COOLDOWN_SECONDS = 180;

function resendOtpResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function getPendingOtpEmail(): ?string
{
    if (isset($_SESSION['temp_user']['email'])) {
        return $_SESSION['temp_user']['email'];
    }

    if (isset($_SESSION['temp_google_email'])) {
        return $_SESSION['temp_google_email'];
    }

    return null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    resendOtpResponse(['status' => 'error', 'message' => 'Invalid request']);
}

$email = getPendingOtpEmail();
if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    resendOtpResponse([
        'status' => 'error',
        'message' => 'OTP session expired. Please sign up again.',
    ]);
}

$lastSentAt = (int) ($_SESSION['otp_last_sent_at'] ?? 0);
$remainingSeconds = OTP_RESEND_COOLDOWN_SECONDS - (time() - $lastSentAt);

if ($lastSentAt > 0 && $remainingSeconds > 0) {
    resendOtpResponse([
        'status' => 'cooldown',
        'message' => 'Please wait before requesting another code.',
        'remaining_seconds' => $remainingSeconds,
    ]);
}

$otp = (string) random_int(100000, 999999);
$expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));

$delete = $conn->prepare('DELETE FROM otp_codes WHERE email = ?');
$delete->bind_param('s', $email);
$delete->execute();
$delete->close();

$insert = $conn->prepare('INSERT INTO otp_codes (email, otp, expires_at) VALUES (?, ?, ?)');
$insert->bind_param('sss', $email, $otp, $expiresAt);
$insert->execute();
$insert->close();

if (!sendOTP($email, $otp)) {
    resendOtpResponse([
        'status' => 'error',
        'message' => 'Failed to resend OTP. Please try again.',
    ]);
}

$_SESSION['otp_last_sent_at'] = time();

resendOtpResponse([
    'status' => 'otp_sent',
    'message' => 'A new OTP was sent to your email.',
    'remaining_seconds' => OTP_RESEND_COOLDOWN_SECONDS,
]);
?>
