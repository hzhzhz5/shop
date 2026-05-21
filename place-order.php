<?php
require_once "includes/auth-user.php";
require_once "config/database.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /BT3/checkout.php");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header("Location: /BT3/cart.php");
    exit;
}

$userId = (int)$_SESSION['user']['id'];

$receiverName = trim($_POST['receiver_name'] ?? '');
$receiverPhone = trim($_POST['receiver_phone'] ?? '');
$receiverAddress = trim($_POST['receiver_address'] ?? '');
$note = trim($_POST['note'] ?? '');
$paymentMethod = trim($_POST['payment_method'] ?? 'cod');

if ($receiverName === '' || $receiverPhone === '' || $receiverAddress === '') {
    die("Thiếu thông tin nhận hàng.");
}

if (!in_array($paymentMethod, ['cod', 'bank_transfer'], true)) {
    $paymentMethod = 'cod';
}

try {
    $conn->begin_transaction();

    // Kiểm tra lại tồn kho thật ở DB trước khi tạo đơn
    foreach ($cart as $variantId => $item) {
        $variantId = (int)$variantId;
        $qty = (int)$item['qty'];

        $checkSql = "
            SELECT pv.id, pv.stock
            FROM product_variants pv
            INNER JOIN products p ON p.id = pv.product_id
            WHERE pv.id = ?
              AND pv.status = 1
              AND p.status = 1
            LIMIT 1
        ";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $variantId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if (!$checkResult || $checkResult->num_rows === 0) {
            throw new Exception("Biến thể sản phẩm không tồn tại.");
        }

        $variantRow = $checkResult->fetch_assoc();
        if ((int)$variantRow['stock'] < $qty) {
            throw new Exception("Sản phẩm trong giỏ hàng không đủ tồn kho.");
        }
    }

    // Tính tiền
    $subtotal = 0;
    foreach ($cart as $item) {
        $subtotal += ((float)$item['price'] * (int)$item['qty']);
    }

    $shippingFee = 0;
    if ($subtotal < 900000) {
        $rawFee = filter_input(INPUT_POST, 'shipping_fee', FILTER_VALIDATE_INT);
        if ($rawFee !== false && $rawFee !== null && $rawFee >= 0) {
            $allowedFees = [0, 15000, 25000, 35000, 50000, 80000];
            $shippingFee = in_array($rawFee, $allowedFees, true) ? $rawFee : 0;
        }
    }
    // subtotal >= 900.000đ → free ship, bỏ qua giá trị client gửi lên
    $discountAmount = 0;
    $totalAmount = $subtotal + $shippingFee - $discountAmount;

    // Tạo mã đơn
    $orderCode = 'ORD' . date('YmdHis') . rand(100, 999);

    // Insert order
    $orderSql = "
        INSERT INTO orders (
            user_id,
            order_code,
            receiver_name,
            receiver_phone,
            receiver_address,
            note,
            payment_method,
            payment_status,
            order_status,
            subtotal,
            shipping_fee,
            discount_amount,
            total_amount
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'unpaid', 'pending', ?, ?, ?, ?)
    ";

    $orderStmt = $conn->prepare($orderSql);
    $orderStmt->bind_param(
        "issssssdddd",
        $userId,
        $orderCode,
        $receiverName,
        $receiverPhone,
        $receiverAddress,
        $note,
        $paymentMethod,
        $subtotal,
        $shippingFee,
        $discountAmount,
        $totalAmount
    );
    $orderStmt->execute();

    $orderId = $conn->insert_id;

    // Insert order_items + trừ stock
    foreach ($cart as $variantId => $item) {
        $variantId = (int)$variantId;
        $productId = (int)$item['product_id'];
        $unitPrice = (float)$item['price'];
        $qty = (int)$item['qty'];
        $lineTotal = $unitPrice * $qty;

        $itemSql = "
            INSERT INTO order_items (
                order_id,
                product_id,
                variant_id,
                product_name,
                color_name,
                size_name,
                sku,
                image,
                unit_price,
                quantity,
                line_total
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $itemStmt = $conn->prepare($itemSql);
        $itemStmt->bind_param(
            "iiisssssddi",
            $orderId,
            $productId,
            $variantId,
            $item['product_name'],
            $item['color_name'],
            $item['size_name'],
            $item['sku'],
            $item['image'],
            $unitPrice,
            $qty,
            $lineTotal
        );
        $itemStmt->execute();

        $updateStockSql = "
            UPDATE product_variants
            SET stock = stock - ?
            WHERE id = ?
              AND stock >= ?
        ";
        $updateStockStmt = $conn->prepare($updateStockSql);
        $updateStockStmt->bind_param("iii", $qty, $variantId, $qty);
        $updateStockStmt->execute();

        if ($updateStockStmt->affected_rows === 0) {
            throw new Exception("Không thể cập nhật tồn kho.");
        }
    }

    $conn->commit();

    unset($_SESSION['cart']);
    $_SESSION['order_success'] = [
        'order_code'     => $orderCode,
        'total_amount'   => $totalAmount,
        'payment_method' => $paymentMethod,
    ];

    if ($paymentMethod === 'bank_transfer') {
        header("Location: /BT3/payment.php");
    } else {
        header("Location: /BT3/order-success.php");
    }
    exit;

} catch (Exception $e) {
    $conn->rollback();
    die("Đặt hàng thất bại: " . $e->getMessage());
}