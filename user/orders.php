<?php
require_once "../includes/auth-user.php";
require_once "../config/database.php";
require_once "../includes/functions.php";

$userId = (int)$_SESSION['user']['id'];

$sql = "
    SELECT 
        id,
        order_code,
        receiver_name,
        payment_method,
        payment_status,
        order_status,
        total_amount,
        created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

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

require_once "../includes/header.php";
require_once "../includes/navbar.php";
?>

<section class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/BT3/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Đơn hàng của tôi</li>
            </ol>
        </nav>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <h1 class="section-title text-start mb-4">ĐƠN HÀNG CỦA TÔI</h1>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Người nhận</th>
                            <th>Thanh toán</th>
                            <th>Trạng thái</th>
                            <th>Tổng tiền</th>
                            <th>Ngày tạo</th>
                            <th>Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = $result->fetch_assoc()): ?>
                            <?php
                                $statusInfo = $statusMap[$order['order_status']] ?? ['label' => $order['order_status'], 'class' => 'bg-secondary'];
                                $paymentLabel = $paymentMap[$order['payment_method']] ?? $order['payment_method'];
                            ?>
                            <tr>
                                <td><strong><?= e($order['order_code']); ?></strong></td>
                                <td><?= e($order['receiver_name']); ?></td>
                                <td><?= e($paymentLabel); ?></td>
                                <td>
                                    <span class="badge <?= e($statusInfo['class']); ?>">
                                        <?= e($statusInfo['label']); ?>
                                    </span>
                                </td>
                                <td><strong><?= format_price($order['total_amount']); ?></strong></td>
                                <td><?= e($order['created_at']); ?></td>
                                <td>
                                    <a href="/BT3/user/order-detail.php?id=<?= (int)$order['id']; ?>" class="btn btn-dark btn-sm rounded-0">
                                        Xem
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-warning mb-0">
                Bạn chưa có đơn hàng nào.
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once "../includes/footer.php"; ?>