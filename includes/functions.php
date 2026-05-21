<?php
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function format_price($price) {
    return number_format((float)$price, 0, ',', '.') . 'đ';
}
?>