<?php
require_once "../includes/auth-admin.php";
require_once "../config/database.php";

$productCount = $conn->query("SELECT COUNT(*) AS total FROM products")->fetch_assoc()['total'] ?? 0;
$categoryCount = $conn->query("SELECT COUNT(*) AS total FROM categories")->fetch_assoc()['total'] ?? 0;
$customerCount = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'")->fetch_assoc()['total'] ?? 0;
$orderCount = $conn->query("SELECT COUNT(*) AS total FROM orders")->fetch_assoc()['total'] ?? 0;

$recentOrdersSql = "
    SELECT order_code, receiver_name, total_amount, order_status, created_at
    FROM orders
    ORDER BY id DESC
    LIMIT 5
";
$recentOrders = $conn->query($recentOrdersSql);

require_once "includes/header.php";
require_once "includes/sidebar.php";
?>

<h1 class="section-title text-start mb-4">DASHBOARD</h1>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="admin-card">
            <p class="text-muted mb-2">Sản phẩm</p>
            <div class="number"><?= (int)$productCount; ?></div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="admin-card">
            <p class="text-muted mb-2">Danh mục</p>
            <div class="number"><?= (int)$categoryCount; ?></div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="admin-card">
            <p class="text-muted mb-2">Khách hàng</p>
            <div class="number"><?= (int)$customerCount; ?></div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="admin-card">
            <p class="text-muted mb-2">Đơn hàng</p>
            <div class="number"><?= (int)$orderCount; ?></div>
        </div>
    </div>
</div>

<div class="admin-table-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Đơn hàng gần đây</h4>
        <a href="/BT3/admin/orders/index.php" class="btn btn-dark btn-sm rounded-0">Xem tất cả</a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Người nhận</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentOrders && $recentOrders->num_rows > 0): ?>
                    <?php while ($order = $recentOrders->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($order['order_code']); ?></strong></td>
                            <td><?= htmlspecialchars($order['receiver_name']); ?></td>
                            <td><?= number_format((float)$order['total_amount'], 0, ',', '.'); ?>đ</td>
                            <td><?= htmlspecialchars($order['order_status']); ?></td>
                            <td><?= htmlspecialchars($order['created_at']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5">Chưa có đơn hàng nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>