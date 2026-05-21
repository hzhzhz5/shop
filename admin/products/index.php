<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";
require_once "../../includes/functions.php";

$sql = "
    SELECT 
        p.id,
        p.name,
        p.slug,
        p.gender,
        p.status,
        p.is_featured,
        c.name AS category_name,
        (
            SELECT COUNT(*) 
            FROM product_variants pv 
            WHERE pv.product_id = p.id
        ) AS variant_count,
        (
            SELECT COUNT(*) 
            FROM product_images pi 
            WHERE pi.product_id = p.id
        ) AS image_count
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    ORDER BY p.id DESC
";
$result = $conn->query($sql);

$genderMap = [
    'male' => 'Nam',
    'female' => 'Nữ',
    'unisex' => 'Unisex'
];

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="section-title text-start mb-0">QUẢN LÝ SẢN PHẨM</h1>
    <a href="/BT3/admin/products/create.php" class="btn btn-dark rounded-0">Thêm sản phẩm</a>
</div>

<div class="admin-table-wrapper">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Giới tính</th>
                    <th>Biến thể</th>
                    <th>Ảnh</th>
                    <th>Nổi bật</th>
                    <th>Trạng thái</th>
                    <th width="190">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$row['id']; ?></td>
                            <td>
                                <strong><?= e($row['name']); ?></strong><br>
                                <small class="text-muted"><?= e($row['slug']); ?></small>
                            </td>
                            <td><?= e($row['category_name']); ?></td>
                            <td><?= e($genderMap[$row['gender']] ?? $row['gender']); ?></td>
                            <td><?= (int)$row['variant_count']; ?></td>
                            <td><?= (int)$row['image_count']; ?></td>
                            <td><?= (int)$row['is_featured'] === 1 ? 'Có' : 'Không'; ?></td>
                            <td><?= (int)$row['status'] === 1 ? 'Hiển thị' : 'Ẩn'; ?></td>
                            <td>
                                <a href="/BT3/admin/products/edit.php?id=<?= (int)$row['id']; ?>" class="btn btn-warning btn-sm rounded-0">Sửa</a>
                                <a href="/BT3/admin/products/delete.php?id=<?= (int)$row['id']; ?>"
                                    class="btn btn-danger btn-sm rounded-0 btn-confirm-link"
                                    data-message="Bạn có chắc muốn ẩn sản phẩm này?"
                                    data-confirm-text="Ẩn">
                                    Ẩn
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9">Chưa có sản phẩm nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>