<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

const SYSTEM_MAIL_ADDRESS = 'banosgerald@gmail.com';
const SYSTEM_MAIL_NAME = 'Pageant System';
const SUPER_ADMIN_NOTIFY_EMAIL = 'banosgerald@gmail.com';
const SUPER_ADMIN_NOTIFY_NAME = 'Gerald Banos';

function createMailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = SYSTEM_MAIL_ADDRESS;
    $mail->Password = 'sxmcyyguosgxhsui';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->setFrom(SYSTEM_MAIL_ADDRESS, SYSTEM_MAIL_NAME);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    return $mail;
}

function sendOTP($email, $otp)
{
    try {
        $mail = createMailer();
        $mail->addAddress($email);
        $mail->Subject = 'Your OTP Code';
        $mail->Body = "
            <h2>Your OTP Code</h2>
            <p>Your verification code is:</p>
            <h1>{$otp}</h1>
            <p>This code expires in 5 minutes.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function sendJudgeCredentials($email, $name, $password)
{
    try {
        $mail = createMailer();
        $mail->addAddress($email, $name);
        $mail->Subject = 'Judge Account Credentials';
        $mail->Body = "
            <h2>Judge Account Created</h2>
            <p>Hello <b>{$name}</b>,</p>
            <p>You have been assigned as a judge in the Pageant System.</p>
            <p>Use these credentials to log in:</p>
            <p><b>Email:</b> {$email}</p>
            <p><b>Password:</b> {$password}</p>
            <p>
                <a href='http://localhost/prototype/html/login.php'>
                    Login to Pageant System
                </a>
            </p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function sendOrganizerPasswordResetTemporaryPassword(string $email, string $name, string $password): bool
{
    try {
        $mail = createMailer();
        $mail->addAddress($email, $name);
        $mail->Subject = 'Organizer Password Reset Approved';
        $mail->Body = "
            <h2>Password Reset Approved</h2>
            <p>Hello <b>{$name}</b>,</p>
            <p>Your organizer password reset request has been approved by the Super Admin.</p>
            <p>Use this temporary password to log in:</p>
            <p><b>Email:</b> {$email}</p>
            <p><b>Temporary Password:</b> {$password}</p>
            <p>
                <a href='http://localhost/prototype/html/login.php'>
                    Login to Pageant System
                </a>
            </p>
            <p>After logging in with this temporary password, the system will show a password change form. Please create and confirm your new password before continuing to your dashboard.</p>
        ";
        $mail->AltBody = "Password Reset Approved\n\nHello {$name},\nYour organizer password reset request has been approved.\nEmail: {$email}\nTemporary Password: {$password}\nAfter logging in with this temporary password, the system will show a password change form. Please create and confirm your new password before continuing to your dashboard.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function sendOrganizerActivationPaymentInstructions(string $organizerEmail, string $organizerName): bool
{
    try {
        $mail = createMailer();
        $mail->addAddress($organizerEmail, $organizerName);
        $mail->Subject = 'Organizer Account Activation Payment Instructions';
        $mail->Body = "
            <p>Dear Organizer,</p>

            <p>Good day.</p>

            <p>Before you can fully access and use the system, your organizer account must first be activated. Activation will only be processed upon completion of the required payment.</p>

            <p>We offer the following payment options:</p>

            <ul>
                <li><b>&#8369;10,000 per pageant</b> - This option allows you to use the system for a single pageant event.</li>
                <li><b>&#8369;30,000 annual subscription</b> - This option provides unlimited access to the system for multiple pageants within one year.</li>
            </ul>

            <p>Kindly choose the option that best suits your needs. Once payment has been made, please send us the proof of payment so we can proceed with activating your account promptly.</p>

            <p>If you have any questions or need assistance, feel free to reach out.</p>

            <p>Thank you, and we look forward to supporting your events.</p>

            <p>
                Best regards,<br>
                Francis Gerald Banos<br>
                Developer<br>
                Email: banosgerald@gmail.com<br>
                Contact Number: 09485848704<br>
                Facebook: franz gerald
            </p>
        ";
        $mail->AltBody = "Dear Organizer,\n\n"
            . "Good day.\n\n"
            . "Before you can fully access and use the system, your organizer account must first be activated. Activation will only be processed upon completion of the required payment.\n\n"
            . "We offer the following payment options:\n\n"
            . "- PHP 10,000 per pageant - This option allows you to use the system for a single pageant event.\n"
            . "- PHP 30,000 annual subscription - This option provides unlimited access to the system for multiple pageants within one year.\n\n"
            . "Kindly choose the option that best suits your needs. Once payment has been made, please send us the proof of payment so we can proceed with activating your account promptly.\n\n"
            . "If you have any questions or need assistance, feel free to reach out.\n\n"
            . "Thank you, and we look forward to supporting your events.\n\n"
            . "Best regards,\n"
            . "Francis Gerald Banos\n"
            . "Developer\n"
            . "Email: banosgerald@gmail.com\n"
            . "Contact Number: 09485848704\n"
            . "Facebook: franz gerald";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Certificate links mail failed: ' . $e->getMessage());
        return false;
    }
}

function sendOrganizerCertificateLinks(string $organizerEmail, string $organizerName, string $pageantTitle, array $certificates): bool
{
    if (empty($certificates)) {
        return false;
    }

    try {
        $mail = createMailer();
        $mail->addAddress($organizerEmail, $organizerName);
        $mail->Subject = 'Certificate Links for ' . $pageantTitle;

        $items = '';
        $plainItems = '';
        foreach ($certificates as $certificate) {
            $name = htmlspecialchars($certificate['name'] ?? 'Certificate');
            $url = htmlspecialchars($certificate['absolute_url'] ?? $certificate['url'] ?? '');
            if ($url === '') {
                continue;
            }

            $items .= "<li><a href='{$url}'>{$name}</a></li>";
            $plainItems .= "- " . ($certificate['name'] ?? 'Certificate') . ': ' . ($certificate['absolute_url'] ?? $certificate['url']) . "\n";
        }

        if ($items === '') {
            return false;
        }

        $mail->Body = "
            <h2>Certificate PDFs Generated</h2>
            <p>Hello <b>{$organizerName}</b>,</p>
            <p>Your certificates for <b>{$pageantTitle}</b> have been generated successfully.</p>
            <p>You can open them using the links below:</p>
            <ul>{$items}</ul>
            <p>Please keep this email for your records.</p>
        ";
        $mail->AltBody = "Certificate PDFs Generated\n\nHello {$organizerName},\nYour certificates for {$pageantTitle} have been generated successfully.\n\n{$plainItems}";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function sendOrganizerSystemNotificationEmail(string $organizerEmail, string $organizerName, string $title, string $message, ?string $linkUrl = null): bool
{
    try {
        $mail = createMailer();
        $mail->addAddress($organizerEmail, $organizerName);
        $mail->Subject = $title;

        $linkHtml = $linkUrl
            ? "<p><a href='" . htmlspecialchars($linkUrl) . "'>Open notification link</a></p>"
            : '';
        $linkText = $linkUrl ? "\nOpen: {$linkUrl}" : '';

        $mail->Body = "
            <h2>" . htmlspecialchars($title) . "</h2>
            <p>Hello <b>" . htmlspecialchars($organizerName) . "</b>,</p>
            <p>" . htmlspecialchars($message) . "</p>
            {$linkHtml}
            <p>You can also check this notification from your CrownScore dashboard bell.</p>
        ";
        $mail->AltBody = "{$title}\n\nHello {$organizerName},\n{$message}{$linkText}\n\nYou can also check this notification from your CrownScore dashboard bell.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Organizer notification mail failed: ' . $e->getMessage());
        return false;
    }
}

function sendSuperAdminOrganizerInterestNotice(string $organizerName, string $organizerEmail, string $source = 'manual signup'): bool
{
    try {
        $mail = createMailer();
        $mail->addAddress(SUPER_ADMIN_NOTIFY_EMAIL, SUPER_ADMIN_NOTIFY_NAME);
        $mail->Subject = 'New organizer registration for CrownScore';
        $mail->Body = "
            <h2>New Organizer Registration</h2>
            <p>An organizer completed registration and is now waiting for activation.</p>
            <p><b>Name:</b> {$organizerName}</p>
            <p><b>Email:</b> {$organizerEmail}</p>
            <p><b>Registration Source:</b> {$source}</p>
            <p><b>Time:</b> " . date('F j, Y g:i A') . "</p>
            <p>You can review and activate this organizer from the Super Admin module.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>
