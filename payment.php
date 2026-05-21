<?php
require_once "includes/auth-user.php";
require_once "includes/functions.php";

$orderSuccess = $_SESSION['order_success'] ?? null;

// Chỉ cho vào trang này nếu vừa đặt hàng bằng bank_transfer
if (!$orderSuccess || ($orderSuccess['payment_method'] ?? '') !== 'bank_transfer') {
    header("Location: /BT3/index.php");
    exit;
}

require_once "includes/header.php";
require_once "includes/navbar.php";
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">

                <div class="text-center mb-4">
                    <h1 class="section-title text-center mb-1">THANH TOÁN CHUYỂN KHOẢN</h1>
                    <p class="text-muted">Quét mã QR để hoàn tất thanh toán</p>
                </div>

                <!-- Thông tin đơn hàng -->
                <div class="alert alert-light border mb-4 text-center">
                    <div class="mb-1 text-muted" style="font-size:13px;">Mã đơn hàng</div>
                    <div class="fw-bold fs-5"><?= e($orderSuccess['order_code']); ?></div>
                    <hr class="my-2">
                    <div class="mb-1 text-muted" style="font-size:13px;">Số tiền cần chuyển</div>
                    <div class="fw-bold fs-4 text-danger"><?= format_price($orderSuccess['total_amount']); ?></div>
                </div>

                <!-- QR Code -->
                <div class="text-center mb-3">
                    <div style="display:inline-block; padding:12px; border:2px solid #dee2e6; border-radius:12px; background:#fff;">
                        <img src="/BT3/assets/img/qr.jpg"
                             alt="0544544441005 MB Bank"
                             style="width:240px; height:240px; object-fit:contain; display:block;">
                    </div>
                    <p class="text-muted mt-2" style="font-size:13px;">
                        <i class="bi bi-info-circle me-1"></i>
                        Nội dung chuyển khoản: <strong><?= e($orderSuccess['order_code']); ?></strong>
                    </p>
                </div>

                <!-- Đồng hồ đếm ngược -->
                <div class="text-center mb-4">
                    <p class="text-muted mb-1" style="font-size:13px;">Thời gian còn lại để thanh toán</p>
                    <div id="countdown"
                         style="font-size:2.8rem; font-weight:800; letter-spacing:4px; color:#212529; font-variant-numeric:tabular-nums;">
                        10:00
                    </div>
                    <div id="countdownWarning" class="text-danger mt-1" style="font-size:13px; display:none;">
                        <i class="bi bi-exclamation-triangle me-1"></i>Sắp hết thời gian!
                    </div>
                </div>

                <!-- Nút -->
                <div class="d-flex gap-2 justify-content-center">
                    <a href="/BT3/order-success.php" class="btn btn-dark rounded-0 px-4">
                        <i class="bi bi-check-lg me-1"></i> Tôi đã chuyển khoản
                    </a>
                    <a href="/BT3/user/orders.php" class="btn btn-outline-secondary rounded-0 px-4">
                        Xem đơn hàng
                    </a>
                </div>

                <p class="text-center text-muted mt-3" style="font-size:12px;">
                    Đơn hàng sẽ được xác nhận sau khi admin kiểm tra thanh toán.
                    <br>Hết thời gian, trang sẽ tự chuyển về trang chủ nhưng đơn hàng vẫn được giữ lại.
                </p>

            </div>
        </div>
    </div>
</section>

<?php require_once "includes/footer.php"; ?>

<script>
(function () {
    const TOTAL_SECONDS = 10 * 60; // 10 phút
    const el       = document.getElementById('countdown');
    const warning  = document.getElementById('countdownWarning');
    let remaining  = TOTAL_SECONDS;

    function pad(n) { return String(n).padStart(2, '0'); }

    function tick() {
        remaining--;

        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        el.textContent = pad(m) + ':' + pad(s);

        // Đổi màu đỏ khi còn dưới 2 phút
        if (remaining <= 120) {
            el.style.color = '#dc3545';
            warning.style.display = 'block';
        }

        // Hết giờ → chuyển về index
        if (remaining <= 0) {
            clearInterval(timer);
            el.textContent = '00:00';
            window.location.href = '/BT3/index.php';
        }
    }

    const timer = setInterval(tick, 1000);
})();
</script>