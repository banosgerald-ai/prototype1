<?php
require_once __DIR__ . '/../config/session.php';

// Judge logout controller. Suggested location long-term: judge/controllers/auth/logout_controller.php
function judgeLogoutAndRedirect(): void
{
    $_SESSION = [];
    session_destroy();
    header('Location: ../html/login.php');
    exit;
}

judgeLogoutAndRedirect();
?>