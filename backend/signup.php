<?php
require_once __DIR__ . '/../config/session.php';
header('Content-Type: application/json');

require_once '../config/db.php';
require_once '../config/mail.php';

// Signup controller. Suggested location long-term: backend/controllers/auth/signup_controller.php
function signupResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    signupResponse(['status' => 'error', 'message' => 'Invalid request']);
}

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$confirmPassword = trim($_POST['confirmPassword'] ?? '');

if (!$username || !$email || !$password || !$confirmPassword) {
    signupResponse(['status' => 'error', 'message' => 'All fields are required']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    signupResponse(['status' => 'error', 'message' => 'Invalid email']);
}

if ($password !== $confirmPassword) {
    signupResponse(['status' => 'error', 'message' => 'Passwords do not match']);
}

if (strlen($password) < 8) {
    signupResponse(['status' => 'error', 'message' => 'Password too short']);
}

$check = $conn->prepare('SELECT id, email, username, role FROM users WHERE email = ? OR username = ?');
$check->bind_param('ss', $email, $username);
$check->execute();
$result = $check->get_result();

while ($row = $result->fetch_assoc()) {
    $sameEmail = strcasecmp((string) $row['email'], $email) === 0;
    $sameUsername = strcasecmp((string) $row['username'], $username) === 0;
    $role = strtolower((string) ($row['role'] ?? ''));

    if ($sameUsername) {
        $check->close();
        signupResponse(['status' => 'error', 'message' => 'Username already exists']);
    }

    if ($sameEmail && $role !== 'judge') {
        $check->close();
        signupResponse(['status' => 'error', 'message' => 'Email already exists']);
    }
}
$check->close();

$otp = rand(100000, 999999);
$expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

$delete = $conn->prepare('DELETE FROM otp_codes WHERE email = ?');
$delete->bind_param('s', $email);
$delete->execute();
$delete->close();

$insert = $conn->prepare('INSERT INTO otp_codes (email, otp, expires_at) VALUES (?, ?, ?)');
$insert->bind_param('sss', $email, $otp, $expires_at);
$insert->execute();
$insert->close();

$_SESSION['temp_user'] = [
    'username' => $username,
    'email' => $email,
    'password' => password_hash($password, PASSWORD_DEFAULT),
];

if (sendOTP($email, $otp)) {
    $_SESSION['otp_last_sent_at'] = time();

    signupResponse([
        'status' => 'otp_sent',
        'message' => 'OTP sent to your email',
    ]);
}

signupResponse([
    'status' => 'error',
    'message' => 'Failed to send OTP',
]);
?>
