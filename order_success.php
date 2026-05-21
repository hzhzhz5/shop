<?php
require_once "includes/auth-user.php";
require_once "includes/functions.php";

$orderSuccess = $_SESSION['order_success'] ?? null;

// Nếu vào từ trang payment (bank_transfer) thì unset luôn
// Nếu vào thẳng (COD) cũng unset sau khi hiển thị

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
                <?php if (($orderSuccess['payment_method'] ?? 'cod') === 'bank_transfer'): ?>
                    <div class="mb-3" style="font-size:3rem;">🎉</div>
                    <h1 class="mb-3">CẢM ƠN BẠN ĐÃ ĐẶT HÀNG</h1>
                    <p class="mb-2 text-muted">Chúng tôi sẽ xác nhận đơn hàng sau khi nhận được thanh toán.</p>
                <?php else: ?>
                    <div class="mb-3" style="font-size:3rem;">✅</div>
                    <h1 class="mb-3">ĐẶT HÀNG THÀNH CÔNG</h1>
                    <p class="mb-2 text-muted">Đơn hàng của bạn đã được tiếp nhận.</p>
                <?php endif; ?>

                <p class="mb-1">Mã đơn hàng:</p>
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