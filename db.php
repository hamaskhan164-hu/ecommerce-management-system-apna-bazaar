<?php
// db.php - connects to MySQL and creates the database + tables if they are missing.
// XAMPP MySQL on this laptop runs on port 3307 (3306 is used by the old MySQL Server).
// No import is needed: this file makes everything by itself on the first run.
$conn = mysqli_connect("localhost", "root", "", "", 3307);
if (!$conn) { die("Database connection failed: " . mysqli_connect_error()); }
mysqli_set_charset($conn, "utf8mb4");
mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS ecommerce_shop");
mysqli_select_db($conn, "ecommerce_shop");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100), category VARCHAR(50), price DECIMAL(12,2), stock INT, emoji VARCHAR(10)
) DEFAULT CHARSET=utf8mb4");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(100), phone VARCHAR(20), address VARCHAR(200),
  total DECIMAL(12,2), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT, product_id INT, qty INT, price DECIMAL(12,2)
) DEFAULT CHARSET=utf8mb4");
// Step 3 - customers table: one row per registered customer. The password is stored hashed, never as plain text.
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100), email VARCHAR(100) UNIQUE, password VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4");
// Security update: login lockout counts wrong tries per customer, and
// password_resets holds the one-time reset links sent by email.
mysqli_query($conn, "ALTER TABLE customers ADD COLUMN IF NOT EXISTS failed_attempts INT DEFAULT 0");
mysqli_query($conn, "ALTER TABLE customers ADD COLUMN IF NOT EXISTS locked_until DATETIME DEFAULT NULL");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(100), token VARCHAR(64), expires_at DATETIME, used INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4");

// Complete-system additions: products get a short info line; orders get the
// customer link, the payment method and the order status; categories get
// their own table. ADD COLUMN IF NOT EXISTS makes this safe to run every time.
mysqli_query($conn, "ALTER TABLE products ADD COLUMN IF NOT EXISTS info VARCHAR(200) DEFAULT ''");
mysqli_query($conn, "ALTER TABLE orders ADD COLUMN IF NOT EXISTS customer_id INT DEFAULT 0");
mysqli_query($conn, "ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment VARCHAR(30) DEFAULT 'Cash on Delivery'");
mysqli_query($conn, "ALTER TABLE orders ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Pending'");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) UNIQUE
) DEFAULT CHARSET=utf8mb4");
$stmtC = mysqli_prepare($conn, "INSERT IGNORE INTO categories (name) VALUES (?)");
foreach (array("Mobiles", "Electronics", "Clothes", "Shoes", "Accessories", "Sports") as $cn) {
  mysqli_stmt_bind_param($stmtC, "s", $cn);
  mysqli_stmt_execute($stmtC);
}

// Daraz-style update: products get an old (before-sale) price for the sale
// badge, and a reviews table holds the star ratings customers give a product.
mysqli_query($conn, "ALTER TABLE products ADD COLUMN IF NOT EXISTS old_price DECIMAL(12,2) DEFAULT 0");
// Real photos: products can carry a photo file name (the photo itself lives in
// the images folder). Empty image = the emoji shows instead, as before.
mysqli_query($conn, "ALTER TABLE products ADD COLUMN IF NOT EXISTS image VARCHAR(255) DEFAULT ''");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT, customer_name VARCHAR(100), rating INT, comment VARCHAR(300),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4");
// Notifications: when the admin changes an order's status, the customer gets
// a message here (shown in the shop, with an unread count in the header).
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT, message VARCHAR(250), is_read INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4");
// Review fixes: wishlist (products a customer saves for later) and notify_me
// (a customer asks to be emailed when an out-of-stock product comes back).
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT, product_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wish (customer_id, product_id)
) DEFAULT CHARSET=utf8mb4");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notify_me (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT, email VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4");
// Settings: small key/value table. The Flash Sale end time is saved here
// (review fix), so the countdown comes from the database, not only JavaScript.
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(50) PRIMARY KEY, v VARCHAR(100)
) DEFAULT CHARSET=utf8mb4");

// Seed the sample products once, only when the products table is empty.
$check = mysqli_query($conn, "SELECT COUNT(*) AS c FROM products");
$row = mysqli_fetch_assoc($check);
if ($row["c"] == 0) {
  $seed = array(
    array("Samsung Galaxy A15", "Mobiles", 49999, 54999, 10, "📱", "6.5-inch display, 128 GB storage, long battery life."),
    array("Wireless Headphones", "Electronics", 3499, 4999, 25, "🎧", "Bluetooth, soft ear cushions, 20 hours play time."),
    array("Men's T-Shirt", "Clothes", 1299, 0, 40, "👕", "Pure cotton, comfortable fit, sizes S to XL."),
    array("Running Shoes", "Shoes", 4999, 6499, 15, "👟", "Lightweight, strong grip, good for daily running."),
    array("Smart Watch", "Electronics", 6499, 7999, 20, "⌚", "Heart-rate sensor, notifications, water resistant."),
    array("Laptop Bag", "Accessories", 2499, 0, 30, "🎒", "Padded pocket, fits laptops up to 15.6 inches."),
    array("Cricket Bat", "Sports", 3999, 4999, 12, "🏏", "English willow, strong handle, ready to play."),
    array("Water Bottle 1L", "Accessories", 599, 799, 50, "🍶", "Leak-proof, BPA-free, easy to carry.")
  );
  $stmt = mysqli_prepare($conn, "INSERT INTO products (name, category, price, old_price, stock, emoji, info) VALUES (?, ?, ?, ?, ?, ?, ?)");
  foreach ($seed as $p) {
    mysqli_stmt_bind_param($stmt, "ssddiss", $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6]);
    mysqli_stmt_execute($stmt);
  }
}

// Fill the info lines for sample products that were seeded before info existed.
$infos = array(
  "Samsung Galaxy A15" => "6.5-inch display, 128 GB storage, long battery life.",
  "Wireless Headphones" => "Bluetooth, soft ear cushions, 20 hours play time.",
  "Men's T-Shirt" => "Pure cotton, comfortable fit, sizes S to XL.",
  "Running Shoes" => "Lightweight, strong grip, good for daily running.",
  "Smart Watch" => "Heart-rate sensor, notifications, water resistant.",
  "Laptop Bag" => "Padded pocket, fits laptops up to 15.6 inches.",
  "Cricket Bat" => "English willow, strong handle, ready to play.",
  "Water Bottle 1L" => "Leak-proof, BPA-free, easy to carry."
);
$stmtI = mysqli_prepare($conn, "UPDATE products SET info = ? WHERE name = ? AND (info IS NULL OR info = '')");
foreach ($infos as $n => $t) {
  mysqli_stmt_bind_param($stmtI, "ss", $t, $n);
  mysqli_stmt_execute($stmtI);
}

// Fill the sale (old) prices for sample products that do not have one yet,
// so the Flash Sale section is alive on existing installs too.
$olds = array(
  "Samsung Galaxy A15" => 54999,
  "Wireless Headphones" => 4999,
  "Running Shoes" => 6499,
  "Smart Watch" => 7999,
  "Cricket Bat" => 4999,
  "Water Bottle 1L" => 799
);
$stmtO = mysqli_prepare($conn, "UPDATE products SET old_price = ? WHERE name = ? AND (old_price IS NULL OR old_price = 0)");
foreach ($olds as $n => $op) {
  mysqli_stmt_bind_param($stmtO, "ds", $op, $n);
  mysqli_stmt_execute($stmtO);
}

// Give the sample products their real photos (files in the images folder),
// only where a product has no photo yet - an admin change is never overwritten.
$images = array(
  "Samsung Galaxy A15" => "phone.jpg",
  "Wireless Headphones" => "headphones.jpg",
  "Men's T-Shirt" => "tshirt.jpg",
  "Running Shoes" => "shoes.jpg",
  "Smart Watch" => "watch.jpg",
  "Laptop Bag" => "bag.jpg",
  "Cricket Bat" => "bat.jpg",
  "Water Bottle 1L" => "bottle.jpg"
);
$stmtP2 = mysqli_prepare($conn, "UPDATE products SET image = ? WHERE name = ? AND (image IS NULL OR image = '')");
foreach ($images as $n => $f) {
  mysqli_stmt_bind_param($stmtP2, "ss", $f, $n);
  mysqli_stmt_execute($stmtP2);
}

// Seed a few sample reviews once, only when the reviews table is empty,
// so the star ratings show on the cards like they do on Daraz.
$rc = mysqli_query($conn, "SELECT COUNT(*) AS c FROM reviews");
$rrow = mysqli_fetch_assoc($rc);
if ($rrow["c"] == 0) {
  $sampleReviews = array(
    array("Samsung Galaxy A15", "Ali Raza", 5, "Very good mobile, battery lasts two days."),
    array("Samsung Galaxy A15", "Fatima Noor", 4, "Good mobile for this price."),
    array("Wireless Headphones", "Usman Tariq", 5, "Clear sound, very comfortable."),
    array("Running Shoes", "Bilal Ahmed", 4, "Light and strong, good for daily running."),
    array("Smart Watch", "Ayesha Khan", 5, "Nice watch, battery is great.")
  );
  $stmtR = mysqli_prepare($conn, "INSERT INTO reviews (product_id, customer_name, rating, comment) VALUES (?, ?, ?, ?)");
  foreach ($sampleReviews as $sr) {
    $pr = mysqli_query($conn, "SELECT id FROM products WHERE name = '" . mysqli_real_escape_string($conn, $sr[0]) . "'");
    $prow = mysqli_fetch_assoc($pr);
    if ($prow) {
      mysqli_stmt_bind_param($stmtR, "isis", $prow["id"], $sr[1], $sr[2], $sr[3]);
      mysqli_stmt_execute($stmtR);
    }
  }
}

// Daily jobs - the shop does these BY ITSELF, once a day, the first time any
// page opens on a new day. No button, no work for anyone:
// 1. yesterday's sales summary (how many orders, how much money) is made
// 2. the low-stock list (stock 1 to 5) is added to that summary
// The summary is saved in settings ('daily_report') and the admin panel shows
// it at the top. 'last_daily_run' remembers the day it last ran, so it can
// never run twice in one day.
$today = date("Y-m-d");
$lr = mysqli_query($conn, "SELECT v FROM settings WHERE k = 'last_daily_run'");
$lrow = mysqli_fetch_assoc($lr);
if (!$lrow || $lrow["v"] != $today) {
  $ys = mysqli_query($conn, "SELECT COUNT(*) AS c, COALESCE(SUM(total),0) AS s FROM orders WHERE DATE(created_at) = CURDATE() - INTERVAL 1 DAY AND status != 'Cancelled'");
  $y = mysqli_fetch_assoc($ys);
  $ls = mysqli_query($conn, "SELECT name, stock FROM products WHERE stock BETWEEN 1 AND 5 ORDER BY stock ASC");
  $low = array();
  while ($l = mysqli_fetch_assoc($ls)) { $low[] = $l["name"] . " (only " . $l["stock"] . " left)"; }
  $report = "Yesterday: " . $y["c"] . " orders, Rs " . number_format($y["s"]) . " sales.";
  $report .= $low ? " Low stock: " . implode(", ", $low) . "." : " No low-stock products.";
  $stmtD = mysqli_prepare($conn, "INSERT INTO settings (k, v) VALUES ('daily_report', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
  mysqli_stmt_bind_param($stmtD, "s", $report);
  mysqli_stmt_execute($stmtD);
  mysqli_query($conn, "INSERT INTO settings (k, v) VALUES ('last_daily_run', '" . $today . "') ON DUPLICATE KEY UPDATE v = '" . $today . "'");
}
?>
