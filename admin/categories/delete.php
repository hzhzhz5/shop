<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: /BT3/admin/categories/index.php");
    exit;
}

// kiểm tra còn sản phẩm không
$checkSql = "SELECT COUNT(*) AS total FROM products WHERE category_id = ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("i", $id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();
$row = $checkResult->fetch_assoc();

if ((int)$row['total'] > 0) {
    $_SESSION['flash_error'] = 'Không thể xóa danh mục vì vẫn còn sản phẩm thuộc danh mục này.';
    header("Location: /BT3/admin/categories/index.php");
    exit;
}

$deleteSql = "DELETE FROM categories WHERE id = ?";
$deleteStmt = $conn->prepare($deleteSql);
$deleteStmt->bind_param("i", $id);

if ($deleteStmt->execute()) {
    $_SESSION['flash_success'] = 'Đã xóa danh mục.';
} else {
    $_SESSION['flash_error'] = 'Xóa danh mục thất bại.';
}

header("Location: /BT3/admin/categories/index.php");
exit;