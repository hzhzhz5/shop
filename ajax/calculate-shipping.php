<?php
header('Content-Type: application/json');

// Tọa độ cố định của cửa hàng
define('SHOP_LAT', 20.981123252301412);
define('SHOP_LNG', 105.78744774026579);

// Bảng giá ship (km => fee VND)
$shippingRates = [
    3  => 15000,
    7  => 25000,
    15 => 35000,
    30 => 50000,
    PHP_INT_MAX => 80000,
];

function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadius = 6371; // km
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);

    $a = sin($dLat / 2) * sin($dLat / 2)
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
       * sin($dLng / 2) * sin($dLng / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distanceBird = $earthRadius * $c;

    // Nhân hệ số 1.35 để ước lượng đường đi thực tế
    return $distanceBird * 1.35;
}

function calcShippingFee(float $distanceKm, array $rates): int
{
    foreach ($rates as $maxKm => $fee) {
        if ($distanceKm <= $maxKm) {
            return $fee;
        }
    }
    return 80000;
}

// Validate input
$lat = filter_input(INPUT_POST, 'lat', FILTER_VALIDATE_FLOAT);
$lng = filter_input(INPUT_POST, 'lng', FILTER_VALIDATE_FLOAT);

if ($lat === false || $lng === false || $lat === null || $lng === null) {
    echo json_encode(['success' => false, 'message' => 'Tọa độ không hợp lệ.']);
    exit;
}

if ($lat < 8.0 || $lat > 24.0 || $lng < 102.0 || $lng > 110.0) {
    echo json_encode(['success' => false, 'message' => 'Vị trí nằm ngoài lãnh thổ Việt Nam.']);
    exit;
}

define('FREE_SHIP_THRESHOLD', 900000);

$subtotalRaw = filter_input(INPUT_POST, 'subtotal', FILTER_VALIDATE_FLOAT);
$subtotal    = ($subtotalRaw !== false && $subtotalRaw !== null && $subtotalRaw > 0) ? $subtotalRaw : 0;

$distance = haversineDistance(SHOP_LAT, SHOP_LNG, $lat, $lng);
$fee      = calcShippingFee($distance, $shippingRates);

// Miễn phí ship nếu subtotal >= 900.000đ
$freeShip = $subtotal >= FREE_SHIP_THRESHOLD;
if ($freeShip) {
    $fee = 0;
}

echo json_encode([
    'success'      => true,
    'distance_km'  => round($distance, 1),
    'shipping_fee' => $fee,
    'fee_display'  => $freeShip ? 'Miễn phí' : number_format($fee, 0, ',', '.') . 'đ',
    'free_ship'    => $freeShip,
]);