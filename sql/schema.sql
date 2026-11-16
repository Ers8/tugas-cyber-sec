-- ==============================================================
-- SKEMA DATABASE E-COMMERCE SEDERHANA (TUGAS CYBER SECURITY)
-- ==============================================================

CREATE DATABASE IF NOT EXISTS `ecommerce_cybersec` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ecommerce_cybersec`;

-- 1. TABEL USERS (Autentikasi & RBAC)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL, -- Bcrypt hash
    `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. TABEL KATEGORI PRODUK
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. TABEL PRODUK (Pengelolaan Data CRUD)
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `description` TEXT NOT NULL,
    `price` DECIMAL(12, 2) NOT NULL,
    `stock` INT NOT NULL DEFAULT 0,
    `image_url` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. TABEL PESANAN / TRANSAKSI
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `total_amount` DECIMAL(12, 2) NOT NULL,
    `status` ENUM('pending', 'processing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `shipping_address` TEXT NOT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. TABEL ITEM PESANAN
CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `product_name` VARCHAR(200) NOT NULL,
    `price` DECIMAL(12, 2) NOT NULL,
    `quantity` INT NOT NULL,
    `subtotal` DECIMAL(12, 2) NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. TABEL LOG PERCOBAAN LOGIN (Rate Limiting & Audit)
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ip_address` VARCHAR(45) NOT NULL,
    `identifier` VARCHAR(150) NOT NULL,
    `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ==============================================================
-- DATA AWAL (SEED DATA UNTUK PENGUJIAN)
-- Password untuk semua akun default adalah: Password123!
-- Hash Bcrypt Asli PHP: $2y$10$zRCQLSivRfvjq23u0jbVHuua6zPy1goiAEDnVIKJSjN0QpQfRZ0xq
-- ==============================================================

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`) VALUES
(1, 'Administrator Toko', 'admin@ecommerce.test', '$2y$10$zRCQLSivRfvjq23u0jbVHuua6zPy1goiAEDnVIKJSjN0QpQfRZ0xq', 'admin'),
(2, 'Ahmad Customer', 'customer@ecommerce.test', '$2y$10$zRCQLSivRfvjq23u0jbVHuua6zPy1goiAEDnVIKJSjN0QpQfRZ0xq', 'customer'),
(3, 'Budi Pembeli (Uji IDOR)', 'budi@ecommerce.test', '$2y$10$zRCQLSivRfvjq23u0jbVHuua6zPy1goiAEDnVIKJSjN0QpQfRZ0xq', 'customer')
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`);

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Elektronik & Gadget'),
(2, 'Aksesoris Komputer'),
(3, 'Software & Keamanan')
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `stock`, `image_url`) VALUES
(1, 1, 'Mechanical Keyboard RGB TKL', 'Keyboard mechanical dengan switch red, backlight RGB, dan koneksi USB-C yang tahan lama.', 450000.00, 15, 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=500&q=80'),
(2, 2, 'Mouse Gaming Ergonomis 16000 DPI', 'Mouse presisi tinggi dengan sensor optik canggih dan tombol makro yang dapat diprogram.', 275000.00, 20, 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=500&q=80'),
(3, 2, 'USB Flash Drive 128GB Hardware Encrypted', 'Flash disk dengan enkripsi hardware AES-256 untuk keamanan data tingkat tinggi.', 380000.00, 8, 'https://images.unsplash.com/photo-1624823183493-2782c5890833?w=500&q=80'),
(4, 1, 'Headset Wireless Noise Cancelling', 'Headset over-ear dengan suara jernih dan fitur peredam bising aktif.', 650000.00, 10, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500&q=80'),
(5, 3, 'YubiKey 5 NFC Hardware Security Key', 'Kunci keamanan 2FA perangkat keras untuk melindungi login akun dari phishing.', 850000.00, 5, 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=500&q=80')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- Dummy order untuk customer (Ahmad)
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `total_amount`, `status`, `shipping_address`, `notes`) VALUES
(1, 'ORD-202611-0001', 2, 725000.00, 'completed', 'Jl. Merdeka No. 45, Jakarta Selatan', 'Tolong packing kayu'),
(2, 'ORD-202611-0002', 3, 380000.00, 'processing', 'Jl. Sudirman Kav. 10, Bandung', 'Kirim siang hari')
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `price`, `quantity`, `subtotal`) VALUES
(1, 1, 1, 'Mechanical Keyboard RGB TKL', 450000.00, 1, 450000.00),
(2, 1, 2, 'Mouse Gaming Ergonomis 16000 DPI', 275000.00, 1, 275000.00),
(3, 2, 3, 'USB Flash Drive 128GB Hardware Encrypted', 380000.00, 1, 380000.00)
ON DUPLICATE KEY UPDATE `id`=`id`;
