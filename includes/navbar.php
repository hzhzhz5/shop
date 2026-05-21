<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<div class="topbar py-2">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center small">
            <div class="d-flex gap-3">
                <!--
                <a href="#" class="top-link">Tra cứu đơn hàng</a>
                <a href="#" class="top-link">Tìm cửa hàng</a>
-->
            </div>

            <div class="d-flex gap-3 align-items-center">

                <?php if (!empty($_SESSION['admin']) && $_SESSION['admin']['role'] === 'admin'): ?>

                    <a href="/BT3/admin/dashboard.php" class="top-link">
                        <i class="bi bi-speedometer2"></i> Trang quản trị
                    </a>

                    <a href="#" class="top-link">
                        <i class="bi bi-person-circle"></i>
                        <?= e($_SESSION['admin']['full_name']); ?>
                    </a>

                    <a href="/BT3/auth/logout.php" class="top-link">
                        <i class="bi bi-box-arrow-right"></i> Đăng xuất
                    </a>
                
                <?php elseif (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'customer'): ?>

                    <a href="/BT3/user/orders.php" class="top-link">
                        <i class="bi bi-receipt"></i> Đơn hàng
                    </a>

                    <a href="#" class="top-link">
                        <i class="bi bi-person-circle"></i>
                        <?= e($_SESSION['user']['full_name']); ?>
                    </a>

                    <a href="/BT3/auth/logout.php" class="top-link">
                        <i class="bi bi-box-arrow-right"></i> Đăng xuất
                    </a>

                <?php else: ?>

                    <a href="/BT3/auth/login.php" class="top-link">
                        <i class="bi bi-person"></i> Đăng nhập
                    </a>

                    <a href="/BT3/auth/register.php" class="top-link">
                        <i class="bi bi-person-plus"></i> Đăng ký
                    </a>

                <?php endif; ?>

                <?php
                $cartCount = 0;

                if (!empty($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $item) {
                        $cartCount += (int)$item['qty'];
                    }
                }
                ?>

                <a href="/BT3/cart.php" class="top-link cart-link">
                    <i class="bi bi-cart3"></i> Giỏ hàng
                    <span id="cartCount" class="cart-count-badge">
                        <?= $cartCount; ?>
                    </span>
                </a>

            </div>
        </div>
    </div>
</div>

<div class="promo-bar text-center py-2">
    FREE SHIPPING VỚI HÓA ĐƠN TỪ 900K - ĐỔI HÀNG 14 NGÀY - BẢO HÀNH 6 THÁNG
</div>

<nav class="navbar navbar-expand-lg bg-white sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold brand-logo" href="/BT3/index.php">
            DỨA STORE
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavbar"
            aria-controls="mainNavbar"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link" href="/BT3/products.php">Sản phẩm</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/BT3/products.php?gender=male">Nam</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/BT3/products.php?gender=female">Nữ</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/BT3/products.php?sale=1">Sale Off</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/BT3/products.php?category=3">Phụ kiện</a>
                </li>
            </ul>

            <form class="d-flex" action="/BT3/products.php" method="GET">
                <input
                    class="form-control search-box"
                    type="search"
                    name="keyword"
                    placeholder="Tìm sản phẩm..."
                >
            </form>
        </div>
    </div>
</nav>