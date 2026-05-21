<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: /BT3/admin/products/index.php");
    exit;
}

try {
    $conn->begin_transaction();

    $hideProductSql = "UPDATE products SET status = 0 WHERE id = ?";
    $hideProductStmt = $conn->prepare($hideProductSql);
    $hideProductStmt->bind_param("i", $id);
    $hideProductStmt->execute();

    $hideVariantsSql = "UPDATE product_variants SET status = 0 WHERE product_id = ?";
    $hideVariantsStmt = $conn->prepare($hideVariantsSql);
    $hideVariantsStmt->bind_param("i", $id);
    $hideVariantsStmt->execute();

    $conn->commit();
    $_SESSION['flash_success'] = 'Đã ẩn sản phẩm.';
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = 'Không thể ẩn sản phẩm.';
}

header("Location: /BT3/admin/products/index.php");
exit;