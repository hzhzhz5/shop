<?php
require_once "includes/auth-user.php";
require_once "includes/functions.php";

$orderSuccess = $_SESSION['order_success'] ?? null;

require_once "includes/header.php";
require_once "includes/navbar.php";
?>

<section class="py-5">
    <div class="container">
        <?php if (!$orderSuccess): ?>
            <div class="alert alert-warning">
                Không có thông tin đơn hàng vừa tạo.
            </div>
        <?php else: ?>
            <div class="order-success-box text-center">
                <h1 class="mb-3">ĐẶT HÀNG THÀNH CÔNG</h1>
                <p class="mb-2">Mã đơn hàng của bạn là:</p>
                <h3 class="text-warning mb-3"><?= e($orderSuccess['order_code']); ?></h3>
                <p class="mb-4">Tổng thanh toán: <strong><?= format_price($orderSuccess['total_amount']); ?></strong></p>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a href="/BT3/products.php" class="btn btn-outline-dark rounded-0">Tiếp tục mua hàng</a>
                    <a href="/BT3/user/orders.php" class="btn btn-dark rounded-0">Xem đơn hàng của tôi</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
unset($_SESSION['order_success']);
require_once "includes/footer.php";
?>