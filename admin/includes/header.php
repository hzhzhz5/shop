<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Dứa Store</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/BT3/assets/css/style.css">

    <!-- font chu-->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<nav class="admin-topbar py-3 px-4 d-flex justify-content-between align-items-center">
    <div>
        <a href="/BT3/admin/dashboard.php" class="admin-brand">DỨA STORE ADMIN</a>
    </div>

    <div class="d-flex align-items-center gap-3">
        <span class="text-white">
            Xin chào, <?= htmlspecialchars($_SESSION['admin']['full_name'] ?? 'Admin'); ?>
        </span>
        <a href="/BT3/index.php" class="btn btn-outline-light btn-sm rounded-0">Xem website</a>
        <a href="/BT3/auth/logout.php" class="btn btn-warning btn-sm rounded-0">Đăng xuất</a>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">