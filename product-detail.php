<?php
require_once "config/database.php";
require_once "includes/functions.php";

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if ($slug === '') {
    header("Location: /BT3/products.php");
    exit;
}

// =========================
// Lấy thông tin sản phẩm
// =========================
$productSql = "
    SELECT 
        p.*,
        c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.slug = ?
      AND p.status = 1
    LIMIT 1
";

$productStmt = $conn->prepare($productSql);
$productStmt->bind_param("s", $slug);
$productStmt->execute();
$productResult = $productStmt->get_result();

if (!$productResult || $productResult->num_rows === 0) {
    require_once "includes/header.php";
    require_once "includes/navbar.php";
    echo '<div class="container py-5"><div class="alert alert-warning">Không tìm thấy sản phẩm.</div></div>';
    require_once "includes/footer.php";
    exit;
}

$product = $productResult->fetch_assoc();
$productId = (int)$product['id'];

// =========================
// Lấy variants
// =========================
$variantSql = "
    SELECT 
        pv.id AS variant_id,
        pv.sku,
        pv.price,
        pv.sale_price,
        pv.stock,
        c.id AS color_id,
        c.name AS color_name,
        c.hex_code,
        s.id AS size_id,
        s.name AS size_name,
        s.sort_order
    FROM product_variants pv
    INNER JOIN colors c ON c.id = pv.color_id
    INNER JOIN sizes s ON s.id = pv.size_id
    WHERE pv.product_id = ?
      AND pv.status = 1
    ORDER BY c.id ASC, s.sort_order ASC
";

$variantStmt = $conn->prepare($variantSql);
$variantStmt->bind_param("i", $productId);
$variantStmt->execute();
$variantResult = $variantStmt->get_result();

$variants = [];
$colors = [];
$sizes = [];
$minPrice = null;
$minSalePrice = null;

while ($row = $variantResult->fetch_assoc()) {
    $row['variant_id'] = (int)$row['variant_id'];
    $row['price'] = (float)$row['price'];
    $row['sale_price'] = $row['sale_price'] !== null ? (float)$row['sale_price'] : null;
    $row['stock'] = (int)$row['stock'];
    $row['color_id'] = (int)$row['color_id'];
    $row['size_id'] = (int)$row['size_id'];
    $row['sort_order'] = (int)$row['sort_order'];

    $variants[] = $row;

    if (!isset($colors[$row['color_id']])) {
        $colors[$row['color_id']] = [
            'id' => $row['color_id'],
            'name' => $row['color_name'],
            'hex_code' => $row['hex_code'],
            'has_stock' => false
        ];
    }

    if ($row['stock'] > 0) {
        $colors[$row['color_id']]['has_stock'] = true;
    }

    if (!isset($sizes[$row['size_id']])) {
        $sizes[$row['size_id']] = [
            'id' => $row['size_id'],
            'name' => $row['size_name'],
            'sort_order' => $row['sort_order'],
            'has_stock' => false
        ];
    }

    if ($row['stock'] > 0) {
        $sizes[$row['size_id']]['has_stock'] = true;
    }

    if ($minPrice === null || $row['price'] < $minPrice) {
        $minPrice = $row['price'];
    }

    if ($row['sale_price'] !== null && $row['sale_price'] < $row['price']) {
        if ($minSalePrice === null || $row['sale_price'] < $minSalePrice) {
            $minSalePrice = $row['sale_price'];
        }
    }
}

// sắp xếp sizes theo sort_order
$sizes = array_values($sizes);
usort($sizes, function ($a, $b) {
    return $a['sort_order'] <=> $b['sort_order'];
});

$colors = array_values($colors);

// =========================
// Lấy ảnh sản phẩm
// =========================
$imageSql = "
    SELECT 
        id,
        product_id,
        color_id,
        image_path,
        is_primary,
        sort_order
    FROM product_images
    WHERE product_id = ?
    ORDER BY is_primary DESC, sort_order ASC, id ASC
";

$imageStmt = $conn->prepare($imageSql);
$imageStmt->bind_param("i", $productId);
$imageStmt->execute();
$imageResult = $imageStmt->get_result();

$allImages = [];
$imagesByColor = [];

while ($img = $imageResult->fetch_assoc()) {
    $img['id'] = (int)$img['id'];
    $img['product_id'] = (int)$img['product_id'];
    $img['color_id'] = $img['color_id'] !== null ? (int)$img['color_id'] : null;
    $img['is_primary'] = (int)$img['is_primary'];
    $img['sort_order'] = (int)$img['sort_order'];

    $allImages[] = $img;

    if ($img['color_id'] !== null) {
        if (!isset($imagesByColor[$img['color_id']])) {
            $imagesByColor[$img['color_id']] = [];
        }
        $imagesByColor[$img['color_id']][] = $img;
    }
}

$defaultMainImage = count($allImages) > 0
    ? $allImages[0]['image_path']
    : 'https://via.placeholder.com/900x900?text=No+Image';

// =========================
// Sản phẩm liên quan
// =========================
$relatedSql = "
    SELECT 
        p.id,
        p.name,
        p.slug,
        p.short_description,
        MIN(pv.price) AS min_price,
        MIN(
            CASE 
                WHEN pv.sale_price IS NOT NULL AND pv.sale_price < pv.price 
                THEN pv.sale_price 
                ELSE NULL 
            END
        ) AS min_sale_price,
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
      AND pv.status = 1
      AND p.category_id = ?
      AND p.id <> ?
    GROUP BY p.id, p.name, p.slug, p.short_description
    ORDER BY p.id DESC
    LIMIT 4
";

$relatedStmt = $conn->prepare($relatedSql);
$relatedStmt->bind_param("ii", $product['category_id'], $productId);
$relatedStmt->execute();
$relatedResult = $relatedStmt->get_result();

$genderMap = [
    'male' => 'Nam',
    'female' => 'Nữ',
    'unisex' => 'Unisex'
];

$genderLabel = $genderMap[$product['gender']] ?? $product['gender'];

$defaultDisplayPrice = $minSalePrice !== null ? $minSalePrice : $minPrice;

require_once "includes/header.php";
require_once "includes/navbar.php";
?>

<section class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/BT3/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="/BT3/products.php">Sản phẩm</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']); ?></li>
            </ol>
        </nav>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-5">
            <!-- Gallery -->
            <div class="col-lg-6">
                <div class="detail-main-image mb-3">
                    <img id="mainProductImage" src="<?= e($defaultMainImage); ?>" alt="<?= e($product['name']); ?>">
                </div>

                <div id="thumbnailWrapper" class="row g-3">
                    <?php if (!empty($allImages)): ?>
                        <?php foreach ($allImages as $index => $img): ?>
                            <div class="col-3">
                                <img 
                                    src="<?= e($img['image_path']); ?>"
                                    alt="thumb"
                                    class="detail-thumb <?= $index === 0 ? 'active-thumb' : ''; ?>"
                                >
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info -->
            <div class="col-lg-6">
                <p class="text-uppercase text-warning fw-bold mb-2"><?= e($product['category_name']); ?></p>
                <h1 class="detail-title"><?= e($product['name']); ?></h1>
                <p class="detail-sku mb-3">
                    Giới tính: <strong><?= e($genderLabel); ?></strong>
                </p>

                <div class="mb-3">
                    <span id="detailPrice" class="detail-price">
                        <?= $defaultDisplayPrice !== null ? format_price($defaultDisplayPrice) : 'Liên hệ'; ?>
                    </span>

                    <?php if ($minSalePrice !== null && $minPrice !== null): ?>
                        <small id="detailOldPrice" class="old-price d-block mt-1">
                            <?= format_price($minPrice); ?>
                        </small>
                    <?php else: ?>
                        <small id="detailOldPrice" class="old-price d-block mt-1" style="display:none;"></small>
                    <?php endif; ?>
                </div>

                <p class="detail-desc">
                    <?= nl2br(e($product['description'] ?: $product['short_description'])); ?>
                </p>

                <!-- Chọn màu -->
                <div class="mb-4">
                    <h6 class="detail-label">Màu sắc</h6>
                    <div id="colorOptions" class="d-flex flex-wrap gap-2">
                        <?php foreach ($colors as $color): ?>
                            <button
                                type="button"
                                class="color-option <?= !$color['has_stock'] ? 'disabled-option' : ''; ?>"
                                data-color-id="<?= $color['id']; ?>"
                                title="<?= e($color['name']); ?>"
                                <?= !$color['has_stock'] ? 'disabled' : ''; ?>
                            >
                                <span 
                                    class="color-swatch" 
                                    style="background: <?= e($color['hex_code'] ?: '#ccc'); ?>;"
                                ></span>
                                <span class="color-name"><?= e($color['name']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <p id="selectedColorText" class="selection-text mt-2 mb-0">Chưa chọn màu</p>
                </div>

                <!-- Chọn size -->
                <div class="mb-4">
                    <h6 class="detail-label">Size</h6>
                    <div id="sizeOptions" class="d-flex flex-wrap gap-2">
                        <?php foreach ($sizes as $size): ?>
                            <button
                                type="button"
                                class="size-btn <?= !$size['has_stock'] ? 'disabled-option' : ''; ?>"
                                data-size-id="<?= $size['id']; ?>"
                                <?= !$size['has_stock'] ? 'disabled' : ''; ?>
                            >
                                <?= e($size['name']); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <p id="selectedSizeText" class="selection-text mt-2 mb-0">Chưa chọn size</p>
                </div>

                <!-- Tồn kho -->
                <div class="mb-4">
                    <p id="availabilityText" class="stock-text out-stock mb-0">
                        Vui lòng chọn màu và size để kiểm tra tồn kho.
                    </p>
                </div>
                            
                <!-- Form giả lập add to cart -->
                <form id="variantForm">
                    <input type="hidden" id="selectedVariantId" name="variant_id" value="">

                    <div class="mb-4">
                        <h6 class="detail-label">Số lượng</h6>
                        <div class="qty-box">
                            <button type="button" class="qty-btn" id="minusBtn" disabled>-</button>
                            <input type="text" id="qtyInput" value="1" readonly disabled>
                            <button type="button" class="qty-btn" id="plusBtn" disabled>+</button>
                        </div>
                    </div>

                    <div class="d-grid gap-3 d-sm-flex">
                        <button type="button" id="addToCartBtn" class="btn btn-dark rounded-0 px-4 py-3" disabled>
                            THÊM VÀO GIỎ HÀNG
                        </button>
                        <a href="/BT3/products.php" class="btn btn-outline-dark rounded-0 px-4 py-3">
                            QUAY LẠI
                        </a>
                    </div>
                </form>

                <hr class="my-4">

                <div class="product-meta">
                    <p><strong>Danh mục:</strong> <?= e($product['category_name']); ?></p>
                    <p><strong>Giới tính:</strong> <?= e($genderLabel); ?></p>
                    <p><strong>Mô tả ngắn:</strong> <?= e($product['short_description']); ?></p>
                </div>
            </div>
        </div>
    </div>
</section>
<!--
<section class="pb-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="info-box h-100">
                    <h4>Thông tin sản phẩm</h4>
                    <p>
                        Sản phẩm được quản lý theo biến thể màu và size. Giá bán và tồn kho thay đổi tùy theo biến thể được chọn.
                    </p>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="info-box h-100">
                    <h4>Quy tắc chọn biến thể</h4>
                    <p>
                        Khi một màu hoặc size hết hàng, nút tương ứng sẽ bị mờ/disable. Bạn cần chọn biến thể hợp lệ trước khi tăng số lượng.
                    </p>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="info-box h-100">
                    <h4>Chuẩn bị cho bước giỏ hàng</h4>
                    <p>
                        Trang này đã sẵn sàng cho bước tiếp theo là thêm vào giỏ hàng theo <strong>variant_id</strong>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
                        -->
<?php if ($relatedResult && $relatedResult->num_rows > 0): ?>
<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title text-start mb-0">SẢN PHẨM LIÊN QUAN</h2>
            <a href="/BT3/products.php" class="btn btn-outline-dark rounded-0">Xem thêm</a>
        </div>

        <div class="row g-4">
            <?php while ($related = $relatedResult->fetch_assoc()): ?>
                <?php
                    $relatedDisplayPrice = $related['min_sale_price'] ? $related['min_sale_price'] : $related['min_price'];
                    $relatedImage = $related['primary_image'] ?: 'https://via.placeholder.com/600x600?text=No+Image';
                ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="product-card h-100">
                        <div class="product-thumb">
                            <img src="<?= e($relatedImage); ?>" alt="<?= e($related['name']); ?>">
                        </div>
                        <div class="product-body">
                            <h5 class="product-name"><?= e($related['name']); ?></h5>
                            <p class="product-color"><?= e($related['short_description']); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="product-price"><?= format_price($relatedDisplayPrice); ?></span>
                                    <?php if (!empty($related['min_sale_price'])): ?>
                                        <small class="old-price d-block"><?= format_price($related['min_price']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <a href="/BT3/product-detail.php?slug=<?= e($related['slug']); ?>" class="btn btn-dark btn-sm rounded-0">
                                    Xem
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
const variants = <?= json_encode($variants, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const allImages = <?= json_encode($allImages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const imagesByColor = <?= json_encode($imagesByColor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

let selectedColorId = null;
let selectedSizeId = null;

const defaultPrice = <?= json_encode($defaultDisplayPrice); ?>;
const defaultOldPrice = <?= json_encode($minSalePrice !== null ? $minPrice : null); ?>;

const colorButtons = document.querySelectorAll('.color-option');
const sizeButtons = document.querySelectorAll('.size-btn');
const detailPrice = document.getElementById('detailPrice');
const detailOldPrice = document.getElementById('detailOldPrice');
const availabilityText = document.getElementById('availabilityText');
const selectedColorText = document.getElementById('selectedColorText');
const selectedSizeText = document.getElementById('selectedSizeText');
const selectedVariantId = document.getElementById('selectedVariantId');
const addToCartBtn = document.getElementById('addToCartBtn');
const qtyInput = document.getElementById('qtyInput');
const minusBtn = document.getElementById('minusBtn');
const plusBtn = document.getElementById('plusBtn');
const mainProductImage = document.getElementById('mainProductImage');
const thumbnailWrapper = document.getElementById('thumbnailWrapper');

function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN').format(Number(price)) + 'đ';
}

function getVariant(colorId, sizeId) {
    return variants.find(v =>
        Number(v.color_id) === Number(colorId) &&
        Number(v.size_id) === Number(sizeId)
    ) || null;
}

// Màu còn khả dụng nếu:
// - không chọn size: màu đó có ít nhất 1 size còn hàng
// - đã chọn size: màu đó phải có đúng size đang chọn và còn hàng
function colorHasAvailableStock(colorId, sizeId = null) {
    return variants.some(v =>
        Number(v.color_id) === Number(colorId) &&
        Number(v.stock) > 0 &&
        (sizeId === null || Number(v.size_id) === Number(sizeId))
    );
}

// Size còn khả dụng nếu:
// - không chọn màu: size đó có ít nhất 1 màu còn hàng
// - đã chọn màu: size đó phải thuộc đúng màu đang chọn và còn hàng
function sizeHasAvailableStock(sizeId, colorId = null) {
    return variants.some(v =>
        Number(v.size_id) === Number(sizeId) &&
        Number(v.stock) > 0 &&
        (colorId === null || Number(v.color_id) === Number(colorId))
    );
}

function renderImages(colorId = null) {
    let images = [];

    if (colorId !== null) {
        const colorImages = allImages.filter(img => Number(img.color_id) === Number(colorId));
        const commonImages = allImages.filter(img => img.color_id === null);

        images = [...colorImages, ...commonImages];
    } else {
        images = allImages;
    }

    if (!images || images.length === 0) {
        return;
    }

    mainProductImage.src = images[0].image_path;

    let html = '';
    images.forEach((img, index) => {
        html += `
            <div class="col-3">
                <img 
                    src="${img.image_path}" 
                    alt="thumb"
                    class="detail-thumb ${index === 0 ? 'active-thumb' : ''}"
                >
            </div>
        `;
    });

    thumbnailWrapper.innerHTML = html;

    const thumbs = thumbnailWrapper.querySelectorAll('.detail-thumb');
    thumbs.forEach(thumb => {
        thumb.addEventListener('click', function () {
            mainProductImage.src = this.src;
            thumbs.forEach(item => item.classList.remove('active-thumb'));
            this.classList.add('active-thumb');
        });
    });
}

function renderColorOptions() {
    colorButtons.forEach(btn => {
        const colorId = Number(btn.dataset.colorId);
        const available = colorHasAvailableStock(colorId, selectedSizeId);

        btn.disabled = !available;
        btn.classList.toggle('disabled-option', !available);
        btn.classList.toggle('active-option', selectedColorId === colorId);
    });

    // Nếu màu đang chọn không còn hợp lệ với size hiện tại thì bỏ chọn
    if (selectedColorId !== null && !colorHasAvailableStock(selectedColorId, selectedSizeId)) {
        selectedColorId = null;
    }
}

function renderSizeOptions() {
    sizeButtons.forEach(btn => {
        const sizeId = Number(btn.dataset.sizeId);
        const available = sizeHasAvailableStock(sizeId, selectedColorId);

        btn.disabled = !available;
        btn.classList.toggle('disabled-option', !available);
        btn.classList.toggle('active', selectedSizeId === sizeId);
    });

    // Nếu size đang chọn không còn hợp lệ với màu hiện tại thì bỏ chọn
    if (selectedSizeId !== null && !sizeHasAvailableStock(selectedSizeId, selectedColorId)) {
        selectedSizeId = null;
    }
}

function updateTexts() {
    const activeColorBtn = [...colorButtons].find(btn => Number(btn.dataset.colorId) === selectedColorId);
    const activeSizeBtn = [...sizeButtons].find(btn => Number(btn.dataset.sizeId) === selectedSizeId);

    selectedColorText.textContent = activeColorBtn
        ? 'Đã chọn màu: ' + activeColorBtn.querySelector('.color-name').textContent
        : 'Chưa chọn màu';

    selectedSizeText.textContent = activeSizeBtn
        ? 'Đã chọn size: ' + activeSizeBtn.textContent.trim()
        : 'Chưa chọn size';
}

function updateVariantInfo() {
    const variant = (selectedColorId !== null && selectedSizeId !== null)
        ? getVariant(selectedColorId, selectedSizeId)
        : null;

    if (variant && Number(variant.stock) > 0) {
        const currentPrice = (
            variant.sale_price &&
            Number(variant.sale_price) < Number(variant.price)
        ) ? variant.sale_price : variant.price;

        detailPrice.textContent = formatPrice(currentPrice);

        if (variant.sale_price && Number(variant.sale_price) < Number(variant.price)) {
            detailOldPrice.style.display = 'block';
            detailOldPrice.textContent = formatPrice(variant.price);
        } else {
            detailOldPrice.style.display = 'none';
            detailOldPrice.textContent = '';
        }

        availabilityText.textContent = 'Còn hàng: ' + variant.stock;
        availabilityText.className = 'stock-text in-stock mb-0';

        selectedVariantId.value = variant.variant_id;
        qtyInput.disabled = false;
        minusBtn.disabled = false;
        plusBtn.disabled = false;
        addToCartBtn.disabled = false;

        if (Number(qtyInput.value) > Number(variant.stock)) {
            qtyInput.value = 1;
        }
    } else {
        detailPrice.textContent = defaultPrice ? formatPrice(defaultPrice) : 'Liên hệ';

        if (defaultOldPrice) {
            detailOldPrice.style.display = 'block';
            detailOldPrice.textContent = formatPrice(defaultOldPrice);
        } else {
            detailOldPrice.style.display = 'none';
            detailOldPrice.textContent = '';
        }

        if (selectedColorId !== null || selectedSizeId !== null) {
            availabilityText.textContent = 'Hãy chọn thêm thuộc tính còn lại đang khả dụng.';
        } else {
            availabilityText.textContent = 'Bạn có thể chọn màu hoặc size trước.';
        }

        availabilityText.className = 'stock-text out-stock mb-0';

        selectedVariantId.value = '';
        qtyInput.value = 1;
        qtyInput.disabled = true;
        minusBtn.disabled = true;
        plusBtn.disabled = true;
        addToCartBtn.disabled = true;
    }
}

function refreshUI() {
    renderColorOptions();
    renderSizeOptions();
    updateTexts();
    updateVariantInfo();
    renderImages(selectedColorId);
}

// Chọn màu trước hoặc sau đều được
colorButtons.forEach(btn => {
    btn.addEventListener('click', function () {
        if (this.disabled) return;

        const colorId = Number(this.dataset.colorId);
        selectedColorId = (selectedColorId === colorId) ? null : colorId;

        // Nếu size đang chọn không còn hợp với màu mới thì bỏ chọn size
        if (selectedSizeId !== null && !sizeHasAvailableStock(selectedSizeId, selectedColorId)) {
            selectedSizeId = null;
        }

        refreshUI();
    });
});

// Chọn size trước hoặc sau đều được
sizeButtons.forEach(btn => {
    btn.addEventListener('click', function () {
        if (this.disabled) return;

        const sizeId = Number(this.dataset.sizeId);
        selectedSizeId = (selectedSizeId === sizeId) ? null : sizeId;

        // Nếu màu đang chọn không còn hợp với size mới thì bỏ chọn màu
        if (selectedColorId !== null && !colorHasAvailableStock(selectedColorId, selectedSizeId)) {
            selectedColorId = null;
        }

        refreshUI();
    });
});

minusBtn.addEventListener('click', function () {
    let value = parseInt(qtyInput.value, 10);
    if (value > 1) {
        qtyInput.value = value - 1;
    }
});

plusBtn.addEventListener('click', function () {
    const variant = (selectedColorId !== null && selectedSizeId !== null)
        ? getVariant(selectedColorId, selectedSizeId)
        : null;

    if (!variant) return;

    let value = parseInt(qtyInput.value, 10);
    if (value < Number(variant.stock)) {
        qtyInput.value = value + 1;
    }
});

addToCartBtn.addEventListener('click', function () {
    if (!selectedVariantId.value) {
        showWarning('Vui lòng chọn màu và size hợp lệ trước.');
        return;
    }

    const formData = new FormData();
    formData.append('variant_id', selectedVariantId.value);
    formData.append('qty', qtyInput.value);

    addToCartBtn.disabled = true;
    addToCartBtn.textContent = 'ĐANG XỬ LÝ...';

    fetch('/BT3/ajax/add-to-cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess(data.message);

            const cartCountEl = document.getElementById('cartCount');
            if (cartCountEl && typeof data.cart_count !== 'undefined') {
                cartCountEl.textContent = data.cart_count;
            }
        } else {
            showError(data.message || 'Có lỗi xảy ra.');
        }
    })
    .catch(error => {
        console.error(error);
        showError('Không thể kết nối tới server.');
    })
    .finally(() => {
        addToCartBtn.disabled = false;
        addToCartBtn.textContent = 'THÊM VÀO GIỎ HÀNG';
    });
});

refreshUI();
</script>

<?php require_once "includes/footer.php"; ?>