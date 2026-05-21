-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 21, 2026 at 04:59 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shop_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `status`, `created_at`) VALUES
(1, 'Giày', 'giay', 'Các sản phẩm giày nam nữ', 1, '2026-05-01 13:47:21'),
(2, 'Quần áo', 'quan-ao', 'Áo, quần và thời trang', 1, '2026-05-01 13:47:21'),
(3, 'Phụ kiện', 'phu-kien', 'Túi, mũ, tất, dây giày', 1, '2026-05-01 13:47:21');

-- --------------------------------------------------------

--
-- Table structure for table `colors`
--

CREATE TABLE `colors` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `hex_code` varchar(20) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `colors`
--

INSERT INTO `colors` (`id`, `name`, `hex_code`, `status`) VALUES
(1, 'Đen', '#000000', 1),
(2, 'Trắng', '#FFFFFF', 1),
(3, 'Be', '#D8C3A5', 1),
(4, 'Xám', '#808080', 1),
(5, 'Nâu', '#8B5E3C', 1),
(6, 'Đỏ', '#FF0000', 1),
(7, 'Cam', '#FFA500', 1),
(8, 'Vàng', '#FFD700', 1),
(9, 'Xanh lá', '#008000', 1),
(10, 'Xanh dương', '#0000FF', 1),
(11, 'Tím', '#800080', 1),
(12, 'Hồng', '#FFC0CB', 1),
(13, 'Kem', '#FFFDD0', 1),
(14, 'Ghi', '#808080', 1);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_code` varchar(50) NOT NULL,
  `receiver_name` varchar(100) NOT NULL,
  `receiver_phone` varchar(20) NOT NULL,
  `receiver_address` varchar(255) NOT NULL,
  `note` text DEFAULT NULL,
  `payment_method` enum('cod','bank_transfer') NOT NULL DEFAULT 'cod',
  `payment_status` enum('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  `order_status` enum('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_code`, `receiver_name`, `receiver_phone`, `receiver_address`, `note`, `payment_method`, `payment_status`, `order_status`, `subtotal`, `shipping_fee`, `discount_amount`, `total_amount`, `created_at`, `updated_at`) VALUES
(1, 3, 'ORD20260501174317806', 'h', '078', 'vp', 'a', 'cod', 'unpaid', 'cancelled', 1700000.00, 0.00, 0.00, 1700000.00, '2026-05-01 15:43:17', '2026-05-01 15:56:12'),
(2, 3, 'ORD20260501181248541', 'h', '078', 'vp', '', 'cod', 'unpaid', 'confirmed', 510000.00, 0.00, 0.00, 510000.00, '2026-05-01 16:12:48', '2026-05-04 01:15:09'),
(3, 3, 'ORD20260505123656971', 'h', '078', 'v', 'v', 'cod', 'unpaid', 'pending', 1180000.00, 0.00, 0.00, 1180000.00, '2026-05-05 10:36:56', '2026-05-05 10:36:56'),
(4, 2, 'ORD20260512045338642', 'h', '078', 'v', '', 'cod', 'unpaid', 'cancelled', 659999.99, 15000.00, 0.00, 674999.99, '2026-05-12 02:53:38', '2026-05-21 07:21:30'),
(5, 2, 'ORD20260512060344916', 'h', '078', 'Phường Khương Đình, Hà Nội, 11410, Việt Nam', '', 'bank_transfer', 'paid', 'shipping', 250000.00, 25000.00, 0.00, 275000.00, '2026-05-12 04:03:44', '2026-05-12 04:06:35'),
(6, 2, 'ORD20260512102051979', 'h', '078', 'abc', '', 'bank_transfer', 'unpaid', 'cancelled', 260000.00, 25000.00, 0.00, 285000.00, '2026-05-12 08:20:51', '2026-05-19 04:10:48'),
(7, 2, 'ORD20260518181028598', 'a', '0784061521', 'a', '', 'cod', 'unpaid', 'cancelled', 500000.00, 15000.00, 0.00, 515000.00, '2026-05-18 16:10:28', '2026-05-18 16:11:11'),
(8, 2, 'ORD20260519035640556', 'a', '0784061521', 'a', '', 'bank_transfer', 'unpaid', 'cancelled', 270000.00, 15000.00, 0.00, 285000.00, '2026-05-19 01:56:40', '2026-05-19 04:10:38'),
(9, 2, 'ORD20260519060956947', 'a', '0784061521', 'a', '', 'cod', 'unpaid', 'cancelled', 260000.00, 15000.00, 0.00, 275000.00, '2026-05-19 04:09:56', '2026-05-19 04:10:31'),
(10, 2, 'ORD20260519062039903', 'a', '0784061521', 'a', '', 'bank_transfer', 'unpaid', 'cancelled', 250000.00, 15000.00, 0.00, 265000.00, '2026-05-19 04:20:39', '2026-05-19 04:22:55'),
(11, 2, 'ORD20260521092104204', 'a', '0784061521', 'abc', '', 'cod', 'unpaid', 'cancelled', 259999.99, 15000.00, 0.00, 274999.99, '2026-05-21 07:21:04', '2026-05-21 07:21:17'),
(12, 2, 'ORD20260521092757775', 'a', '0784061521', 'abc', '', 'bank_transfer', 'unpaid', 'cancelled', 250000.00, 15000.00, 0.00, 265000.00, '2026-05-21 07:27:57', '2026-05-21 07:28:14'),
(13, 2, 'ORD20260521092908130', 'a', '0784061521', 'abc', '', 'bank_transfer', 'unpaid', 'cancelled', 250000.00, 15000.00, 0.00, 265000.00, '2026-05-21 07:29:08', '2026-05-21 07:29:23'),
(14, 2, 'ORD20260521093039887', 'a', '0784061521', 'abc', '', 'bank_transfer', 'paid', 'cancelled', 250000.00, 15000.00, 0.00, 265000.00, '2026-05-21 07:30:39', '2026-05-21 07:31:40');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `variant_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `color_name` varchar(50) NOT NULL,
  `size_name` varchar(20) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `line_total` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `variant_id`, `product_name`, `color_name`, `size_name`, `sku`, `image`, `unit_price`, `quantity`, `line_total`) VALUES
(1, 1, 4, 2, 'Urban Sneaker Low Top', 'Đen', '40', 'USLT-BLK-40', 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=1200&auto=format&fit=crop', 850000.00, 2, 1700000.00),
(2, 2, 9, 24, 'Giày đá bóng kamito v1', 'Xám', '40', 'kamito2', '/BT3/uploads/products/product_69f4d0a254b0b9.22071042.webp', 260000.00, 1, 260000.00),
(3, 2, 9, 23, 'Giày đá bóng kamito v1', 'Trắng', '41', 'kamito1', '/BT3/uploads/products/product_69f4d0a254b0b9.22071042.webp', 250000.00, 1, 250000.00),
(4, 3, 5, 10, 'Classic Runner Mesh', 'Nâu', '40', 'CRM-BRN-40', 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=1200&auto=format&fit=crop', 920000.00, 1, 920000.00),
(5, 3, 11, 45, 'Giày đá bóng mizuno tf', 'Trắng', '39', 'white-mizuno-tf-39', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 260000.00, 1, 260000.00),
(6, 4, 11, 46, 'Giày đá bóng mizuno tf', 'Trắng', '40', 'white-mizuno-tf-40', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 259999.99, 1, 259999.00),
(7, 4, 9, 23, 'Giày đá bóng kamito v1', 'Đỏ', '41', 'kamito1', '/BT3/uploads/products/product_69f9d0fa40ddf1.92222102.webp', 200000.00, 2, 400000.00),
(8, 5, 11, 42, 'Giày đá bóng mizuno tf', 'Đen', '39', 'black-mizuno-tf-39', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 250000.00, 1, 250000.00),
(9, 6, 7, 19, 'Túi xách Canvas Tote', 'Be', 'FREE', 'CTB-BE-FREE', 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?q=80&w=1200&auto=format&fit=crop', 260000.00, 1, 260000.00),
(10, 7, 11, 27, 'Giày đá bóng mizuno tf', 'Đen', '38', 'black-mizuno-tf-38', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 250000.00, 2, 500000.00),
(11, 8, 9, 51, 'Giày đá bóng kamito v1', 'Cam', '40', 'cam-kamito-40', '/BT3/uploads/products/product_69f9d0fa40ddf1.92222102.webp', 270000.00, 1, 270000.00),
(12, 9, 11, 47, 'Giày đá bóng mizuno tf', 'Trắng', '41', 'white-mizuno-tf-41', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 260000.00, 1, 260000.00),
(13, 10, 11, 42, 'Giày đá bóng mizuno tf', 'Đen', '39', 'black-mizuno-tf-39', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 250000.00, 1, 250000.00),
(14, 11, 11, 46, 'Giày đá bóng mizuno tf', 'Trắng', '40', 'white-mizuno-tf-40', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 259999.99, 1, 259999.00),
(15, 12, 11, 42, 'Giày đá bóng mizuno tf', 'Đen', '39', 'black-mizuno-tf-39', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 250000.00, 1, 250000.00),
(16, 13, 11, 43, 'Giày đá bóng mizuno tf', 'Đen', '40', 'black-mizuno-tf-40', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 250000.00, 1, 250000.00),
(17, 14, 11, 43, 'Giày đá bóng mizuno tf', 'Đen', '40', 'black-mizuno-tf-40', '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 250000.00, 1, 250000.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `gender` enum('male','female','unisex') NOT NULL DEFAULT 'unisex',
  `short_description` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `gender`, `short_description`, `description`, `status`, `is_featured`, `created_at`, `updated_at`) VALUES
(4, 1, 'Giày Sneaker cổ thấp', 'urban-sneaker-low-top', 'unisex', 'Giày low top phối màu tối giản', 'Mẫu giày phong cách đường phố, dễ phối đồ, phù hợp đi học, đi chơi và sử dụng hằng ngày.', 1, 0, '2026-05-01 14:39:28', '2026-05-05 10:52:13'),
(5, 1, 'Giày chạy bộ Mesh', 'classic-runner-mesh', 'male', 'Giày runner form thể thao hiện đại', 'Thiết kế runner năng động, upper thoáng khí, phù hợp di chuyển hằng ngày.', 1, 1, '2026-05-01 14:39:28', '2026-05-05 10:51:55'),
(6, 2, 'Áo Oversize Logo', 'oversize-logo-tee', 'unisex', 'Áo thun form rộng basic', 'Áo thun oversize chất cotton mềm, dễ phối với quần jean, short hoặc jogger.', 1, 1, '2026-05-01 14:39:28', '2026-05-05 10:51:04'),
(7, 3, 'Túi xách Canvas Tote', 'canvas-tote-bag', 'unisex', 'Túi tote canvas tiện dụng', 'Túi tote vải canvas basic, phù hợp đi học, đi làm hoặc phối đồ streetwear.', 1, 1, '2026-05-01 14:39:28', '2026-05-05 10:50:41'),
(9, 1, 'Giày đá bóng kamito v1', '250', 'unisex', 'giày thể thao', 'dùng đá bóng...', 1, 1, '2026-05-01 16:11:14', '2026-05-01 16:14:43'),
(11, 1, 'Giày đá bóng mizuno tf', 'mizuno-tf', 'male', 'giày thể thao', 'dùng đá bóng...', 1, 1, '2026-05-02 02:38:48', '2026-05-02 03:50:27');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `color_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `color_id`, `image_path`, `is_primary`, `sort_order`, `created_at`) VALUES
(1, 4, 6, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=1200&auto=format&fit=crop', 0, 1, '2026-05-01 14:40:39'),
(2, 4, 7, 'https://images.unsplash.com/photo-1600185365483-26d7a4cc7519?q=80&w=1200&auto=format&fit=crop', 0, 2, '2026-05-01 14:40:39'),
(3, 4, 10, 'https://images.unsplash.com/photo-1515955656352-a1fa3ffcd111?q=80&w=1200&auto=format&fit=crop', 1, 1, '2026-05-01 14:40:39'),
(4, 5, 2, 'https://images.unsplash.com/photo-1465453869711-7e174808ace9?q=80&w=1200&auto=format&fit=crop', 0, 1, '2026-05-01 14:40:39'),
(5, 5, 6, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=1200&auto=format&fit=crop', 1, 1, '2026-05-01 14:40:39'),
(6, 6, NULL, 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=1200&auto=format&fit=crop', 1, 1, '2026-05-01 14:40:39'),
(8, 7, 3, 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?q=80&w=1200&auto=format&fit=crop', 0, 1, '2026-05-01 14:40:39'),
(9, 7, 1, 'https://images.unsplash.com/photo-1524498250077-390f9e378fc0?q=80&w=1200&auto=format&fit=crop', 1, 1, '2026-05-01 14:40:39'),
(10, 9, 6, '/BT3/uploads/products/product_69f4d0a254b0b9.22071042.webp', 0, 1, '2026-05-01 16:11:14'),
(11, 9, 9, '/BT3/uploads/products/product_69f4d0a254d741.18793488.jpg', 0, 2, '2026-05-01 16:11:14'),
(12, 11, 1, '/BT3/uploads/products/product_69f563b89b2528.35468059.webp', 0, 1, '2026-05-02 02:38:48'),
(13, 11, 1, '/BT3/uploads/products/product_69f56410517017.64889436.jpg', 1, 100, '2026-05-02 02:40:16'),
(14, 11, 2, '/BT3/uploads/products/product_69f56410518143.85874290.webp', 0, 101, '2026-05-02 02:40:16'),
(15, 9, 1, '/BT3/uploads/products/product_69f9d06dad5671.55768512.webp', 0, 100, '2026-05-05 11:11:41'),
(16, 9, NULL, '/BT3/uploads/products/product_69f9d0fa40ddf1.92222102.webp', 1, 100, '2026-05-05 11:14:02'),
(17, 6, 1, '/BT3/uploads/products/product_69f9d3774a2385.39797152.webp', 0, 100, '2026-05-05 11:24:39'),
(18, 9, 12, '/BT3/uploads/products/product_69f9d3ec9b9b45.45526018.jpg', 0, 100, '2026-05-05 11:26:36'),
(19, 9, 7, '/BT3/uploads/products/product_69f9d5ed9c0793.29767355.jpg', 0, 100, '2026-05-05 11:35:09');

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `color_id` int(11) NOT NULL,
  `size_id` int(11) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `color_id`, `size_id`, `sku`, `price`, `sale_price`, `stock`, `status`, `created_at`, `updated_at`) VALUES
(1, 4, 6, 2, 'USLT-BLK-39', 850000.00, NULL, 5, 1, '2026-05-01 14:40:38', '2026-05-05 11:07:36'),
(2, 4, 6, 3, 'USLT-BLK-40', 850000.00, NULL, 1, 1, '2026-05-01 14:40:38', '2026-05-05 11:07:36'),
(3, 4, 6, 4, 'USLT-BLK-41', 850000.00, NULL, 0, 1, '2026-05-01 14:40:38', '2026-05-05 11:07:36'),
(4, 4, 7, 2, 'USLT-WHT-39', 850000.00, 790000.00, 2, 1, '2026-05-01 14:40:38', '2026-05-05 11:07:36'),
(5, 4, 7, 3, 'USLT-WHT-40', 850000.00, 790000.00, 0, 1, '2026-05-01 14:40:38', '2026-05-05 11:07:36'),
(6, 4, 7, 4, 'USLT-WHT-41', 850000.00, 790000.00, 4, 1, '2026-05-01 14:40:38', '2026-05-05 11:07:36'),
(7, 5, 6, 3, 'CRM-GRY-40', 920000.00, 860000.00, 6, 1, '2026-05-01 14:40:38', '2026-05-05 11:06:56'),
(8, 5, 6, 4, 'CRM-GRY-41', 920000.00, 860000.00, 3, 1, '2026-05-01 14:40:38', '2026-05-05 11:06:56'),
(9, 5, 6, 5, 'CRM-GRY-42', 920000.00, 860000.00, 2, 1, '2026-05-01 14:40:38', '2026-05-05 11:06:56'),
(10, 5, 2, 3, 'CRM-BRN-40', 920000.00, NULL, 0, 1, '2026-05-01 14:40:39', '2026-05-05 11:06:56'),
(11, 5, 2, 4, 'CRM-BRN-41', 920000.00, NULL, 0, 1, '2026-05-01 14:40:39', '2026-05-05 11:06:56'),
(12, 5, 2, 5, 'CRM-BRN-42', 920000.00, NULL, 5, 1, '2026-05-01 14:40:39', '2026-05-05 11:06:56'),
(13, 6, 1, 7, 'OLT-BLK-S', 320000.00, 280000.00, 10, 1, '2026-05-01 14:40:39', '2026-05-01 14:40:39'),
(14, 6, 1, 8, 'OLT-BLK-M', 320000.00, 280000.00, 8, 1, '2026-05-01 14:40:39', '2026-05-01 14:40:39'),
(15, 6, 3, 9, 'OLT-BLK-L', 320000.00, 280000.00, 0, 1, '2026-05-01 14:40:39', '2026-05-05 11:24:39'),
(16, 6, 2, 7, 'OLT-WHT-S', 320000.00, NULL, 5, 1, '2026-05-01 14:40:39', '2026-05-01 14:40:39'),
(17, 6, 2, 8, 'OLT-WHT-M', 320000.00, NULL, 7, 1, '2026-05-01 14:40:39', '2026-05-01 14:40:39'),
(18, 6, 2, 9, 'OLT-WHT-L', 320000.00, NULL, 2, 1, '2026-05-01 14:40:39', '2026-05-01 14:40:39'),
(19, 7, 3, 11, 'CTB-BE-FREE', 260000.00, NULL, 11, 1, '2026-05-01 14:40:39', '2026-05-12 08:20:51'),
(20, 7, 1, 11, 'CTB-BLK-FREE', 260000.00, 220000.00, 4, 1, '2026-05-01 14:40:39', '2026-05-01 14:40:39'),
(23, 9, 6, 4, 'kamito1', 250000.00, 200000.00, 39, 1, '2026-05-01 16:11:14', '2026-05-21 07:21:30'),
(24, 9, 9, 3, 'kamito2', 260000.00, NULL, 49, 1, '2026-05-01 16:11:14', '2026-05-05 11:06:24'),
(27, 11, 1, 1, 'black-mizuno-tf-38', 250000.00, NULL, 28, 1, '2026-05-02 02:38:48', '2026-05-18 16:10:28'),
(42, 11, 1, 2, 'black-mizuno-tf-39', 250000.00, NULL, 36, 1, '2026-05-02 03:25:02', '2026-05-21 07:28:14'),
(43, 11, 1, 3, 'black-mizuno-tf-40', 250000.00, NULL, 48, 1, '2026-05-02 03:25:02', '2026-05-21 07:31:40'),
(44, 11, 2, 1, 'white-mizuno-tf-38', 250000.00, NULL, 28, 1, '2026-05-02 03:25:02', '2026-05-05 11:33:03'),
(45, 11, 2, 2, 'white-mizuno-tf-39', 260000.00, NULL, 37, 1, '2026-05-02 03:25:02', '2026-05-05 10:36:56'),
(46, 11, 2, 3, 'white-mizuno-tf-40', 259999.99, NULL, 50, 1, '2026-05-02 03:25:02', '2026-05-21 07:21:30'),
(47, 11, 2, 4, 'white-mizuno-tf-41', 260000.00, NULL, 42, 1, '2026-05-02 03:25:02', '2026-05-19 04:09:56'),
(48, 11, 2, 5, 'white-mizuno-tf-42', 260000.00, NULL, 30, 1, '2026-05-02 03:25:02', '2026-05-02 03:25:32'),
(49, 9, 1, 4, 'kamito3', 270000.00, NULL, 35, 1, '2026-05-05 11:11:41', '2026-05-05 11:11:50'),
(50, 9, 12, 4, 'hong-kamito-41', 260000.00, NULL, 17, 1, '2026-05-05 11:26:36', '2026-05-05 11:34:22'),
(51, 9, 7, 3, 'cam-kamito-40', 270000.00, NULL, 24, 1, '2026-05-05 11:34:22', '2026-05-19 01:56:40');

-- --------------------------------------------------------

--
-- Table structure for table `sizes`
--

CREATE TABLE `sizes` (
  `id` int(11) NOT NULL,
  `name` varchar(20) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sizes`
--

INSERT INTO `sizes` (`id`, `name`, `sort_order`, `status`) VALUES
(1, '38', 38, 1),
(2, '39', 39, 1),
(3, '40', 40, 1),
(4, '41', 41, 1),
(5, '42', 42, 1),
(6, '43', 43, 1),
(7, 'S', 100, 1),
(8, 'M', 101, 1),
(9, 'L', 102, 1),
(10, 'XL', 103, 1),
(11, 'FREE', 999, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','customer') NOT NULL DEFAULT 'customer',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Admin Shop', 'admin@gmail.com', '$2y$10$Kc924wlHTi7II9HfqXzN6ujpqUlwnlHMooityKLtvpa9/eY1bBoG2', '0900000001', 'admin', 1, '2026-05-01 14:41:58', '2026-05-01 14:41:58'),
(2, 'Nguyen Van A', 'user@gmail.com', '$2y$10$FLaZ8XdcOI9LvQ3HOwvSVOpZoPoHqT3zkhz4n9jpgUHQPTMZiWdty', '0900000002', 'customer', 1, '2026-05-01 14:41:58', '2026-05-01 14:41:58'),
(3, 'hoang hieu', 'hieuhm0510@gmail.com', '$2y$10$V7bswQlIoXUAfKEHdZQRD.1ExIpt1g2lkvfwqctGF/roV6NenQRnW', '0784061521', 'customer', 1, '2026-05-01 15:42:53', '2026-05-01 15:42:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `colors`
--
ALTER TABLE `colors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `fk_orders_user` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_product` (`product_id`),
  ADD KEY `fk_order_items_variant` (`variant_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `fk_products_category` (`category_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_images_product` (`product_id`),
  ADD KEY `fk_images_color` (`color_id`);

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD UNIQUE KEY `uq_product_color_size` (`product_id`,`color_id`,`size_id`),
  ADD KEY `fk_variants_color` (`color_id`),
  ADD KEY `fk_variants_size` (`size_id`);

--
-- Indexes for table `sizes`
--
ALTER TABLE `sizes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `colors`
--
ALTER TABLE `colors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `sizes`
--
ALTER TABLE `sizes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_images_color` FOREIGN KEY (`color_id`) REFERENCES `colors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `fk_variants_color` FOREIGN KEY (`color_id`) REFERENCES `colors` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_variants_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_variants_size` FOREIGN KEY (`size_id`) REFERENCES `sizes` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
