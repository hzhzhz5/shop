<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";
require_once "../../includes/functions.php";

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    header("Location: /BT3/admin/orders/index.php");
    exit;
}

$orderSql = "
    SELECT 
        o.*,
        u.full_name AS customer_name,
        u.email AS customer_email
    FROM orders o
    INNER JOIN users u ON u.id = o.user_id
    WHERE o.id = ?
    LIMIT 1
";
$orderStmt = $conn->prepare($orderSql);
$orderStmt->bind_param("i", $orderId);
$orderStmt->execute();
$orderResult = $orderStmt->get_result();

if (!$orderResult || $orderResult->num_rows === 0) {
    $_SESSION['flash_error'] = 'Đơn hàng không tồn tại.';
    header("Location: /BT3/admin/orders/index.php");
    exit;
}

$order = $orderResult->fetch_assoc();

$itemSql = "SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC";
$itemStmt = $conn->prepare($itemSql);
$itemStmt->bind_param("i", $orderId);
$itemStmt->execute();
$itemResult = $itemStmt->get_result();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="section-title text-start mb-1">CHI TIẾT ĐƠN HÀNG</h1>
        <p class="mb-0 text-muted">Mã đơn: <strong><?= e($order['order_code']); ?></strong></p>
    </div>
    <a href="/BT3/admin/orders/index.php" class="btn btn-outline-secondary rounded-0">Quay lại</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="admin-form-box h-100">
            <h4 class="mb-3">Thông tin khách hàng</h4>
            <p><strong>Khách hàng:</strong> <?= e($order['customer_name']); ?></p>
            <p><strong>Email:</strong> <?= e($order['customer_email']); ?></p>
            <p><strong>Người nhận:</strong> <?= e($order['receiver_name']); ?></p>
            <p><strong>SĐT:</strong> <?= e($order['receiver_phone']); ?></p>
            <p><strong>Địa chỉ:</strong> <?= e($order['receiver_address']); ?></p>
            <p><strong>Ghi chú:</strong> <?= e($order['note'] ?: 'Không có'); ?></p>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="admin-form-box h-100">
            <h4 class="mb-3">Cập nhật trạng thái</h4>

            <form action="/BT3/admin/orders/update-status.php" method="POST">
                <input type="hidden" name="order_id" value="<?= (int)$order['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Trạng thái đơn hàng</label>
                    <select name="order_status" class="form-select">
                        <option value="pending" <?= $order['order_status'] === 'pending' ? 'selected' : ''; ?>>pending</option>
                        <option value="confirmed" <?= $order['order_status'] === 'confirmed' ? 'selected' : ''; ?>>confirmed</option>
                        <option value="shipping" <?= $order['order_status'] === 'shipping' ? 'selected' : ''; ?>>shipping</option>
                        <option value="completed" <?= $order['order_status'] === 'completed' ? 'selected' : ''; ?>>completed</option>
                        <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>cancelled</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">Trạng thái thanh toán</label>
                    <select name="payment_status" class="form-select">
                        <option value="unpaid" <?= $order['payment_status'] === 'unpaid' ? 'selected' : ''; ?>>unpaid</option>
                        <option value="paid" <?= $order['payment_status'] === 'paid' ? 'selected' : ''; ?>>paid</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-dark rounded-0">Cập nhật trạng thái</button>
            </form>

            <hr>

            <p><strong>Phương thức thanh toán:</strong> <?= e($order['payment_method']); ?></p>
            <p><strong>Tạm tính:</strong> <?= format_price($order['subtotal']); ?></p>
            <p><strong>Phí vận chuyển:</strong> <?= format_price($order['shipping_fee']); ?></p>
            <p><strong>Tổng thanh toán:</strong> <?= format_price($order['total_amount']); ?></p>
            <p><strong>Ngày tạo:</strong> <?= e($order['created_at']); ?></p>
        </div>
    </div>
</div>

<div class="admin-table-wrapper">
    <h4 class="mb-3">Sản phẩm trong đơn</h4>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Biến thể</th>
                    <th>Đơn giá</th>
                    <th>SL</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $itemResult->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="d-flex gap-3 align-items-center">
                                <div class="checkout-item-image">
                                    <img src="<?= e($item['image']); ?>" alt="<?= e($item['product_name']); ?>">
                                </div>
                                <div>
                                    <h6 class="mb-1"><?= e($item['product_name']); ?></h6>
                                    <p class="mb-0 text-muted">SKU: <?= e($item['sku']); ?></p>
                                </div>
                            </div>
                        </td>
                        <td>
                            Màu: <?= e($item['color_name']); ?><br>
                            Size: <?= e($item['size_name']); ?>
                        </td>
                        <td><?= format_price($item['unit_price']); ?></td>
                        <td><?= (int)$item['quantity']; ?></td>
                        <td><strong><?= format_price($item['line_total']); ?></strong></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>