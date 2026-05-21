<?php
require_once "../includes/auth-user.php";
require_once "../config/database.php";
require_once "../includes/functions.php";

$userId = (int)$_SESSION['user']['id'];
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    header("Location: /BT3/user/orders.php");
    exit;
}

$orderSql = "
    SELECT *
    FROM orders
    WHERE id = ?
      AND user_id = ?
    LIMIT 1
";
$orderStmt = $conn->prepare($orderSql);
$orderStmt->bind_param("ii", $orderId, $userId);
$orderStmt->execute();
$orderResult = $orderStmt->get_result();

if (!$orderResult || $orderResult->num_rows === 0) {
    header("Location: /BT3/user/orders.php");
    exit;
}

$order = $orderResult->fetch_assoc();

$itemSql = "
    SELECT *
    FROM order_items
    WHERE order_id = ?
    ORDER BY id ASC
";
$itemStmt = $conn->prepare($itemSql);
$itemStmt->bind_param("i", $orderId);
$itemStmt->execute();
$itemResult = $itemStmt->get_result();

$statusMap = [
    'pending' => ['label' => 'Chờ xác nhận', 'class' => 'bg-warning text-dark'],
    'confirmed' => ['label' => 'Đã xác nhận', 'class' => 'bg-info text-dark'],
    'shipping' => ['label' => 'Đang giao', 'class' => 'bg-primary'],
    'completed' => ['label' => 'Hoàn thành', 'class' => 'bg-success'],
    'cancelled' => ['label' => 'Đã hủy', 'class' => 'bg-danger']
];

$paymentMap = [
    'cod' => 'COD',
    'bank_transfer' => 'Chuyển khoản'
];

$statusInfo = $statusMap[$order['order_status']] ?? ['label' => $order['order_status'], 'class' => 'bg-secondary'];
$paymentLabel = $paymentMap[$order['payment_method']] ?? $order['payment_method'];

require_once "../includes/header.php";
require_once "../includes/navbar.php";
?>

<section class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/BT3/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="/BT3/user/orders.php">Đơn hàng của tôi</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($order['order_code']); ?></li>
            </ol>
        </nav>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= e($_SESSION['flash_success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_warning'])): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <?= e($_SESSION['flash_warning']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_warning']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= e($_SESSION['flash_error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h1 class="section-title text-start mb-1">CHI TIẾT ĐƠN HÀNG</h1>
                <p class="text-muted mb-0">Mã đơn: <strong><?= e($order['order_code']); ?></strong></p>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge <?= e($statusInfo['class']); ?> px-3 py-2">
                    <?= e($statusInfo['label']); ?>
                </span>
                <?php if ($order['order_status'] === 'pending'): ?>
                    <form action="/BT3/user/cancel-order.php" method="POST"
                          onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?<?= $order['payment_status'] === 'paid' ? ' Bạn đã thanh toán — shop sẽ liên hệ hoàn tiền.' : ''; ?>')">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id']; ?>">
                        <button type="submit" class="btn btn-outline-danger rounded-0 btn-sm">
                            Hủy đơn hàng
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="order-detail-box h-100">
                    <h4 class="mb-3">Thông tin nhận hàng</h4>
                    <p><strong>Người nhận:</strong> <?= e($order['receiver_name']); ?></p>
                    <p><strong>Số điện thoại:</strong> <?= e($order['receiver_phone']); ?></p>
                    <p><strong>Địa chỉ:</strong> <?= e($order['receiver_address']); ?></p>
                    <p><strong>Ghi chú:</strong> <?= e($order['note'] ?: 'Không có'); ?></p>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="order-detail-box h-100">
                    <h4 class="mb-3">Thông tin thanh toán</h4>
                    <p><strong>Phương thức:</strong> <?= e($paymentLabel); ?></p>
                    <p><strong>Trạng thái thanh toán:</strong> <?= e($order['payment_status']); ?></p>
                    <p><strong>Ngày tạo đơn:</strong> <?= e($order['created_at']); ?></p>
                    <p><strong>Tổng thanh toán:</strong> <span class="fw-bold"><?= format_price($order['total_amount']); ?></span></p>
                </div>
            </div>
        </div>

        <div class="order-detail-box">
            <h4 class="mb-4">Sản phẩm trong đơn</h4>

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
    </div>
</section>

<?php require_once "../includes/footer.php"; ?>