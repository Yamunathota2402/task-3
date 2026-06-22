<?php

$host = "localhost";
$db_user = "root";
$db_pass = "";

// 1. Connect to MySQL without DB first
$conn = mysqli_connect($host, $db_user, $db_pass);
if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}

// 2. Create database if not exists
$db_query = "CREATE DATABASE IF NOT EXISTS ecommerce";
if (!mysqli_query($conn, $db_query)) {
    die("Database creation failed: " . mysqli_error($conn));
}

// 3. Select database
if (!mysqli_select_db($conn, "ecommerce")) {
    die("Database selection failed: " . mysqli_error($conn));
}

// 4. Create Tables
$users_table = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $users_table);

$products_table = "CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    category VARCHAR(100) DEFAULT 'General',
    image_url TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $products_table);

$orders_table = "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'Pending',
    shipping_address TEXT NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
mysqli_query($conn, $orders_table);

$order_items_table = "CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)";
mysqli_query($conn, $order_items_table);

// 5. Seed Mock Products if table is empty
$prod_check = mysqli_query($conn, "SELECT COUNT(*) as count FROM products");
$prod_count = mysqli_fetch_assoc($prod_check)['count'];

if ($prod_count == 0) {
    // Beautiful SVGs as Data URIs
    $svg_laptop = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23lapGrad)'/><path d='M80 70h240v130H80z' fill='%231e293b' rx='8'/><rect x='90' y='80' width='220' height='110' rx='4' fill='%230f172a'/><path d='M50 200h300l15 20H35z' fill='%23cbd5e1'/><path d='M170 200h60v6h-60z' fill='%2394a3b8'/><text x='110' y='140' fill='%23818cf8' font-family='sans-serif' font-weight='bold' font-size='22'>ZenBook Pro</text><defs><linearGradient id='lapGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%233b82f6'/><stop offset='1' stop-color='%231d4ed8'/></linearGradient></defs></svg>";

    $svg_headphones = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23headGrad)'/><circle cx='130' cy='160' r='35' fill='%231e293b'/><circle cx='270' cy='160' r='35' fill='%231e293b'/><path d='M130 160c0-60 140-60 140 0' stroke='%231e293b' stroke-width='16' stroke-linecap='round' fill='none'/><text x='110' y='245' fill='%23f472b6' font-family='sans-serif' font-weight='bold' font-size='22'>AeroSound</text><defs><linearGradient id='headGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%23ec4899'/><stop offset='1' stop-color='%23be185d'/></linearGradient></defs></svg>";

    $svg_wallet = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23walGrad)'/><rect x='100' y='80' width='200' height='130' rx='10' fill='%2378350f'/><path d='M100 120h200v90H100z' fill='%23451a03' rx='5'/><circle cx='260' cy='155' r='10' fill='%23f59e0b'/><text x='130' y='260' fill='%23fbbf24' font-family='sans-serif' font-weight='bold' font-size='22'>LuxWallet</text><defs><linearGradient id='walGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%23f59e0b'/><stop offset='1' stop-color='%23d97706'/></linearGradient></defs></svg>";

    $svg_chair = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23chairGrad)'/><path d='M150 70h100v90H150z' fill='%230f172a' rx='8'/><rect x='130' y='160' width='140' height='15' rx='5' fill='%23334155'/><path d='M195 175h10v60h-10z' fill='%2364748b'/><path d='M150 235h100M170 235l-15 25M230 235l15 25' stroke='%2364748b' stroke-width='8' stroke-linecap='round'/><text x='135' y='50' fill='%2334d399' font-family='sans-serif' font-weight='bold' font-size='22'>ErgoSeat</text><defs><linearGradient id='chairGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%2310b981'/><stop offset='1' stop-color='%23047857'/></linearGradient></defs></svg>";

    $svg_watch = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23watchGrad)'/><rect x='170' y='40' width='60' height='220' rx='10' fill='%231e293b'/><circle cx='200' cy='150' r='50' fill='%230f172a' stroke='%2338bdf8' stroke-width='6'/><path d='M175 150h15l10-15 10 30 10-20 15 5' stroke='%2322c55e' stroke-width='4' fill='none' stroke-linejoin='round'/><text x='130' y='275' fill='%2338bdf8' font-family='sans-serif' font-weight='bold' font-size='22'>FitBand Pro</text><defs><linearGradient id='watchGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%2306b6d4'/><stop offset='1' stop-color='%230891b2'/></linearGradient></defs></svg>";

    $sql_seed = "INSERT INTO products (name, description, price, stock, category, image_url) VALUES 
        ('ZenBook Pro 14', 'Ultra-sleek laptop with vibrant OLED display, high-speed RAM, and powerful processor built for creators.', 1299.99, 10, 'Electronics', '" . mysqli_real_escape_string($conn, $svg_laptop) . "'),
        ('AeroSound Headphones', 'Premium wireless over-ear headphones with active hybrid noise cancellation and up to 40 hours of battery life.', 299.99, 15, 'Electronics', '" . mysqli_real_escape_string($conn, $svg_headphones) . "'),
        ('LuxWallet Card Holder', 'Handcrafted minimalist wallet using premium top-grain leather, featuring multi-card RFID blocking protection.', 49.99, 50, 'Apparel', '" . mysqli_real_escape_string($conn, $svg_wallet) . "'),
        ('ErgoSeat Office Chair', 'Ergonomic high-back office chair with breathable mesh fabric, adjustable 3D armrests, and dynamic lumbar support.', 249.99, 8, 'Home & Living', '" . mysqli_real_escape_string($conn, $svg_chair) . "'),
        ('FitBand Pro Watch', 'IP68 waterproof smart fitness watch featuring real-time heart rate monitoring, built-in GPS tracker, and sleep quality score.', 199.99, 20, 'Electronics', '" . mysqli_real_escape_string($conn, $svg_watch) . "')";

    if (!mysqli_query($conn, $sql_seed)) {
        die("Seeding failed: " . mysqli_error($conn));
    }
}
?>