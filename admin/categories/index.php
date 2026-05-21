<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";
require_once "../../includes/functions.php";

$sql = "
    SELECT 
        c.*,
        COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.id DESC
";
$result = $conn->query($sql);

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="section-title text-start mb-0">QUẢN LÝ DANH MỤC</h1>
    <a href="/BT3/admin/categories/create.php" class="btn btn-dark rounded-0">Thêm danh mục</a>
</div>

<div class="admin-table-wrapper">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>Slug</th>
                    <th>Mô tả</th>
                    <th>Trạng thái</th>
                    <th>Sản phẩm</th>
                    <th width="180">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$row['id']; ?></td>
                            <td><strong><?= e($row['name']); ?></strong></td>
                            <td><?= e($row['slug']); ?></td>
                            <td><?= e($row['description']); ?></td>
                            <td><?= (int)$row['status'] === 1 ? 'Hiển thị' : 'Ẩn'; ?></td>
                            <td><?= (int)$row['product_count']; ?></td>
                            <td>
                                <a href="/BT3/admin/categories/edit.php?id=<?= (int)$row['id']; ?>" class="btn btn-warning btn-sm rounded-0">Sửa</a>
                                <a href="/BT3/admin/categories/delete.php?id=<?= (int)$row['id']; ?>"
                                    class="btn btn-danger btn-sm rounded-0 btn-confirm-link"
                                    data-message="Bạn có chắc muốn xóa danh mục này?"
                                    data-confirm-text="Xóa">
                                    Xóa
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">Chưa có danh mục nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>