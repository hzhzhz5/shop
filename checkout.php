<?php
require_once "includes/auth-user.php";
require_once "includes/functions.php";

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    header("Location: /BT3/cart.php");
    exit;
}

$totalAmount = 0;
foreach ($cart as $item) {
    $totalAmount += ((float)$item['price'] * (int)$item['qty']);
}
$subtotal = $totalAmount;

require_once "includes/header.php";
require_once "includes/navbar.php";
?>

<section class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/BT3/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="/BT3/cart.php">Giỏ hàng</a></li>
                <li class="breadcrumb-item active" aria-current="page">Thanh toán</li>
            </ol>
        </nav>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h1 class="section-title text-start mb-1">THANH TOÁN</h1>
                <p class="text-muted mb-0">Nhập thông tin người nhận và xác nhận đơn hàng</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="checkout-box">
                    <form action="/BT3/place-order.php" method="POST" id="checkoutForm">
                        <input type="hidden" name="shipping_fee" id="shippingFeeInput" value="0">
                        <div class="mb-3">
                            <label class="form-label">Họ và tên người nhận</label>
                            <input type="text" name="receiver_name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Số điện thoại</label>
                            <input type="tel" pattern="0[0-9]{9}" name="receiver_phone" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Địa chỉ nhận hàng</label>
                            <textarea name="receiver_address" id="receiverAddress" class="form-control" rows="3" required></textarea>
                        </div>

                        <!-- MAP PICKER -->
                        <div class="mb-4">
                            <label class="form-label d-flex align-items-center gap-2">
                                Chọn vị trí giao hàng trên bản đồ
                                <span class="badge bg-secondary fw-normal" style="font-size:11px;">để tính phí ship</span>
                            </label>

                            <div class="d-flex gap-2 mb-2">
                                <input type="text" id="addressSearch"
                                    class="form-control form-control-sm"
                                    placeholder="Nhập địa chỉ để tìm kiếm... (VD: 123 Lê Lợi, Hải Phòng)"
                                    autocomplete="off">
                                <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" id="btnSearch">
                                    <i class="bi bi-search me-1"></i> Tìm
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm text-nowrap" id="btnGps" title="Vị trí hiện tại">
                                    <i class="bi bi-crosshair"></i>
                                </button>
                            </div>
                            <div id="searchResults" class="list-group mb-2" style="display:none; max-height:180px; overflow-y:auto; font-size:13px;"></div>

                            <div id="deliveryMap" style="height:320px; border:1px solid #dee2e6; border-radius:6px;"></div>
                            <p class="text-muted mt-1" style="font-size:13px;">
                                <i class="bi bi-info-circle me-1"></i>
                                Tìm địa chỉ, kéo ghim <span style="color:#e63946;">●</span> hoặc click vào map. Ghim <span style="color:#2196F3;">●</span> là cửa hàng.
                            </p>

                            <div id="shippingInfo" class="alert alert-info py-2 px-3 mt-2 d-none" style="font-size:14px;">
                                Khoảng cách: <strong id="distanceDisplay">--</strong> km &nbsp;|&nbsp;
                                Phí ship dự kiến: <strong id="feeDisplay">--</strong>
                            </div>
                            <div id="shippingError" class="alert alert-warning py-2 px-3 mt-2 d-none" style="font-size:14px;"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Ghi chú</label>
                            <textarea name="note" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label d-block">Phương thức thanh toán</label>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" id="paymentCod" value="cod" checked>
                                <label class="form-check-label" for="paymentCod">
                                    Thanh toán khi nhận hàng (COD)
                                </label>
                            </div>

                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="paymentBank" value="bank_transfer">
                                <label class="form-check-label" for="paymentBank">
                                    Chuyển khoản
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-dark rounded-0 px-4 py-3">
                            XÁC NHẬN ĐẶT HÀNG
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="checkout-summary-box">
                    <h4 class="mb-4">Đơn hàng của bạn</h4>

                    <?php foreach ($cart as $item): ?>
                        <?php $lineTotal = (float)$item['price'] * (int)$item['qty']; ?>
                        <div class="checkout-item d-flex gap-3 mb-3">
                            <div class="checkout-item-image">
                                <img src="<?= e($item['image']); ?>" alt="<?= e($item['product_name']); ?>">
                            </div>
                            <div class="checkout-item-info flex-grow-1">
                                <h6 class="mb-1"><?= e($item['product_name']); ?></h6>
                                <p class="mb-1 text-muted">Màu: <?= e($item['color_name']); ?> | Size: <?= e($item['size_name']); ?></p>
                                <p class="mb-1 text-muted">SL: <?= (int)$item['qty']; ?></p>
                                <strong><?= format_price($lineTotal); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <hr>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Tạm tính</span>
                        <strong><?= format_price($subtotal); ?></strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Phí vận chuyển</span>
                        <strong id="summaryShippingFee">Chưa chọn vị trí</strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between">
                        <span class="fw-bold">Tổng cộng</span>
                        <strong id="summaryTotal"><?= format_price($subtotal); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once "includes/footer.php"; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

<script>
const SHOP_LAT  = 20.981123252301412;
const SHOP_LNG  = 105.78744774026579;
const SUBTOTAL  = <?= (int)$subtotal ?>;

// Khởi tạo map
const map = L.map('deliveryMap').setView([SHOP_LAT, SHOP_LNG], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

// Pin cửa hàng (cố định, màu xanh)
const shopIcon = L.divIcon({
    html: '<div style="background:#2196F3;width:16px;height:16px;border-radius:50%;border:3px solid #fff;box-shadow:0 0 4px rgba(0,0,0,.4)"></div>',
    iconSize: [16, 16], iconAnchor: [8, 8], className: ''
});
L.marker([SHOP_LAT, SHOP_LNG], { icon: shopIcon, title: 'Cửa hàng' })
    .addTo(map)
    .bindPopup('<b>Cửa hàng</b>');

// Pin giao hàng (kéo được, màu đỏ)
const deliveryIcon = L.divIcon({
    html: '<div style="background:#e63946;width:20px;height:20px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);border:3px solid #fff;box-shadow:0 0 4px rgba(0,0,0,.4)"></div>',
    iconSize: [20, 20], iconAnchor: [10, 20], className: ''
});
const deliveryMarker = L.marker([SHOP_LAT + 0.01, SHOP_LNG + 0.01], {
    draggable: true,
    icon: deliveryIcon,
    title: 'Địa chỉ nhận hàng'
}).addTo(map).bindPopup('Kéo ghim đến địa chỉ nhận hàng').openPopup();

// Gọi API tính phí ship
function calcShipping(lat, lng) {
    const infoEl  = document.getElementById('shippingInfo');
    const errorEl = document.getElementById('shippingError');
    infoEl.classList.add('d-none');
    errorEl.classList.add('d-none');

    const fd = new FormData();
    fd.append('lat', lat);
    fd.append('lng', lng);
    fd.append('subtotal', SUBTOTAL);

    fetch('/BT3/ajax/calculate-shipping.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                errorEl.textContent = data.message;
                errorEl.classList.remove('d-none');
                return;
            }

            // Cập nhật UI map
            document.getElementById('distanceDisplay').textContent = data.distance_km;
            document.getElementById('feeDisplay').innerHTML = data.free_ship
                ? '<span class="badge bg-success">Miễn phí ship</span>'
                : data.fee_display;
            infoEl.classList.remove('d-none');

            // Cập nhật order summary
            const fee   = data.shipping_fee;
            const total = SUBTOTAL + fee;
            document.getElementById('summaryShippingFee').innerHTML = data.free_ship
                ? '<span class="text-success fw-bold">Miễn phí </span>'
                : data.fee_display;
            document.getElementById('summaryTotal').textContent = formatVND(total);

            // Lưu vào hidden input để submit
            document.getElementById('shippingFeeInput').value = fee;
        })
        .catch(() => {
            errorEl.textContent = 'Không thể tính phí ship. Vui lòng thử lại.';
            errorEl.classList.remove('d-none');
        });
}

function formatVND(n) {
    return n.toLocaleString('vi-VN') + 'đ';
}

// Tính khi kéo pin
deliveryMarker.on('dragend', function(e) {
    const { lat, lng } = e.target.getLatLng();
    calcShipping(lat, lng);
});

// Tính khi click vào map
map.on('click', function(e) {
    deliveryMarker.setLatLng(e.latlng);
    calcShipping(e.latlng.lat, e.latlng.lng);
});

// Nút GPS
document.getElementById('btnGps').addEventListener('click', function() {
    if (!navigator.geolocation) {
        alert('Trình duyệt không hỗ trợ GPS.');
        return;
    }
    this.disabled = true;
    this.innerHTML = '<i class="bi bi-arrow-repeat"></i>';
    const btn = this;
    navigator.geolocation.getCurrentPosition(
        pos => {
            const { latitude: lat, longitude: lng } = pos.coords;
            deliveryMarker.setLatLng([lat, lng]);
            map.setView([lat, lng], 15);
            calcShipping(lat, lng);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-crosshair"></i>';
        },
        () => {
            alert('Không lấy được vị trí GPS. Vui lòng kéo ghim hoặc tìm địa chỉ.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-crosshair"></i>';
        }
    );
});

// Geocoding với Nominatim (OpenStreetMap, miễn phí, không cần key)
const searchInput  = document.getElementById('addressSearch');
const searchBtn    = document.getElementById('btnSearch');
const resultsBox   = document.getElementById('searchResults');

function doSearch() {
    const q = searchInput.value.trim();
    if (!q) return;

    searchBtn.disabled = true;
    searchBtn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> Đang tìm...';
    resultsBox.style.display = 'none';
    resultsBox.innerHTML = '';

    // Bias kết quả về Việt Nam
    const url = `https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=vn&q=${encodeURIComponent(q)}`;

    fetch(url, { headers: { 'Accept-Language': 'vi' } })
        .then(r => r.json())
        .then(results => {
            searchBtn.disabled = false;
            searchBtn.innerHTML = '<i class="bi bi-search me-1"></i> Tìm';

            if (!results.length) {
                resultsBox.innerHTML = '<div class="list-group-item text-muted">Không tìm thấy địa chỉ. Thử nhập chi tiết hơn.</div>';
                resultsBox.style.display = 'block';
                return;
            }

            results.forEach(r => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'list-group-item list-group-item-action py-2';
                item.textContent = r.display_name;
                item.addEventListener('click', () => {
                    const lat = parseFloat(r.lat);
                    const lng = parseFloat(r.lon);
                    deliveryMarker.setLatLng([lat, lng]);
                    map.setView([lat, lng], 15);
                    calcShipping(lat, lng);
                    // Điền tên địa chỉ vào ô receiver_address nếu còn trống
                    const addrField = document.getElementById('receiverAddress');
                    if (!addrField.value.trim()) {
                        addrField.value = r.display_name;
                    }
                    resultsBox.style.display = 'none';
                });
                resultsBox.appendChild(item);
            });
            resultsBox.style.display = 'block';
        })
        .catch(() => {
            searchBtn.disabled = false;
            searchBtn.innerHTML = '<i class="bi bi-search me-1"></i> Tìm';
            resultsBox.innerHTML = '<div class="list-group-item text-danger">Lỗi kết nối, vui lòng thử lại.</div>';
            resultsBox.style.display = 'block';
        });
}

searchBtn.addEventListener('click', doSearch);

// Nhấn Enter trong ô search cũng tìm
searchInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); doSearch(); }
});

// Ẩn dropdown khi click ra ngoài
document.addEventListener('click', function(e) {
    if (!resultsBox.contains(e.target) && e.target !== searchInput && e.target !== searchBtn) {
        resultsBox.style.display = 'none';
    }
});

// Validate: bắt buộc chọn vị trí trước khi đặt hàng
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    const fee = document.getElementById('shippingFeeInput').value;
    if (fee === '0' && document.getElementById('summaryShippingFee').textContent === 'Chưa chọn vị trí') {
        e.preventDefault();
        alert('Vui lòng chọn vị trí giao hàng trên bản đồ để tính phí ship.');
        document.getElementById('deliveryMap').scrollIntoView({ behavior: 'smooth' });
    }
});
</script>