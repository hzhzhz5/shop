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

function tryDeleteUploadedFile(string $path): void {
    if (strpos($path, '/BT3/uploads/products/') === 0) {
        $fullPath = __DIR__ . '/../../' . ltrim(str_replace('/BT3/', '', $path), '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: /BT3/admin/products/index.php");
    exit;
}

$productSql = "SELECT * FROM products WHERE id = ? LIMIT 1";
$productStmt = $conn->prepare($productSql);
$productStmt->bind_param("i", $id);
$productStmt->execute();
$productResult = $productStmt->get_result();

if (!$productResult || $productResult->num_rows === 0) {
    $_SESSION['flash_error'] = 'Sản phẩm không tồn tại.';
    header("Location: /BT3/admin/products/index.php");
    exit;
}

$product = $productResult->fetch_assoc();

$variantSql = "
    SELECT *
    FROM product_variants
    WHERE product_id = ?
    ORDER BY id ASC
";
$variantStmt = $conn->prepare($variantSql);
$variantStmt->bind_param("i", $id);
$variantStmt->execute();
$variantResult = $variantStmt->get_result();

$existingVariants = [];
while ($row = $variantResult->fetch_assoc()) {
    $existingVariants[] = $row;
}

$imageSql = "
    SELECT *
    FROM product_images
    WHERE product_id = ?
    ORDER BY is_primary DESC, sort_order ASC, id ASC
";
$imageStmt = $conn->prepare($imageSql);
$imageStmt->bind_param("i", $id);
$imageStmt->execute();
$imageResult = $imageStmt->get_result();

$existingImages = [];
while ($row = $imageResult->fetch_assoc()) {
    $existingImages[] = $row;
}

$errors = [];

$name = $product['name'];
$slug = $product['slug'];
$categoryId = (int)$product['category_id'];
$gender = $product['gender'];
$shortDescription = $product['short_description'];
$description = $product['description'];
$status = (int)$product['status'];
$isFeatured = (int)$product['is_featured'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $gender = trim($_POST['gender'] ?? 'unisex');
    $shortDescription = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $isFeatured = isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0;

    $variantIds = $_POST['variant_id'] ?? [];
    $variantColorIds = $_POST['variant_color_id'] ?? [];
    $variantSizeIds = $_POST['variant_size_id'] ?? [];
    $variantSkus = $_POST['variant_sku'] ?? [];
    $variantPrices = $_POST['variant_price'] ?? [];
    $variantSalePrices = $_POST['variant_sale_price'] ?? [];
    $variantStocks = $_POST['variant_stock'] ?? [];
    $variantStatuses = $_POST['variant_status'] ?? [];

    $deleteImageIds = $_POST['delete_image_ids'] ?? [];
    $primaryImageId = isset($_POST['primary_image_id']) ? (int)$_POST['primary_image_id'] : 0;

    $existingImageColorIds = $_POST['existing_image_color_id'] ?? [];
    $newImageColorIdRaw = trim((string)($_POST['new_image_color_id'] ?? ''));
    $newImageColorId = $newImageColorIdRaw === '' ? null : (int)$newImageColorIdRaw;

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

    $checkSlugSql = "SELECT id FROM products WHERE slug = ? AND id <> ? LIMIT 1";
    $checkSlugStmt = $conn->prepare($checkSlugSql);
    $checkSlugStmt->bind_param("si", $slug, $id);
    $checkSlugStmt->execute();
    $checkSlugResult = $checkSlugStmt->get_result();

    if ($checkSlugResult && $checkSlugResult->num_rows > 0) {
        $errors[] = 'Slug đã tồn tại.';
    }

    $variantRows = [];
    $variantKeys = [];

    for ($i = 0; $i < count($variantColorIds); $i++) {
        $variantId = (int)($variantIds[$i] ?? 0);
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
            'id' => $variantId,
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
        $errors[] = 'Phải có ít nhất 1 biến thể.';
    }

    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            $updateProductSql = "
                UPDATE products
                SET category_id = ?, name = ?, slug = ?, gender = ?, short_description = ?, description = ?, status = ?, is_featured = ?
                WHERE id = ?
            ";
            $updateProductStmt = $conn->prepare($updateProductSql);
            $updateProductStmt->bind_param(
                "isssssiii",
                $categoryId,
                $name,
                $slug,
                $gender,
                $shortDescription,
                $description,
                $status,
                $isFeatured,
                $id
            );
            $updateProductStmt->execute();

            $submittedExistingVariantIds = [];

            foreach ($variantRows as $variant) {
                if ((int)$variant['id'] > 0) {
                    $submittedExistingVariantIds[] = (int)$variant['id'];

                    $updateVariantSql = "
                        UPDATE product_variants
                        SET color_id = ?, size_id = ?, sku = ?, price = ?, sale_price = ?, stock = ?, status = ?
                        WHERE id = ? AND product_id = ?
                    ";
                    $updateVariantStmt = $conn->prepare($updateVariantSql);
                    $updateVariantStmt->bind_param(
                        "iisddiiii",
                        $variant['color_id'],
                        $variant['size_id'],
                        $variant['sku'],
                        $variant['price'],
                        $variant['sale_price'],
                        $variant['stock'],
                        $variant['status'],
                        $variant['id'],
                        $id
                    );
                    $updateVariantStmt->execute();
                } else {
                    $insertVariantSql = "
                        INSERT INTO product_variants (
                            product_id, color_id, size_id, sku, price, sale_price, stock, status
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ";
                    $insertVariantStmt = $conn->prepare($insertVariantSql);
                    $insertVariantStmt->bind_param(
                        "iiisddii",
                        $id,
                        $variant['color_id'],
                        $variant['size_id'],
                        $variant['sku'],
                        $variant['price'],
                        $variant['sale_price'],
                        $variant['stock'],
                        $variant['status']
                    );
                    $insertVariantStmt->execute();

                    // Sửa lỗi: biến thể mới vừa thêm cũng phải được giữ lại
                    $newVariantId = (int)$conn->insert_id;
                    $submittedExistingVariantIds[] = $newVariantId;
                }
            }

            $existingIdsInDb = [];
            $checkVariantsSql = "SELECT id FROM product_variants WHERE product_id = ?";
            $checkVariantsStmt = $conn->prepare($checkVariantsSql);
            $checkVariantsStmt->bind_param("i", $id);
            $checkVariantsStmt->execute();
            $checkVariantsResult = $checkVariantsStmt->get_result();

            while ($row = $checkVariantsResult->fetch_assoc()) {
                $existingIdsInDb[] = (int)$row['id'];
            }

            foreach ($existingIdsInDb as $existingVariantId) {
                if (!in_array($existingVariantId, $submittedExistingVariantIds, true)) {
                    $disableSql = "UPDATE product_variants SET status = 0 WHERE id = ? AND product_id = ?";
                    $disableStmt = $conn->prepare($disableSql);
                    $disableStmt->bind_param("ii", $existingVariantId, $id);
                    $disableStmt->execute();
                }
            }

            if (!empty($deleteImageIds)) {
                foreach ($deleteImageIds as $deleteImageId) {
                    $deleteImageId = (int)$deleteImageId;

                    $getImgSql = "SELECT image_path FROM product_images WHERE id = ? AND product_id = ? LIMIT 1";
                    $getImgStmt = $conn->prepare($getImgSql);
                    $getImgStmt->bind_param("ii", $deleteImageId, $id);
                    $getImgStmt->execute();
                    $getImgResult = $getImgStmt->get_result();

                    if ($getImgResult && $getImgResult->num_rows > 0) {
                        $imgRow = $getImgResult->fetch_assoc();
                        tryDeleteUploadedFile($imgRow['image_path']);

                        $deleteImgSql = "DELETE FROM product_images WHERE id = ? AND product_id = ?";
                        $deleteImgStmt = $conn->prepare($deleteImgSql);
                        $deleteImgStmt->bind_param("ii", $deleteImageId, $id);
                        $deleteImgStmt->execute();
                    }
                }
            }

            // Cập nhật màu cho ảnh hiện có (trừ những ảnh bị xóa)
            if (!empty($existingImageColorIds)) {
                foreach ($existingImageColorIds as $imageId => $colorIdRaw) {
                    $imageId = (int)$imageId;

                    if (in_array($imageId, array_map('intval', $deleteImageIds), true)) {
                        continue;
                    }

                    $colorIdRaw = trim((string)$colorIdRaw);

                    if ($colorIdRaw === '') {
                        $updateImageColorSql = "
                            UPDATE product_images
                            SET color_id = NULL
                            WHERE id = ? AND product_id = ?
                        ";
                        $updateImageColorStmt = $conn->prepare($updateImageColorSql);
                        $updateImageColorStmt->bind_param("ii", $imageId, $id);
                    } else {
                        $colorId = (int)$colorIdRaw;
                        $updateImageColorSql = "
                            UPDATE product_images
                            SET color_id = ?
                            WHERE id = ? AND product_id = ?
                        ";
                        $updateImageColorStmt = $conn->prepare($updateImageColorSql);
                        $updateImageColorStmt->bind_param("iii", $colorId, $imageId, $id);
                    }

                    $updateImageColorStmt->execute();
                }
            }

            $uploadedImages = uploadMultipleProductImages($_FILES['images'] ?? []);
            if (!empty($uploadedImages)) {
                foreach ($uploadedImages as $index => $imagePath) {
                    $sortOrder = 100 + $index;

                    if ($newImageColorId === null) {
                        $insertImageSql = "
                            INSERT INTO product_images (product_id, color_id, image_path, is_primary, sort_order)
                            VALUES (?, NULL, ?, 0, ?)
                        ";
                        $insertImageStmt = $conn->prepare($insertImageSql);
                        $insertImageStmt->bind_param(
                            "isi",
                            $id,
                            $imagePath,
                            $sortOrder
                        );
                    } else {
                        $insertImageSql = "
                            INSERT INTO product_images (product_id, color_id, image_path, is_primary, sort_order)
                            VALUES (?, ?, ?, 0, ?)
                        ";
                        $insertImageStmt = $conn->prepare($insertImageSql);
                        $insertImageStmt->bind_param(
                            "iisi",
                            $id,
                            $newImageColorId,
                            $imagePath,
                            $sortOrder
                        );
                    }

                    $insertImageStmt->execute();
                }
            }

            $resetPrimarySql = "UPDATE product_images SET is_primary = 0 WHERE product_id = ?";
            $resetPrimaryStmt = $conn->prepare($resetPrimarySql);
            $resetPrimaryStmt->bind_param("i", $id);
            $resetPrimaryStmt->execute();

            $setPrimaryDone = false;
            if ($primaryImageId > 0) {
                $setPrimarySql = "
                    UPDATE product_images
                    SET is_primary = 1
                    WHERE id = ? AND product_id = ?
                ";
                $setPrimaryStmt = $conn->prepare($setPrimarySql);
                $setPrimaryStmt->bind_param("ii", $primaryImageId, $id);
                $setPrimaryStmt->execute();

                if ($setPrimaryStmt->affected_rows > 0) {
                    $setPrimaryDone = true;
                }
            }

            if (!$setPrimaryDone) {
                $fallbackSql = "
                    SELECT id
                    FROM product_images
                    WHERE product_id = ?
                    ORDER BY sort_order ASC, id ASC
                    LIMIT 1
                ";
                $fallbackStmt = $conn->prepare($fallbackSql);
                $fallbackStmt->bind_param("i", $id);
                $fallbackStmt->execute();
                $fallbackResult = $fallbackStmt->get_result();

                if ($fallbackResult && $fallbackResult->num_rows > 0) {
                    $fallbackRow = $fallbackResult->fetch_assoc();
                    $firstImageId = (int)$fallbackRow['id'];

                    $setFirstPrimarySql = "
                        UPDATE product_images
                        SET is_primary = 1
                        WHERE id = ? AND product_id = ?
                    ";
                    $setFirstPrimaryStmt = $conn->prepare($setFirstPrimarySql);
                    $setFirstPrimaryStmt->bind_param("ii", $firstImageId, $id);
                    $setFirstPrimaryStmt->execute();
                }
            }

            $conn->commit();
            $_SESSION['flash_success'] = 'Cập nhật sản phẩm thành công.';
            header("Location: /BT3/admin/products/index.php");
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $errors[] = 'Không thể cập nhật sản phẩm: ' . $e->getMessage();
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

$variantSqlReload = "
    SELECT *
    FROM product_variants
    WHERE product_id = ?
    ORDER BY id ASC
";
$variantStmtReload = $conn->prepare($variantSqlReload);
$variantStmtReload->bind_param("i", $id);
$variantStmtReload->execute();
$variantResultReload = $variantStmtReload->get_result();

$existingVariants = [];
while ($row = $variantResultReload->fetch_assoc()) {
    $existingVariants[] = $row;
}

$imageSqlReload = "
    SELECT *
    FROM product_images
    WHERE product_id = ?
    ORDER BY is_primary DESC, sort_order ASC, id ASC
";
$imageStmtReload = $conn->prepare($imageSqlReload);
$imageStmtReload->bind_param("i", $id);
$imageStmtReload->execute();
$imageResultReload = $imageStmtReload->get_result();

$existingImages = [];
while ($row = $imageResultReload->fetch_assoc()) {
    $existingImages[] = $row;
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<h1 class="section-title text-start mb-4">SỬA SẢN PHẨM</h1>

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

                <div id="variantRows">
                    <?php foreach ($existingVariants as $variant): ?>
                        <div class="variant-row border p-3 mb-3 bg-white">
                            <input type="hidden" name="variant_id[]" value="<?= (int)$variant['id']; ?>">

                            <div class="row g-3">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Màu</label>
                                    <select name="variant_color_id[]" class="form-select" required>
                                        <option value="">-- Màu --</option>
                                        <?php foreach ($colorOptions as $color): ?>
                                            <option value="<?= (int)$color['id']; ?>" <?= (int)$variant['color_id'] === (int)$color['id'] ? 'selected' : ''; ?>>
                                                <?= e($color['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Size</label>
                                    <select name="variant_size_id[]" class="form-select" required>
                                        <option value="">-- Size --</option>
                                        <?php foreach ($sizeOptions as $size): ?>
                                            <option value="<?= (int)$size['id']; ?>" <?= (int)$variant['size_id'] === (int)$size['id'] ? 'selected' : ''; ?>>
                                                <?= e($size['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">SKU</label>
                                    <input type="text" name="variant_sku[]" class="form-control" value="<?= e($variant['sku']); ?>" required>
                                </div>

                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Giá</label>
                                    <input type="number" step="0.01" min="0" name="variant_price[]" class="form-control" value="<?= e($variant['price']); ?>" required>
                                </div>

                                <div class="col-lg-4 col-md-6">
                                    <label class="form-label">Giá sale</label>
                                    <input type="number" step="0.01" min="0" name="variant_sale_price[]" class="form-control" value="<?= e($variant['sale_price']); ?>">
                                </div>

                                <div class="col-lg-4 col-md-3">
                                    <label class="form-label">Kho</label>
                                    <input type="number" min="0" name="variant_stock[]" class="form-control" value="<?= (int)$variant['stock']; ?>">
                                </div>

                                <div class="col-lg-4 col-md-3">
                                    <label class="form-label">Trạng thái</label>
                                    <select name="variant_status[]" class="form-select">
                                        <option value="1" <?= (int)$variant['status'] === 1 ? 'selected' : ''; ?>>Hiển thị</option>
                                        <option value="0" <?= (int)$variant['status'] === 0 ? 'selected' : ''; ?>>Ẩn</option>
                                    </select>
                                </div>

                                <div class="col-12 text-end">
                                    <button type="button" class="btn btn-danger btn-sm rounded-0 remove-variant-btn">Xóa biến thể</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" id="addVariantBtn" class="btn btn-outline-dark rounded-0 mb-4">
                    + Thêm biến thể
                </button>

                <h4 class="mb-3">Ảnh hiện có</h4>
                <div class="row g-3 mb-4">
                    <?php if (!empty($existingImages)): ?>
                        <?php foreach ($existingImages as $image): ?>
                            <div class="col-md-3">
                                <div class="border p-2 bg-white">
                                    <img src="<?= e($image['image_path']); ?>" class="img-fluid mb-2" alt="image">

                                    <div class="mb-2">
                                        <label class="form-label small">Gắn màu</label>
                                        <select name="existing_image_color_id[<?= (int)$image['id']; ?>]" class="form-select form-select-sm">
                                            <option value="" <?= $image['color_id'] === null ? 'selected' : ''; ?>>Ảnh chung</option>
                                            <?php foreach ($colorOptions as $color): ?>
                                                <option value="<?= (int)$color['id']; ?>" <?= (int)$image['color_id'] === (int)$color['id'] ? 'selected' : ''; ?>>
                                                    <?= e($color['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="primary_image_id" value="<?= (int)$image['id']; ?>" <?= (int)$image['is_primary'] === 1 ? 'checked' : ''; ?>>
                                        <label class="form-check-label">Ảnh chính</label>
                                    </div>

                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="delete_image_ids[]" value="<?= (int)$image['id']; ?>">
                                        <label class="form-check-label">Xóa ảnh</label>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <p class="text-muted mb-0">Chưa có ảnh nào.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <h4 class="mb-3">Upload thêm ảnh</h4>
                <div class="mb-3">
                    <input type="file" name="images[]" class="form-control" multiple accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="mb-4">
                    <label class="form-label">Gắn màu cho lô ảnh upload mới</label>
                    <select name="new_image_color_id" class="form-select">
                        <option value="">Ảnh chung (không gắn màu)</option>
                        <?php foreach ($colorOptions as $color): ?>
                            <option value="<?= (int)$color['id']; ?>">
                                <?= e($color['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">
                        Các ảnh upload trong lần này sẽ cùng gắn vào màu đã chọn. Nếu không chọn thì là ảnh chung.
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

                <button type="submit" class="btn btn-dark rounded-0 w-100 mb-2">Cập nhật sản phẩm</button>
                <a href="/BT3/admin/products/index.php" class="btn btn-outline-secondary rounded-0 w-100">Quay lại</a>
            </div>
        </div>
    </form>
</div>

<template id="variantTemplate">
    <div class="variant-row border p-3 mb-3 bg-white">
        <input type="hidden" name="variant_id[]" value="0">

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
                <button type="button" class="btn btn-danger btn-sm rounded-0 remove-variant-btn">Xóa biến thể</button>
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
</script>

<?php require_once "../includes/footer.php"; ?>