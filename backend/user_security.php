<?php

function ensureTemporaryPasswordColumn(mysqli $conn): void
{
    static $checked = false;

    if ($checked) {
        return;
    }

    $checked = true;
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'temporary_password_required'");
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    if (!$exists) {
        $conn->query('ALTER TABLE users ADD COLUMN temporary_password_required TINYINT(1) NOT NULL DEFAULT 0');
    }
}

function passwordMeetsOrganizerPolicy(string $password): bool
{
    return strlen($password) >= 8;
}
?>
