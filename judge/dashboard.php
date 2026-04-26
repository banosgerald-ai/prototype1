<?php
require_once __DIR__ . '/../config/session.php';
require_once 'auth.php';

// Judge dashboard route. Suggested location long-term: judge/controllers/dashboard/dashboard_redirect.php
requireJudgeAuth();
header('Location: choose-pageant.php');
exit;
?>