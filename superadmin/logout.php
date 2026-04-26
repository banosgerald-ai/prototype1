<?php
require_once __DIR__ . '/../config/session.php';

// Super Admin logout endpoint. Suggested location long-term: superadmin/controllers/auth/logout_controller.php
function superAdminLogoutAndRedirect(): void
{
    $_SESSION = [];
    session_destroy();
    header('Location: ../html/login.php');
    exit;
}

superAdminLogoutAndRedirect();
?>