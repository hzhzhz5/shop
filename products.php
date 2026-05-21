<?php
require_once "config/database.php";
require_once "includes/functions.php";

// Lấy dữ liệu filter từ URL
$category = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$gender   = isset($_GET['gender']) ? trim($_GET['gender']) : '';
$sale     = isset($_GET['sale']) ? (int) $_GET['sale'] : 0;
$keyword  = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// Lấy danh sách category để đổ vào bộ lọc
$categorySql = "SELECT id, name FROM categories WHERE status = 1 ORDER BY id ASC";
$categoryResult = $conn->query($categorySql);

// Tạo điều kiện WHERE
$where = [];
$where[] = "p.status = 1";
$where[] = "pv.status = 1";

if ($category > 0) {
    $where[] = "p.category_id = " . $category;
}

if (in_array($gender, ['male', 'female', 'unisex'], true)) {
    $genderEscaped = $conn->real_escape_string($gender);
    $where[] = "p.gender = '{$genderEscaped}'";
}

if ($sale === 1) {
    $where[] = "pv.sale_price IS NOT NULL AND pv.sale_price < pv.price";
}

if ($keyword !== '') {
    $keywordEscaped = $conn->real_escape_string($keyword);
    $where[] = "(p.name LIKE '%{$keywordEscaped}%' OR p.short_description LIKE '%{$keywordEscaped}%')";
}

$whereSql = implode(' AND ', $where);

// Query lấy danh sách sản phẩm
$productSql = "
    SELECT 
        p.id,
        p.name,
        p.slug,
        p.short_description,
        p.gender,
        c.name AS category_name,
        MIN(pv.price) AS min_price,
        MIN(
            CASE 
                WHEN pv.sale_price IS NOT NULL AND pv.sale_price < pv.price 
                THEN pv.sale_price 
                ELSE NULL 
            END
        ) AS min_sale_price,
        SUM(CASE WHEN pv.stock > 0 THEN pv.stock ELSE 0 END) AS total_stock,
        (
            SELECT pi.image_path
            FROM product_images pi
            WHERE pi.product_id = p.id
            ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
            LIMIT 1
        ) AS primary_image
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    INNER JOIN product_variants pv ON pv.product_id = p.id
    WHERE {$whereSql}
    GROUP BY p.id, p.name, p.slug, p.short_description, p.gender, c.name
    ORDER BY p.id DESC
";

$productResult = $conn->query($productSql);

require_once "includes/header.php";
require_once "includes/navbar.php";
?>

<section class="page-banner">
    <div class="container">
        <div class="page-banner-content text-white">
            <p class="mb-2 text-uppercase">Dứa Store</p>
            <h1 class="fw-bold">TẤT CẢ SẢN PHẨM</h1>
            <p class="mb-0">Lọc theo danh mục, giới tính, từ khóa và trạng thái sale</p>
        </div>
    </div>
</section>

<section class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/BT3/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Sản phẩm</li>
            </ol>
        </nav>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Bộ lọc -->
            <div class="col-lg-3">
                <div class="filter-box mb-4">
                    <h5 class="filter-title">Tìm kiếm & lọc</h5>

                    <form action="/BT3/products.php" method="GET">
                        <div class="mb-3">
                            <label class="form-label">Từ khóa</label>
                            <input 
                                type="text" 
                                name="keyword" 
                                class="form-control" 
                                value="<?= e($keyword); ?>"
                                placeholder="Nhập tên sản phẩm..."
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Danh mục</label>
                            <select name="category" class="form-select">
                                <option value="0">-- Tất cả --</option>
                                <?php if ($categoryResult && $categoryResult->num_rows > 0): ?>
                                    <?php while ($cat = $categoryResult->fetch_assoc()): ?>
                                        <option value="<?= $cat['id']; ?>" <?= ($category == $cat['id']) ? 'selected' : ''; ?>>
                                            <?= e($cat['name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Giới tính</label>
                            <select name="gender" class="form-select">
                                <option value="">-- Tất cả --</option>
                                <option value="male" <?= ($gender === 'male') ? 'selected' : ''; ?>>Nam</option>
                                <option value="female" <?= ($gender === 'female') ? 'selected' : ''; ?>>Nữ</option>
                                <option value="unisex" <?= ($gender === 'unisex') ? 'selected' : ''; ?>>Unisex</option>
                            </select>
                        </div>

                        <div class="form-check mb-3">
                            <input 
                                class="form-check-input" 
                                type="checkbox" 
                                name="sale" 
                                value="1" 
                                id="saleOnly"
                                <?= ($sale === 1) ? 'checked' : ''; ?>
                            >
                            <label class="form-check-label" for="saleOnly">
                                Chỉ hiện sản phẩm đang sale
                            </label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-dark rounded-0">Lọc sản phẩm</button>
                            <a href="/BT3/products.php" class="btn btn-outline-secondary rounded-0">Xóa bộ lọc</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danh sách sản phẩm -->
            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h2 class="section-title text-start mb-1">DANH SÁCH SẢN PHẨM</h2>
                        <p class="text-muted mb-0">
                            <?= ($productResult && $productResult->num_rows > 0) ? $productResult->num_rows : 0; ?> sản phẩm
                        </p>
                    </div>
                </div>

                <div class="row g-4">
                    <?php if ($productResult && $productResult->num_rows > 0): ?>
                        <?php while ($product = $productResult->fetch_assoc()): ?>
                            <?php
                                $displayPrice = $product['min_sale_price'] ? $product['min_sale_price'] : $product['min_price'];
                                $image = $product['primary_image'] ?: 'https://via.placeholder.com/600x600?text=No+Image';
                            ?>
                            <div class="col-sm-6 col-xl-4">
                                <div class="product-card h-100">
                                    <div class="product-thumb">
                                        <img src="<?= e($image); ?>" alt="<?= e($product['name']); ?>">
                                    </div>

                                    <div class="product-body">
                                        <div class="product-meta small text-muted mb-2">
                                            <span><?= e($product['category_name']); ?></span>
                                            <span class="mx-1">•</span>
                                            <span><?= e($product['gender']); ?></span>
                                        </div>

                                        <h5 class="product-name"><?= e($product['name']); ?></h5>
                                        <p class="product-color"><?= e($product['short_description']); ?></p>

                                        <?php if ((int)$product['total_stock'] > 0): ?>
                                            <p class="stock-text in-stock mb-2">Còn hàng: <?= (int)$product['total_stock']; ?></p>
                                        <?php else: ?>
                                            <p class="stock-text out-stock mb-2">Tạm hết hàng</p>
                                        <?php endif; ?>

                                        <div class="d-flex justify-content-between align-items-end">
                                            <div>
                                                <span class="product-price"><?= format_price($displayPrice); ?></span>
                                                <?php if (!empty($product['min_sale_price'])): ?>
                                                    <small class="old-price d-block"><?= format_price($product['min_price']); ?></small>
                                                <?php endif; ?>
                                            </div>

                                            <a href="/BT3/product-detail.php?slug=<?= e($product['slug']); ?>" class="btn btn-dark btn-sm rounded-0">
                                                Xem
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-warning mb-0">
                                Không tìm thấy sản phẩm phù hợp.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once "includes/footer.php"; ?>