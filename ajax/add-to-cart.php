<?php
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Phương thức không hợp lệ.'
    ]);
    exit;
}

$variantId = isset($_POST['variant_id']) ? (int)$_POST['variant_id'] : 0;
$qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 0;

if ($variantId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Thiếu biến thể sản phẩm.'
    ]);
    exit;
}

if ($qty <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Số lượng không hợp lệ.'
    ]);
    exit;
}

$sql = "
    SELECT 
        pv.id AS variant_id,
        pv.product_id,
        pv.sku,
        pv.price,
        pv.sale_price,
        pv.stock,
        p.name AS product_name,
        p.slug,
        c.name AS color_name,
        s.name AS size_name,
        (
            SELECT pi.image_path
            FROM product_images pi
            WHERE pi.product_id = p.id
              AND (pi.color_id = c.id OR pi.color_id IS NULL)
            ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
            LIMIT 1
        ) AS image_path
    FROM product_variants pv
    INNER JOIN products p ON p.id = pv.product_id
    INNER JOIN colors c ON c.id = pv.color_id
    INNER JOIN sizes s ON s.id = pv.size_id
    WHERE pv.id = ?
      AND pv.status = 1
      AND p.status = 1
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $variantId);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Biến thể sản phẩm không tồn tại.'
    ]);
    exit;
}

$variant = $result->fetch_assoc();

$stock = (int)$variant['stock'];
if ($stock <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Sản phẩm đã hết hàng.'
    ]);
    exit;
}

$unitPrice = (
    $variant['sale_price'] !== null &&
    (float)$variant['sale_price'] < (float)$variant['price']
)
    ? (float)$variant['sale_price']
    : (float)$variant['price'];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$currentQty = isset($_SESSION['cart'][$variantId])
    ? (int)$_SESSION['cart'][$variantId]['qty']
    : 0;

$newQty = $currentQty + $qty;

if ($newQty > $stock) {
    echo json_encode([
        'success' => false,
        'message' => 'Số lượng vượt quá tồn kho. Tồn kho hiện tại: ' . $stock
    ]);
    exit;
}

$_SESSION['cart'][$variantId] = [
    'variant_id'   => (int)$variant['variant_id'],
    'product_id'   => (int)$variant['product_id'],
    'product_name' => $variant['product_name'],
    'slug'         => $variant['slug'],
    'sku'          => $variant['sku'],
    'color_name'   => $variant['color_name'],
    'size_name'    => $variant['size_name'],
    'image'        => $variant['image_path'] ?: 'https://via.placeholder.com/300x300?text=No+Image',
    'price'        => $unitPrice,
    'stock'        => $stock,
    'qty'          => $newQty
];

$cartCount = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartCount += (int)$item['qty'];
}

echo json_encode([
    'success' => true,
    'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
    'cart_count' => $cartCount
]);
exit;