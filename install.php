<?php
/**
 * FOOTCRAZE - Database Installer
 * Run this once to create all tables and seed initial data
 */

require_once __DIR__ . '/config/config.php';

// Connect without database first
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$messages = [];

// Create database
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");
    $messages[] = "✅ Database '" . DB_NAME . "' created/verified";
} catch (PDOException $e) {
    die("Failed to create database: " . $e->getMessage());
}

// Table creation SQL
$tables = [
    "admins" => "CREATE TABLE IF NOT EXISTS `admins` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(150) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `avatar` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "vendors" => "CREATE TABLE IF NOT EXISTS `vendors` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `owner_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(150) NOT NULL UNIQUE,
        `phone` VARCHAR(20) DEFAULT NULL,
        `password` VARCHAR(255) NOT NULL,
        `logo` VARCHAR(255) DEFAULT NULL,
        `banner` VARCHAR(255) DEFAULT NULL,
        `description` TEXT DEFAULT NULL,
        `address` TEXT DEFAULT NULL,
        `gst_number` VARCHAR(50) DEFAULT NULL,
        `bank_account` VARCHAR(100) DEFAULT NULL,
        `status` ENUM('pending','approved','rejected','suspended') DEFAULT 'pending',
        `commission_rate` DECIMAL(5,2) DEFAULT 10.00,
        `total_earnings` DECIMAL(12,2) DEFAULT 0.00,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "users" => "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(150) NOT NULL UNIQUE,
        `phone` VARCHAR(20) DEFAULT NULL,
        `password` VARCHAR(255) NOT NULL,
        `avatar` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "categories" => "CREATE TABLE IF NOT EXISTS `categories` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `slug` VARCHAR(100) NOT NULL UNIQUE,
        `image` VARCHAR(255) DEFAULT NULL,
        `parent_id` INT DEFAULT NULL,
        `status` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "products" => "CREATE TABLE IF NOT EXISTS `products` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `vendor_id` INT NOT NULL,
        `category_id` INT NOT NULL,
        `name` VARCHAR(255) NOT NULL,
        `slug` VARCHAR(255) NOT NULL UNIQUE,
        `description` TEXT DEFAULT NULL,
        `short_description` VARCHAR(500) DEFAULT NULL,
        `price` DECIMAL(10,2) NOT NULL,
        `sale_price` DECIMAL(10,2) DEFAULT NULL,
        `sku` VARCHAR(50) DEFAULT NULL,
        `stock` INT DEFAULT 0,
        `featured` TINYINT(1) DEFAULT 0,
        `status` ENUM('active','inactive','pending') DEFAULT 'pending',
        `views` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "product_images" => "CREATE TABLE IF NOT EXISTS `product_images` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `product_id` INT NOT NULL,
        `image_path` VARCHAR(255) NOT NULL,
        `is_primary` TINYINT(1) DEFAULT 0,
        `sort_order` INT DEFAULT 0,
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "product_variants" => "CREATE TABLE IF NOT EXISTS `product_variants` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `product_id` INT NOT NULL,
        `size` VARCHAR(20) DEFAULT NULL,
        `color` VARCHAR(50) DEFAULT NULL,
        `price` DECIMAL(10,2) DEFAULT NULL,
        `stock` INT DEFAULT 0,
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "orders" => "CREATE TABLE IF NOT EXISTS `orders` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `order_number` VARCHAR(20) NOT NULL UNIQUE,
        `user_id` INT NOT NULL,
        `total_amount` DECIMAL(12,2) NOT NULL,
        `discount_amount` DECIMAL(10,2) DEFAULT 0.00,
        `shipping_amount` DECIMAL(10,2) DEFAULT 0.00,
        `final_amount` DECIMAL(12,2) NOT NULL,
        `status` ENUM('pending','confirmed','processing','shipped','delivered','cancelled','returned') DEFAULT 'pending',
        `payment_method` ENUM('cod','online') DEFAULT 'cod',
        `payment_status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
        `shipping_name` VARCHAR(100) DEFAULT NULL,
        `shipping_phone` VARCHAR(20) DEFAULT NULL,
        `shipping_address` TEXT DEFAULT NULL,
        `shipping_city` VARCHAR(100) DEFAULT NULL,
        `shipping_state` VARCHAR(100) DEFAULT NULL,
        `shipping_pincode` VARCHAR(10) DEFAULT NULL,
        `notes` TEXT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "order_items" => "CREATE TABLE IF NOT EXISTS `order_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `order_id` INT NOT NULL,
        `product_id` INT NOT NULL,
        `vendor_id` INT NOT NULL,
        `variant_id` INT DEFAULT NULL,
        `quantity` INT NOT NULL DEFAULT 1,
        `price` DECIMAL(10,2) NOT NULL,
        `total` DECIMAL(10,2) NOT NULL,
        `status` ENUM('pending','confirmed','processing','shipped','delivered','cancelled','returned') DEFAULT 'pending',
        FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "cart" => "CREATE TABLE IF NOT EXISTS `cart` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `product_id` INT NOT NULL,
        `variant_id` INT DEFAULT NULL,
        `quantity` INT DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "wishlists" => "CREATE TABLE IF NOT EXISTS `wishlists` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `product_id` INT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
        UNIQUE KEY `unique_wishlist` (`user_id`, `product_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "reviews" => "CREATE TABLE IF NOT EXISTS `reviews` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `product_id` INT NOT NULL,
        `user_id` INT NOT NULL,
        `rating` TINYINT(1) NOT NULL,
        `comment` TEXT DEFAULT NULL,
        `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "addresses" => "CREATE TABLE IF NOT EXISTS `addresses` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `label` VARCHAR(50) DEFAULT 'Home',
        `name` VARCHAR(100) NOT NULL,
        `phone` VARCHAR(20) NOT NULL,
        `address_line1` VARCHAR(255) NOT NULL,
        `address_line2` VARCHAR(255) DEFAULT NULL,
        `city` VARCHAR(100) NOT NULL,
        `state` VARCHAR(100) NOT NULL,
        `pincode` VARCHAR(10) NOT NULL,
        `is_default` TINYINT(1) DEFAULT 0,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "coupons" => "CREATE TABLE IF NOT EXISTS `coupons` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `code` VARCHAR(50) NOT NULL UNIQUE,
        `type` ENUM('percentage','fixed') DEFAULT 'percentage',
        `value` DECIMAL(10,2) NOT NULL,
        `min_order` DECIMAL(10,2) DEFAULT 0.00,
        `max_discount` DECIMAL(10,2) DEFAULT NULL,
        `usage_limit` INT DEFAULT NULL,
        `used_count` INT DEFAULT 0,
        `vendor_id` INT DEFAULT NULL,
        `start_date` DATE NOT NULL,
        `end_date` DATE NOT NULL,
        `status` TINYINT(1) DEFAULT 1,
        FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "vendor_payouts" => "CREATE TABLE IF NOT EXISTS `vendor_payouts` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `vendor_id` INT NOT NULL,
        `amount` DECIMAL(12,2) NOT NULL,
        `commission` DECIMAL(10,2) DEFAULT 0.00,
        `status` ENUM('pending','paid','failed') DEFAULT 'pending',
        `reference` VARCHAR(100) DEFAULT NULL,
        `notes` TEXT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "settings" => "CREATE TABLE IF NOT EXISTS `settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `setting_key` VARCHAR(100) NOT NULL UNIQUE,
        `setting_value` TEXT DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "banners" => "CREATE TABLE IF NOT EXISTS `banners` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(255) DEFAULT NULL,
        `subtitle` VARCHAR(255) DEFAULT NULL,
        `image` VARCHAR(255) NOT NULL,
        `link` VARCHAR(255) DEFAULT NULL,
        `position` ENUM('hero','sidebar','footer') DEFAULT 'hero',
        `status` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

// Create tables
foreach ($tables as $name => $sql) {
    try {
        $pdo->exec($sql);
        $messages[] = "✅ Table '$name' created/verified";
    } catch (PDOException $e) {
        $messages[] = "❌ Error creating table '$name': " . $e->getMessage();
    }
}

// Seed admin account
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM admins");
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO admins (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['Admin', 'admin@footcraze.com', password_hash('admin123', PASSWORD_DEFAULT)]);
        $messages[] = "✅ Admin account created (admin@footcraze.com / admin123)";
    } else {
        $messages[] = "ℹ️ Admin account already exists";
    }
} catch (PDOException $e) {
    $messages[] = "❌ Error seeding admin: " . $e->getMessage();
}

// Seed categories
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    if ($stmt->fetchColumn() == 0) {
        $categories = [
            ['Sneakers', 'sneakers', 1],
            ['Formal Shoes', 'formal-shoes', 2],
            ['Sports Shoes', 'sports-shoes', 3],
            ['Casual Shoes', 'casual-shoes', 4],
            ['Boots', 'boots', 5],
            ['Sandals', 'sandals', 6],
            ['Loafers', 'loafers', 7],
            ['Heels', 'heels', 8],
        ];
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, ?)");
        foreach ($categories as $cat) {
            $stmt->execute($cat);
        }
        $messages[] = "✅ Default categories seeded";
    } else {
        $messages[] = "ℹ️ Categories already exist";
    }
} catch (PDOException $e) {
    $messages[] = "❌ Error seeding categories: " . $e->getMessage();
}

// Seed default settings
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM settings");
    if ($stmt->fetchColumn() == 0) {
        $settings = [
            ['site_name', 'FOOTCRAZE'],
            ['site_tagline', 'Premium Multi-Vendor Shoe Store'],
            ['site_email', 'info@footcraze.com'],
            ['site_phone', '+91 9876543210'],
            ['site_address', 'New Delhi, India'],
            ['min_order_amount', '500'],
            ['shipping_charge', '99'],
            ['free_shipping_above', '1999'],
            ['default_commission', '10'],
        ];
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($settings as $setting) {
            $stmt->execute($setting);
        }
        $messages[] = "✅ Default settings seeded";
    } else {
        $messages[] = "ℹ️ Settings already exist";
    }
} catch (PDOException $e) {
    $messages[] = "❌ Error seeding settings: " . $e->getMessage();
}

// Seed sample vendor
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM vendors");
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO vendors (name, owner_name, email, phone, password, description, address, status, commission_rate) VALUES (?, ?, ?, ?, ?, ?, ?, 'approved', 10.00)");
        $stmt->execute([
            'Nike Official',
            'Nike Inc.',
            'vendor@footcraze.com',
            '9876543210',
            password_hash('vendor123', PASSWORD_DEFAULT),
            'Official Nike Store - Just Do It. Premium athletic shoes and sneakers.',
            'Mumbai, Maharashtra, India',
        ]);
        $vendorId = $pdo->lastInsertId();
        $messages[] = "✅ Sample vendor created (vendor@footcraze.com / vendor123)";

        // Seed sample products
        $products = [
            ['Air Max 270', 'air-max-270', 'The Nike Air Max 270 features Nike\'s biggest heel Air unit yet for a super-soft ride that feels as great as it looks.', 'Iconic style meets all-day comfort.', 12999, 9999, 'NIKE-AM270', 50, 1, 1],
            ['React Infinity', 'react-infinity', 'The Nike React Infinity Run is designed to help reduce injury and keep you on the run.', 'Run further with more cushion.', 14999, 11999, 'NIKE-RI001', 35, 1, 3],
            ['Air Force 1', 'air-force-1', 'The radiance lives on in the Nike Air Force 1, the basketball original.', 'Classic court style, updated.', 8999, 7499, 'NIKE-AF1', 100, 1, 4],
            ['Blazer Mid 77', 'blazer-mid-77', 'The Nike Blazer Mid \'77 Vintage harnesses the old-school look of Nike basketball.', 'Vintage basketball meets street style.', 7999, 6499, 'NIKE-BM77', 45, 0, 1],
            ['Air Jordan 1', 'air-jordan-1', 'The Air Jordan 1 High remakes the classic sneaker with new materiality.', 'The OG icon reimagined.', 16999, 14999, 'NIKE-AJ1', 25, 1, 1],
            ['Pegasus 40', 'pegasus-40', 'A responsive satisfying ride for everyday road running.', 'Run farther. Run faster.', 11999, 9499, 'NIKE-PG40', 60, 0, 3],
        ];
        $stmtProd = $pdo->prepare("INSERT INTO products (vendor_id, category_id, name, slug, description, short_description, price, sale_price, sku, stock, featured, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        foreach ($products as $p) {
            $stmtProd->execute([$vendorId, $p[9], $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8]]);
        }
        $messages[] = "✅ Sample products seeded";

        // Seed variants for products
        $prodStmt = $pdo->query("SELECT id FROM products ORDER BY id");
        $prodIds = $prodStmt->fetchAll(PDO::FETCH_COLUMN);
        $sizes = ['7', '8', '9', '10', '11'];
        $colors = ['Black', 'White', 'Red', 'Blue', 'Grey'];
        $varStmt = $pdo->prepare("INSERT INTO product_variants (product_id, size, color, stock) VALUES (?, ?, ?, ?)");
        foreach ($prodIds as $pid) {
            for ($i = 0; $i < 3; $i++) {
                $varStmt->execute([$pid, $sizes[$i], $colors[$i], rand(5, 20)]);
            }
        }
        $messages[] = "✅ Product variants seeded";
    } else {
        $messages[] = "ℹ️ Vendors/products already exist";
    }
} catch (PDOException $e) {
    $messages[] = "❌ Error seeding vendor/products: " . $e->getMessage();
}

// Seed sample user
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
        $stmt->execute(['John Doe', 'user@footcraze.com', '9876543211', password_hash('user123', PASSWORD_DEFAULT)]);
        $messages[] = "✅ Sample user created (user@footcraze.com / user123)";
    } else {
        $messages[] = "ℹ️ Users already exist";
    }
} catch (PDOException $e) {
    $messages[] = "❌ Error seeding user: " . $e->getMessage();
}

// Create upload directories
$dirs = [
    UPLOAD_PATH,
    PRODUCT_UPLOAD_PATH,
    VENDOR_UPLOAD_PATH,
    CATEGORY_UPLOAD_PATH,
    BANNER_UPLOAD_PATH,
    AVATAR_UPLOAD_PATH,
];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
        $messages[] = "✅ Created directory: " . basename($dir);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FOOTCRAZE - Installation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-gradient-to-br from-purple-900 via-indigo-900 to-blue-900 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white/10 backdrop-blur-xl border border-white/20 rounded-2xl p-8 max-w-2xl w-full">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-white mb-2">🛍️ FOOTCRAZE Installer</h1>
            <p class="text-purple-200">Database Setup & Initial Data</p>
        </div>
        
        <div class="space-y-2 mb-8 max-h-96 overflow-y-auto">
            <?php foreach ($messages as $msg): ?>
                <div class="flex items-center gap-2 text-white/90 text-sm bg-white/5 rounded-lg px-4 py-2">
                    <?= $msg ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-emerald-500/20 border border-emerald-400/30 rounded-xl p-4 mb-6">
            <h3 class="text-emerald-300 font-semibold mb-2">🎉 Installation Complete!</h3>
            <div class="text-emerald-200 text-sm space-y-1">
                <p><strong>Admin:</strong> admin@footcraze.com / admin123</p>
                <p><strong>Vendor:</strong> vendor@footcraze.com / vendor123</p>
                <p><strong>User:</strong> user@footcraze.com / user123</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="<?= BASE_URL ?>" class="flex-1 min-w-[140px] bg-purple-600 hover:bg-purple-700 text-white text-center py-3 rounded-xl font-medium transition-colors">
                🏠 Homepage
            </a>
            <a href="<?= BASE_URL ?>/admin/login.php" class="flex-1 min-w-[140px] bg-indigo-600 hover:bg-indigo-700 text-white text-center py-3 rounded-xl font-medium transition-colors">
                👨‍💼 Admin Panel
            </a>
            <a href="<?= BASE_URL ?>/vendor/login.php" class="flex-1 min-w-[140px] bg-blue-600 hover:bg-blue-700 text-white text-center py-3 rounded-xl font-medium transition-colors">
                🏪 Vendor Panel
            </a>
        </div>

        <p class="text-red-300 text-xs text-center mt-6">⚠️ Delete this file after installation for security.</p>
    </div>
</body>
</html>
