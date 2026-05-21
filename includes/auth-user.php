<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    empty($_SESSION['user']) ||
    empty($_SESSION['user']['id']) ||
    empty($_SESSION['user']['role']) ||
    $_SESSION['user']['role'] !== 'customer'
) {
    $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '/BT3/index.php');
    header("Location: /BT3/auth/login.php?redirect={$redirect}");
    exit;
}