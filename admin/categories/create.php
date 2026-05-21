<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";
require_once "../../includes/functions.php";

$errors = [];
$name = '';
$slug = '';
$description = '';
$status = 1;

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
        $checkSql = "SELECT id FROM categories WHERE slug = ? LIMIT 1";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("s", $slug);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult && $checkResult->num_rows > 0) {
            $errors[] = 'Slug đã tồn tại.';
        } else {
            $insertSql = "
                INSERT INTO categories (name, slug, description, status)
                VALUES (?, ?, ?, ?)
            ";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param("sssi", $name, $slug, $description, $status);

            if ($insertStmt->execute()) {
                $_SESSION['flash_success'] = 'Thêm danh mục thành công.';
                header("Location: /BT3/admin/categories/index.php");
                exit;
            } else {
                $errors[] = 'Không thể thêm danh mục.';
            }
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<h1 class="section-title text-start mb-4">THÊM DANH MỤC</h1>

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

        <button type="submit" class="btn btn-dark rounded-0">Lưu danh mục</button>
        <a href="/BT3/admin/categories/index.php" class="btn btn-outline-secondary rounded-0">Quay lại</a>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>