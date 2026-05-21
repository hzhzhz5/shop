<?php
require_once "config/database.php";
require_once "includes/functions.php";
require_once "includes/header.php";
require_once "includes/navbar.php";

$sql = "
    SELECT 
        p.id,
        p.name,
        p.slug,
        p.short_description,
        MIN(pv.price) AS min_price,
        MIN(CASE 
            WHEN pv.sale_price IS NOT NULL AND pv.sale_price < pv.price 
            THEN pv.sale_price 
            ELSE NULL 
        END) AS min_sale_price,
        (
            SELECT pi.image_path
            FROM product_images pi
            WHERE pi.product_id = p.id
            ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
            LIMIT 1
        ) AS primary_image
    FROM products p
    INNER JOIN product_variants pv ON pv.product_id = p.id
    WHERE p.status = 1
      AND p.is_featured = 1
      AND pv.status = 1
    GROUP BY p.id, p.name, p.slug, p.short_description
    ORDER BY p.id DESC
    LIMIT 4
";

$result = $conn->query($sql);
?>

<!-- HERO -->
<section class="hero-section">
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="3000">

        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
        </div>

        <div class="carousel-inner">

            <!-- Slide 1 -->
            <div class="carousel-item active">
                <div
                    class="hero-slide d-flex align-items-center"
                    style="background: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)),
                    url('https://images.unsplash.com/photo-1491553895911-0055eca6402d?q=80&w=1600&auto=format&fit=crop') center/cover no-repeat;"
                >
                    <div class="container">
                        <div class="hero-content text-white">
                            <p class="text-uppercase mb-2 hero-subtitle">Bộ sưu tập mới</p>
                            <h1 class="display-4 fw-bold mb-3">BLACK & BLACK</h1>
                            <p class="lead mb-4">
                                Phong cách tối giản, mạnh mẽ, dễ phối đồ cho mọi outfit hằng ngày.
                            </p>
                            <a href="/BT3/products.php" class="btn btn-warning btn-lg rounded-0 px-4">
                                Mua ngay
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 2 -->
            <div class="carousel-item">
                <div
                    class="hero-slide d-flex align-items-center"
                    style="background: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)),
                    url('https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?q=80&w=1600&auto=format&fit=crop') center/cover no-repeat;"
                >
                    <div class="container">
                        <div class="hero-content text-white">
                            <p class="text-uppercase mb-2 hero-subtitle">Ưu đãi mùa này</p>
                            <h1 class="display-4 fw-bold mb-3">SALE OFF ĐẾN 40%</h1>
                            <p class="lead mb-4">
                                Săn các mẫu giày, quần áo và phụ kiện nổi bật với mức giá tốt.
                            </p>
                            <a href="/BT3/products.php?sale=1" class="btn btn-warning btn-lg rounded-0 px-4">
                                Xem ngay
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 3 -->
            <div class="carousel-item">
                <div
                    class="hero-slide d-flex align-items-center"
                    style="background: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)),
                    url('https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=1600&auto=format&fit=crop') center/cover no-repeat;"
                >
                    <div class="container">
                        <div class="hero-content text-white">
                            <p class="text-uppercase mb-2 hero-subtitle">Phong cách đường phố</p>
                            <h1 class="display-4 fw-bold mb-3">URBAN SNEAKER</h1>
                            <p class="lead mb-4">
                                Những thiết kế trẻ trung, năng động, phù hợp đi học, đi chơi và dạo phố.
                            </p>
                            <a href="/BT3/products.php?gender=male" class="btn btn-warning btn-lg rounded-0 px-4">
                                Khám phá
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>

        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>
</section>

<!-- CATEGORY -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">DANH MỤC MUA HÀNG</h2>
            <p class="text-muted">Lối vào nhanh tới các nhóm sản phẩm chính của Dứa Store</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="category-card">
                    <img
                        src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=1200&auto=format&fit=crop"
                        alt="Sản phẩm nam"
                    >
                    <div class="category-overlay">
                        <h3>Nam</h3>
                        <a href="/BT3/products.php?gender=male" class="btn btn-light rounded-0">
                            Xem ngay
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="category-card">
                    <img
                        src="https://images.unsplash.com/photo-1543163521-1bf539c55dd2?q=80&w=1200&auto=format&fit=crop"
                        alt="Sản phẩm nữ"
                    >
                    <div class="category-overlay">
                        <h3>Nữ</h3>
                        <a href="/BT3/products.php?gender=female" class="btn btn-light rounded-0">
                            Xem ngay
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="category-card">
                    <img
                        src="https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?q=80&w=1200&auto=format&fit=crop"
                        alt="Phụ kiện"
                    >
                    <div class="category-overlay">
                        <h3>Phụ kiện</h3>
                        <a href="/BT3/products.php?category=3" class="btn btn-light rounded-0">
                            Xem ngay
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- COLLECTION BLOCK -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <img
                    src="https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?q=80&w=1400&auto=format&fit=crop"
                    class="img-fluid w-100 collection-img"
                    alt="Outlet sale"
                >
            </div>

            <div class="col-lg-6">
                <p class="text-uppercase text-warning fw-bold mb-2">Outlet Sale</p>
                <h2 class="section-title text-start">Giá tốt hơn - mua online dễ hơn</h2>
                <p class="text-muted mb-4">
                    Khám phá các sản phẩm đang giảm giá tại Dứa Store. 
                </p>
                <a href="/BT3/products.php?sale=1" class="btn btn-dark rounded-0 px-4">
                    Khám phá ngay
                </a>
            </div>
        </div>
    </div>
</section>

<!-- FEATURED PRODUCTS -->
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h2 class="section-title mb-1">SẢN PHẨM NỔI BẬT</h2>
                <p class="text-muted mb-0">
                    Các sản phẩm được chọn hiển thị nổi bật trên trang chủ
                </p>
            </div>

            <a href="/BT3/products.php" class="btn btn-outline-dark rounded-0">
                Xem tất cả
            </a>
        </div>

        <div class="row g-4">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($product = $result->fetch_assoc()): ?>
                    <?php
                        $hasSale = !empty($product['min_sale_price']);
                        $displayPrice = $hasSale ? $product['min_sale_price'] : $product['min_price'];
                        $image = $product['primary_image'] ?: 'https://via.placeholder.com/600x600?text=No+Image';
                    ?>

                    <div class="col-sm-6 col-lg-3">
                        <div class="product-card h-100">
                            <div class="product-thumb">
                                <?php if ($hasSale): ?>
                                    <span class="badge bg-danger custom-badge">Sale</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark custom-badge">New Arrival</span>
                                <?php endif; ?>

                                <a href="/BT3/product-detail.php?slug=<?= e($product['slug']); ?>">
                                    <img src="<?= e($image); ?>" alt="<?= e($product['name']); ?>">
                                </a>
                            </div>

                            <div class="product-body">
                                <h5 class="product-name">
                                    <a 
                                        href="/BT3/product-detail.php?slug=<?= e($product['slug']); ?>"
                                        class="text-dark text-decoration-none"
                                    >
                                        <?= e($product['name']); ?>
                                    </a>
                                </h5>

                                <p class="product-color">
                                    <?= e($product['short_description'] ?: 'Sản phẩm nổi bật của Dứa Store'); ?>
                                </p>

                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <span class="product-price">
                                            <?= format_price($displayPrice); ?>
                                        </span>

                                        <?php if ($hasSale): ?>
                                            <small class="old-price d-block">
                                                <?= format_price($product['min_price']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>

                                    <a 
                                        href="/BT3/product-detail.php?slug=<?= e($product['slug']); ?>" 
                                        class="btn btn-dark btn-sm rounded-0"
                                    >
                                        Mua ngay
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-warning mb-0 rounded-0">
                        Chưa có sản phẩm nổi bật trong database. 
                        Hãy vào trang admin và bật trạng thái nổi bật cho sản phẩm.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- BANNER SALE -->
<section class="sale-banner py-5">
    <div class="container text-center text-white">
        <p class="text-uppercase mb-2">Sale mùa này</p>
        <h2 class="display-5 fw-bold">GIẢM ĐẾN 40%</h2>
        <p class="mb-4">Áp dụng cho một số dòng giày, quần áo và phụ kiện chọn lọc</p>
        <a href="/BT3/products.php?sale=1" class="btn btn-warning rounded-0 px-4">
            Xem sản phẩm sale
        </a>
    </div>
</section>

<!-- NEWSLETTER 
<section class="py-5 bg-light">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-lg-7">
                <h2 class="section-title">ĐĂNG KÝ NHẬN MAIL</h2>
                <p class="text-muted">
                    Hãy để lại email để nhận thông tin sản phẩm mới, chương trình giảm giá và ưu đãi từ Dứa Store.
                </p>

                <form class="row g-2 mt-3" action="#" method="POST">
                    <div class="col-md-9">
                        <input 
                            type="email" 
                            class="form-control rounded-0" 
                            placeholder="Nhập email của bạn"
                        >
                    </div>

                    <div class="col-md-3">
                        <button type="button" class="btn btn-dark w-100 rounded-0">
                            Đăng ký
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
-->

<?php require_once "includes/footer.php"; ?>