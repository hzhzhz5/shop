<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    empty($_SESSION['admin']) ||
    empty($_SESSION['admin']['role']) ||
    $_SESSION['admin']['role'] !== 'admin'
) {
    $redirect = $_SERVER['REQUEST_URI'] ?? '/BT3/admin/dashboard.php';

    header("Location: /BT3/auth/login.php?role=admin&redirect=" . urlencode($redirect));
    exit;
}