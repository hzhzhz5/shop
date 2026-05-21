<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";
require_once "../../includes/functions.php";

$sql = "
    SELECT 
        o.id,
        o.order_code,
        o.receiver_name,
        u.full_name AS customer_name,
        o.payment_method,
        o.payment_status,
        o.order_status,
        o.total_amount,
        o.created_at
    FROM orders o
    INNER JOIN users u ON u.id = o.user_id
    ORDER BY o.id DESC
";
$result = $conn->query($sql);

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="section-title text-start mb-0">QUẢN LÝ ĐƠN HÀNG</h1>
</div>

<div class="admin-table-wrapper">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Người nhận</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái đơn</th>
                    <th>Tổng tiền</th>
                    <th>Ngày tạo</th>
                    <th>Chi tiết</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($order = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= e($order['order_code']); ?></strong></td>
                            <td><?= e($order['customer_name']); ?></td>
                            <td><?= e($order['receiver_name']); ?></td>
                            <td><?= e($order['payment_method']); ?> / <?= e($order['payment_status']); ?></td>
                            <td><?= e($order['order_status']); ?></td>
                            <td><strong><?= format_price($order['total_amount']); ?></strong></td>
                            <td><?= e($order['created_at']); ?></td>
                            <td>
                                <a href="/BT3/admin/orders/detail.php?id=<?= (int)$order['id']; ?>" class="btn btn-dark btn-sm rounded-0">
                                    Xem
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">Chưa có đơn hàng nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>