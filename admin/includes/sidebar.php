<div class="col-lg-2 admin-sidebar p-0">
    <div class="admin-menu">
        <a href="/BT3/admin/dashboard.php" class="admin-menu-link">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="/BT3/admin/categories/index.php" class="admin-menu-link">
            <i class="bi bi-tags"></i> Danh mục
        </a>
        <a href="/BT3/admin/products/index.php" class="admin-menu-link">
            <i class="bi bi-box-seam"></i> Sản phẩm
        </a>
        <a href="/BT3/admin/orders/index.php" class="admin-menu-link">
            <i class="bi bi-receipt"></i> Đơn hàng
        </a>
    </div>
</div>

<div class="col-lg-10 admin-content p-4">
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($_SESSION['flash_success']); ?>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($_SESSION['flash_error']); ?>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>