<?php
require_once "includes/functions.php";
require_once "includes/header.php";
require_once "includes/navbar.php";

$cart = $_SESSION['cart'] ?? [];
$totalAmount = 0;

foreach ($cart as $item) {
    $totalAmount += ((float)$item['price'] * (int)$item['qty']);
}
?>

<section class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/BT3/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Giỏ hàng</li>
            </ol>
        </nav>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h1 class="section-title text-start mb-1">GIỎ HÀNG</h1>
                <p class="text-muted mb-0">Các sản phẩm bạn đã chọn</p>
            </div>
            <!--<a href="/BT3/products.php" class="btn btn-outline-dark rounded-0">Tiếp tục mua sắm</a> -->
        </div>

        <?php if (empty($cart)): ?>
            <div class="alert alert-warning mb-0">
                Giỏ hàng đang trống.
            </div>
        <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="cart-table-wrapper">
                        <div class="table-responsive">
                            <table class="table align-middle cart-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Sản phẩm</th>
                                        <th>Đơn giá</th>
                                        <th>Số lượng</th>
                                        <th>Tạm tính</th>
                                        <th>Xóa</th>
                                    </tr>
                                </thead>
                                <tbody id="cartTableBody">
                                    <?php foreach ($cart as $variantId => $item): ?>
                                        <?php
                                            $variantId = (int)$variantId;
                                            $price = (float)$item['price'];
                                            $qty = (int)$item['qty'];
                                            $stock = (int)$item['stock'];
                                            $lineTotal = $price * $qty;
                                        ?>
                                        <tr id="cart-row-<?= $variantId; ?>">
                                            <td>
                                                <div class="cart-product d-flex gap-3">
                                                    <div class="cart-product-image">
                                                        <img src="<?= e($item['image']); ?>" alt="<?= e($item['product_name']); ?>">
                                                    </div>

                                                    <div class="cart-product-info">
                                                        <h5 class="mb-1">
                                                            <a href="/BT3/product-detail.php?slug=<?= e($item['slug']); ?>" class="cart-product-link">
                                                                <?= e($item['product_name']); ?>
                                                            </a>
                                                        </h5>
                                                        <p class="mb-1 text-muted">SKU: <?= e($item['sku']); ?></p>
                                                        <p class="mb-1 text-muted">Màu: <?= e($item['color_name']); ?></p>
                                                        <p class="mb-0 text-muted">Size: <?= e($item['size_name']); ?></p>
                                                    </div>
                                                </div>
                                            </td>

                                            <td>
                                                <strong><?= format_price($price); ?></strong>
                                            </td>

                                            <td>
                                                <div class="cart-qty-box">
                                                    <button type="button" class="cart-qty-btn qty-minus" data-variant-id="<?= $variantId; ?>">-</button>
                                                    <input
                                                        type="text"
                                                        class="cart-qty-input"
                                                        id="qty-input-<?= $variantId; ?>"
                                                        value="<?= $qty; ?>"
                                                        readonly
                                                    >
                                                    <button type="button" class="cart-qty-btn qty-plus" data-variant-id="<?= $variantId; ?>">+</button>
                                                </div>
                                                <small class="text-muted d-block mt-2">Tồn kho: <?= $stock; ?></small>
                                            </td>

                                            <td>
                                                <strong id="line-total-<?= $variantId; ?>"><?= format_price($lineTotal); ?></strong>
                                            </td>

                                            <td>
                                                <button type="button" class="btn btn-outline-danger btn-sm rounded-0 remove-item-btn" data-variant-id="<?= $variantId; ?>">
                                                    Xóa
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="cart-summary-box">
                        <h4 class="mb-4">Tóm tắt đơn hàng</h4>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Tạm tính</span>
                            <strong id="cartSubtotal"><?= format_price($totalAmount); ?></strong>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Phí vận chuyển</span>
                            <strong>0đ</strong>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold">Tổng cộng</span>
                            <strong id="cartGrandTotal"><?= format_price($totalAmount); ?></strong>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="/BT3/checkout.php" class="btn btn-dark rounded-0 py-3">TIẾN HÀNH THANH TOÁN</a>
                            <a href="/BT3/products.php" class="btn btn-outline-secondary rounded-0">Tiếp tục mua</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN').format(Number(price)) + 'đ';
}

function updateCartCount(cartCount) {
    const cartCountEl = document.getElementById('cartCount');
    if (cartCountEl) {
        cartCountEl.textContent = cartCount;
    }
}

function updateCartSummary(totalAmount) {
    const subtotalEl = document.getElementById('cartSubtotal');
    const grandTotalEl = document.getElementById('cartGrandTotal');

    if (subtotalEl) subtotalEl.textContent = formatPrice(totalAmount);
    if (grandTotalEl) grandTotalEl.textContent = formatPrice(totalAmount);
}

document.querySelectorAll('.qty-minus').forEach(button => {
    button.addEventListener('click', function () {
        const variantId = this.dataset.variantId;
        changeQuantity(variantId, 'decrease');
    });
});

document.querySelectorAll('.qty-plus').forEach(button => {
    button.addEventListener('click', function () {
        const variantId = this.dataset.variantId;
        changeQuantity(variantId, 'increase');
    });
});

document.querySelectorAll('.remove-item-btn').forEach(button => {
    button.addEventListener('click', async function () {
        const variantId = this.dataset.variantId;

        const ok = await confirmAction('Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?', 'Xóa');
        if (!ok) return;

        removeCartItem(variantId);
    });
});

function changeQuantity(variantId, action) {
    const formData = new FormData();
    formData.append('variant_id', variantId);
    formData.append('action', action);

    fetch('/BT3/update-cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            showError(data.message || 'Có lỗi xảy ra.');
            return;
        }

        if (data.removed) {
            const row = document.getElementById('cart-row-' + variantId);
            if (row) row.remove();
        } else {
            const qtyInput = document.getElementById('qty-input-' + variantId);
            const lineTotal = document.getElementById('line-total-' + variantId);

            if (qtyInput) qtyInput.value = data.item.qty;
            if (lineTotal) lineTotal.textContent = formatPrice(data.item.line_total);
        }

        updateCartCount(data.cart_count);
        updateCartSummary(data.total_amount);

        if (data.cart_count <= 0) {
            location.reload();
        }
    })
    .catch(error => {
        console.error(error);
        showError('Không thể cập nhật giỏ hàng.');
    });
}

function removeCartItem(variantId) {
    const formData = new FormData();
    formData.append('variant_id', variantId);

    fetch('/BT3/remove-cart-item.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            showError(data.message || 'Có lỗi xảy ra.');
            return;
        }

        const row = document.getElementById('cart-row-' + variantId);
        if (row) row.remove();

        updateCartCount(data.cart_count);
        updateCartSummary(data.total_amount);

        showToast('Đã xóa sản phẩm khỏi giỏ hàng', 'success');

        if (data.cart_count <= 0) {
            location.reload();
        }
    })
    .catch(error => {
        console.error(error);
        showError('Không thể xóa sản phẩm.');
    });
}
</script>

<?php require_once "includes/footer.php"; ?>