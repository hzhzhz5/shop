<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";
require_once "../../includes/functions.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: /BT3/admin/categories/index.php");
    exit;
}

$sql = "SELECT * FROM categories WHERE id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $_SESSION['flash_error'] = 'Danh mục không tồn tại.';
    header("Location: /BT3/admin/categories/index.php");
    exit;
}

$category = $result->fetch_assoc();

$errors = [];
$name = $category['name'];
$slug = $category['slug'];
$description = $category['description'];
$status = (int)$category['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;

    if ($name === '') {
        $errors[] = 'Vui lòng nhập tên danh mục.';
    }

    if ($slug === '') {
        $errors[] = 'Vui lòng nhập slug.';
    }

    if (empty($errors)) {
        $checkSql = "SELECT id FROM categories WHERE slug = ? AND id <> ? LIMIT 1";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("si", $slug, $id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult && $checkResult->num_rows > 0) {
            $errors[] = 'Slug đã tồn tại.';
        } else {
            $updateSql = "
                UPDATE categories
                SET name = ?, slug = ?, description = ?, status = ?
                WHERE id = ?
            ";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("sssii", $name, $slug, $description, $status, $id);

            if ($updateStmt->execute()) {
                $_SESSION['flash_success'] = 'Cập nhật danh mục thành công.';
                header("Location: /BT3/admin/categories/index.php");
                exit;
            } else {
                $errors[] = 'Không thể cập nhật danh mục.';
            }
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<h1 class="section-title text-start mb-4">SỬA DANH MỤC</h1>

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

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Tên danh mục</label>
            <input type="text" name="name" class="form-control" value="<?= e($name); ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Slug</label>
            <input type="text" name="slug" class="form-control" value="<?= e($slug); ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Mô tả</label>
            <textarea name="description" class="form-control" rows="3"><?= e($description); ?></textarea>
        </div>

        <div class="mb-4">
            <label class="form-label">Trạng thái</label>
            <select name="status" class="form-select">
                <option value="1" <?= $status === 1 ? 'selected' : ''; ?>>Hiển thị</option>
                <option value="0" <?= $status === 0 ? 'selected' : ''; ?>>Ẩn</option>
            </select>
        </div>

        <button type="submit" class="btn btn-dark rounded-0">Cập nhật</button>
        <a href="/BT3/admin/categories/index.php" class="btn btn-outline-secondary rounded-0">Quay lại</a>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>