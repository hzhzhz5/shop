<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_GET['role'] ?? "";

unset($_SESSION['user']);
unset($_SESSION['admin']);

if ($role === "admin") {
    header("Location: /BT3/auth/login.php?role=admin");
    exit;
}

header("Location: /BT3/index.php");
exit;