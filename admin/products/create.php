<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";
require_once "../../includes/functions.php";

function uploadMultipleProductImages(array $files): array {
    $uploadedPaths = [];

    $uploadDir = __DIR__ . '/../../uploads/products/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    if (empty($files['name'][0])) {
        return $uploadedPaths;
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];

    foreach ($files['name'] as $index => $originalName) {
        if ($files['error'][$index] !== UPLOAD_ERR_OK) {
            continue;
        }

        $tmpName = $files['tmp_name'][$index];
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            continue;
        }

        $newName = uniqid('product_', true) . '.' . $ext;
        $targetPath = $uploadDir . $newName;

        if (move_uploaded_file($tmpName, $targetPath)) {
            $uploadedPaths[] = '/BT3/uploads/products/' . $newName;
        }
    }

    return $uploadedPaths;
}

$categories = $conn->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY id ASC");
$colors = $conn->query("SELECT id, name FROM colors WHERE status = 1 ORDER BY id ASC");
$sizes = $conn->query("SELECT id, name, sort_order FROM sizes WHERE status = 1 ORDER BY sort_order ASC, id ASC");

$errors = [];
$name = '';
$slug = '';
$categoryId = 0;
$gender = 'unisex';
$shortDescription = '';
$description = '';
$status = 1;
$isFeatured = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $gender = trim($_POST['gender'] ?? 'unisex');
    $shortDescription = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $isFeatured = isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0;

    $variantColorIds = $_POST['variant_color_id'] ?? [];
    $imageColorIdRaw = trim((string)($_POST['image_color_id'] ?? ''));
    $imageColorId = $imageColorIdRaw === '' ? null : (int)$imageColorIdRaw;
    $variantSizeIds = $_POST['variant_size_id'] ?? [];
    $variantSkus = $_POST['variant_sku'] ?? [];
    $variantPrices = $_POST['variant_price'] ?? [];
    $variantSalePrices = $_POST['variant_sale_price'] ?? [];
    $variantStocks = $_POST['variant_stock'] ?? [];
    $variantStatuses = $_POST['variant_status'] ?? [];

    if ($name === '') {
        $errors[] = 'Vui lòng nhập tên sản phẩm.';
    }

    if ($slug === '') {
        $errors[] = 'Vui lòng nhập slug.';
    }

    if ($categoryId <= 0) {
        $errors[] = 'Vui lòng chọn danh mục.';
    }

    if (!in_array($gender, ['male', 'female', 'unisex'], true)) {
        $errors[] = 'Giới tính không hợp lệ.';
    }

    $checkSlugSql = "SELECT id FROM products WHERE slug = ? LIMIT 1";
    $checkSlugStmt = $conn->prepare($checkSlugSql);
    $checkSlugStmt->bind_param("s", $slug);
    $checkSlugStmt->execute();
    $checkSlugResult = $checkSlugStmt->get_result();

    if ($checkSlugResult && $checkSlugResult->num_rows > 0) {
        $errors[] = 'Slug đã tồn tại.';
    }

    $variantRows = [];
    $variantKeys = [];

    for ($i = 0; $i < count($variantColorIds); $i++) {
        $colorId = (int)($variantColorIds[$i] ?? 0);
        $sizeId = (int)($variantSizeIds[$i] ?? 0);
        $sku = trim($variantSkus[$i] ?? '');
        $price = (float)($variantPrices[$i] ?? 0);
        $salePriceRaw = trim((string)($variantSalePrices[$i] ?? ''));
        $salePrice = $salePriceRaw === '' ? null : (float)$salePriceRaw;
        $stock = (int)($variantStocks[$i] ?? 0);
        $variantStatus = 1;
        //$variantStatus = isset($variantStatuses[$i]) ? (int)$variantStatuses[$i] : 1;

        if ($colorId <= 0 && $sizeId <= 0 && $sku === '' && $price <= 0) {
            continue;
        }

        if ($colorId <= 0 || $sizeId <= 0 || $sku === '' || $price <= 0) {
            $errors[] = 'Mỗi biến thể phải có màu, size, SKU và giá.';
            continue;
        }

        $key = $colorId . '-' . $sizeId;
        if (isset($variantKeys[$key])) {
            $errors[] = 'Biến thể màu + size bị trùng.';
            continue;
        }
        $variantKeys[$key] = true;

        $variantRows[] = [
            'color_id' => $colorId,
            'size_id' => $sizeId,
            'sku' => $sku,
            'price' => $price,
            'sale_price' => $salePrice,
            'stock' => $stock,
            'status' => $variantStatus
        ];
    }

    if (empty($variantRows)) {
        $errors[] = 'Phải có ít nhất 1 biến thể sản phẩm.';
    }

    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            $insertProductSql = "
                INSERT INTO products (
                    category_id, name, slug, gender, short_description, description, status, is_featured
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $insertProductStmt = $conn->prepare($insertProductSql);
            $insertProductStmt->bind_param(
                "isssssii",
                $categoryId,
                $name,
                $slug,
                $gender,
                $shortDescription,
                $description,
                $status,
                $isFeatured
            );
            $insertProductStmt->execute();

            $productId = $conn->insert_id;

            $insertVariantSql = "
                INSERT INTO product_variants (
                    product_id, color_id, size_id, sku, price, sale_price, stock, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $insertVariantStmt = $conn->prepare($insertVariantSql);

            foreach ($variantRows as $variant) {
                $insertVariantStmt->bind_param(
                    "iiisddii",
                    $productId,
                    $variant['color_id'],
                    $variant['size_id'],
                    $variant['sku'],
                    $variant['price'],
                    $variant['sale_price'],
                    $variant['stock'],
                    $variant['status']
                );
                $insertVariantStmt->execute();
            }

            $uploadedImages = uploadMultipleProductImages($_FILES['images'] ?? []);
            if (!empty($uploadedImages)) {
                foreach ($uploadedImages as $index => $imagePath) {
                    $isPrimary = $index === 0 ? 1 : 0;
                    $sortOrder = $index + 1;

                    if ($imageColorId === null) {
                        $insertImageSql = "
                            INSERT INTO product_images (product_id, color_id, image_path, is_primary, sort_order)
                            VALUES (?, NULL, ?, ?, ?)
                        ";
                        $insertImageStmt = $conn->prepare($insertImageSql);
                        $insertImageStmt->bind_param(
                            "isii",
                            $productId,
                            $imagePath,
                            $isPrimary,
                            $sortOrder
                        );
                    } else {
                        $insertImageSql = "
                            INSERT INTO product_images (product_id, color_id, image_path, is_primary, sort_order)
                            VALUES (?, ?, ?, ?, ?)
                        ";
                        $insertImageStmt = $conn->prepare($insertImageSql);
                        $insertImageStmt->bind_param(
                            "iisii",
                            $productId,
                            $imageColorId,
                            $imagePath,
                            $isPrimary,
                            $sortOrder
                        );
                    }

                    $insertImageStmt->execute();
                }
            }

            $conn->commit();
            $_SESSION['flash_success'] = 'Thêm sản phẩm thành công.';
            header("Location: /BT3/admin/products/index.php");
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $errors[] = 'Không thể thêm sản phẩm: ' . $e->getMessage();
        }
    }
}

$categoryOptions = [];
$categoryRes = $conn->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY id ASC");
while ($row = $categoryRes->fetch_assoc()) {
    $categoryOptions[] = $row;
}

$colorOptions = [];
$colorRes = $conn->query("SELECT id, name FROM colors WHERE status = 1 ORDER BY id ASC");
while ($row = $colorRes->fetch_assoc()) {
    $colorOptions[] = $row;
}

$sizeOptions = [];
$sizeRes = $conn->query("SELECT id, name FROM sizes WHERE status = 1 ORDER BY sort_order ASC, id ASC");
while ($row = $sizeRes->fetch_assoc()) {
    $sizeOptions[] = $row;
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<h1 class="section-title text-start mb-4">THÊM SẢN PHẨM</h1>

<div class="admin-form-box">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            <div class="col-lg-8">
                <h4 class="mb-3">Thông tin chung</h4>

                <div class="mb-3">
                    <label class="form-label">Tên sản phẩm</label>
                    <input type="text" name="name" class="form-control" value="<?= e($name); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Slug</label>
                    <input type="text" name="slug" class="form-control" value="<?= e($slug); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mô tả ngắn</label>
                    <input type="text" name="short_description" class="form-control" value="<?= e($shortDescription); ?>">
                </div>

                <div class="mb-4">
                    <label class="form-label">Mô tả chi tiết</label>
                    <textarea name="description" class="form-control" rows="5"><?= e($description); ?></textarea>
                </div>

                <h4 class="mb-3">Biến thể màu / size</h4>

                <div id="variantRows"></div>

                <button type="button" id="addVariantBtn" class="btn btn-outline-dark rounded-0 mb-4">
                    + Thêm biến thể
                </button>

                <h4 class="mb-3">Ảnh sản phẩm</h4>
                <div class="mb-3">
                    <label class="form-label">Upload nhiều ảnh</label>
                    <input type="file" name="images[]" class="form-control" multiple accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="mb-4">
                    <label class="form-label">Gắn màu cho lô ảnh upload này</label>
                    <select name="image_color_id" class="form-select">
                        <option value="">Ảnh chung (không gắn màu)</option>
                        <?php foreach ($colorOptions as $color): ?>
                            <option value="<?= (int)$color['id']; ?>">
                                <?= e($color['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">
                        Nếu chọn một màu, toàn bộ ảnh upload trong lần này sẽ được gắn cho màu đó.
                        Nếu không chọn, ảnh sẽ là ảnh chung của sản phẩm.
                    </small>
                </div>
            </div>

            <div class="col-lg-4">
                <h4 class="mb-3">Thiết lập</h4>

                <div class="mb-3">
                    <label class="form-label">Danh mục</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">-- Chọn danh mục --</option>
                        <?php foreach ($categoryOptions as $category): ?>
                            <option value="<?= (int)$category['id']; ?>" <?= $categoryId === (int)$category['id'] ? 'selected' : ''; ?>>
                                <?= e($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Giới tính</label>
                    <select name="gender" class="form-select">
                        <option value="male" <?= $gender === 'male' ? 'selected' : ''; ?>>Nam</option>
                        <option value="female" <?= $gender === 'female' ? 'selected' : ''; ?>>Nữ</option>
                        <option value="unisex" <?= $gender === 'unisex' ? 'selected' : ''; ?>>Unisex</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="1" <?= $status === 1 ? 'selected' : ''; ?>>Hiển thị</option>
                        <option value="0" <?= $status === 0 ? 'selected' : ''; ?>>Ẩn</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">Nổi bật</label>
                    <select name="is_featured" class="form-select">
                        <option value="1" <?= $isFeatured === 1 ? 'selected' : ''; ?>>Có</option>
                        <option value="0" <?= $isFeatured === 0 ? 'selected' : ''; ?>>Không</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-dark rounded-0 w-100 mb-2">Lưu sản phẩm</button>
                <a href="/BT3/admin/products/index.php" class="btn btn-outline-secondary rounded-0 w-100">Quay lại</a>
            </div>
        </div>
    </form>
</div>

<template id="variantTemplate">
    <div class="variant-row border p-3 mb-3 bg-white">
        <div class="row g-3">
            <div class="col-lg-3 col-md-6">
                <label class="form-label">Màu</label>
                <select name="variant_color_id[]" class="form-select" required>
                    <option value="">-- Màu --</option>
                    <?php foreach ($colorOptions as $color): ?>
                        <option value="<?= (int)$color['id']; ?>"><?= e($color['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3 col-md-6">
                <label class="form-label">Size</label>
                <select name="variant_size_id[]" class="form-select" required>
                    <option value="">-- Size --</option>
                    <?php foreach ($sizeOptions as $size): ?>
                        <option value="<?= (int)$size['id']; ?>"><?= e($size['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3 col-md-6">
                <label class="form-label">SKU</label>
                <input type="text" name="variant_sku[]" class="form-control" required>
            </div>

            <div class="col-lg-3 col-md-6">
                <label class="form-label">Giá</label>
                <input type="number" step="0.01" min="0" name="variant_price[]" class="form-control" required>
            </div>

            <div class="col-lg-4 col-md-6">
                <label class="form-label">Giá sale</label>
                <input type="number" step="0.01" min="0" name="variant_sale_price[]" class="form-control">
            </div>

            <div class="col-lg-4 col-md-3">
                <label class="form-label">Kho</label>
                <input type="number" min="0" name="variant_stock[]" class="form-control" value="0">
            </div>

            <div class="col-lg-4 col-md-3">
                <label class="form-label">Trạng thái</label>
                <select name="variant_status[]" class="form-select">
                    <option value="1">Hiển thị</option>
                    <option value="0">Ẩn</option>
                </select>
            </div>

            <div class="col-12 text-end">
                <button type="button" class="btn btn-danger btn-sm rounded-0 remove-variant-btn">Xóa dòng</button>
            </div>
        </div>
    </div>
</template>

<script>
const variantRows = document.getElementById('variantRows');
const variantTemplate = document.getElementById('variantTemplate');
const addVariantBtn = document.getElementById('addVariantBtn');

function addVariantRow() {
    const clone = variantTemplate.content.cloneNode(true);
    variantRows.appendChild(clone);
}

addVariantBtn.addEventListener('click', addVariantRow);

variantRows.addEventListener('click', function (e) {
    if (e.target.classList.contains('remove-variant-btn')) {
        const rows = variantRows.querySelectorAll('.variant-row');
        if (rows.length <= 1) {
            showWarning('Phải có ít nhất 1 biến thể.');
            return;
        }
        e.target.closest('.variant-row').remove();
    }
});

addVariantRow();
</script>

<?php require_once "../includes/footer.php"; ?>