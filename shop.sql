-- shop.sql - E-Commerce Management System (Apna Bazaar) database, COMPLETE version.
-- For documentation / fresh install. The website also creates all of this by
-- itself from db.php on the first run, so importing is NOT needed to run it.
CREATE DATABASE IF NOT EXISTS ecommerce_shop;
USE ecommerce_shop;

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100), category VARCHAR(50), price DECIMAL(12,2),
  old_price DECIMAL(12,2) DEFAULT 0,
  image VARCHAR(255) DEFAULT '', stock INT,
  emoji VARCHAR(10), info VARCHAR(200) DEFAULT ''
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT, customer_name VARCHAR(100), rating INT, comment VARCHAR(300),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT, message VARCHAR(250), is_read INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) UNIQUE
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100), email VARCHAR(100) UNIQUE, password VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT DEFAULT 0,
  customer_name VARCHAR(100), phone VARCHAR(20), address VARCHAR(200),
  total DECIMAL(12,2), payment VARCHAR(30) DEFAULT 'Cash on Delivery',
  status VARCHAR(20) DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT, product_id INT, qty INT, price DECIMAL(12,2)
) DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO categories (name) VALUES
('Mobiles'), ('Electronics'), ('Clothes'), ('Shoes'), ('Accessories'), ('Sports');

INSERT INTO products (name, category, price, old_price, stock, emoji, info) VALUES
('Samsung Galaxy A15', 'Mobiles', 49999, 54999, 10, '📱', '6.5-inch display, 128 GB storage, long battery life.'),
('Wireless Headphones', 'Electronics', 3499, 4999, 25, '🎧', 'Bluetooth, soft ear cushions, 20 hours play time.'),
('Men''s T-Shirt', 'Clothes', 1299, 0, 40, '👕', 'Pure cotton, comfortable fit, sizes S to XL.'),
('Running Shoes', 'Shoes', 4999, 6499, 15, '👟', 'Lightweight, strong grip, good for daily running.'),
('Smart Watch', 'Electronics', 6499, 7999, 20, '⌚', 'Heart-rate sensor, notifications, water resistant.'),
('Laptop Bag', 'Accessories', 2499, 0, 30, '🎒', 'Padded pocket, fits laptops up to 15.6 inches.'),
('Cricket Bat', 'Sports', 3999, 4999, 12, '🏏', 'English willow, strong handle, ready to play.'),
('Water Bottle 1L', 'Accessories', 599, 799, 50, '🍶', 'Leak-proof, BPA-free, easy to carry.');

-- Review fixes: wishlist + notify-me tables (db.php creates them automatically too).
CREATE TABLE IF NOT EXISTS wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT, product_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wish (customer_id, product_id)
) DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS notify_me (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT, email VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

-- Round 2: settings table - the Flash Sale end time (key 'flash_end') is saved here.
CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(50) PRIMARY KEY, v VARCHAR(100)
) DEFAULT CHARSET=utf8mb4;
