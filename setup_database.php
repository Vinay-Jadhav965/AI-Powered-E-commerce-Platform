<?php
// Database setup script using MySQLi
echo "<h1>AI-Ecommerce Database Setup</h1>";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'ai_ecommerce';

// Create connection
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<p>✅ Connected to MySQL server</p>";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS $database";
if ($conn->query($sql) === TRUE) {
    echo "<p>✅ Database '$database' created or already exists</p>";
} else {
    echo "<p>❌ Error creating database: " . $conn->error . "</p>";
}

// Select database
$conn->select_db($database);

// Create tables
$tables = [
    "CREATE TABLE IF NOT EXISTS users (
        user_id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL,
        user_type ENUM('customer', 'admin') DEFAULT 'customer'
    )",
    
    "CREATE TABLE IF NOT EXISTS categories (
        category_id INT AUTO_INCREMENT PRIMARY KEY,
        category_name VARCHAR(50) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS products (
        product_id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(200) NOT NULL,
        category_id INT,
        price DECIMAL(10,2) NOT NULL,
        description TEXT,
        image VARCHAR(255),
        stock_quantity INT DEFAULT 0,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS orders (
        order_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
        shipping_address TEXT,
        payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
        stripe_payment_id VARCHAR(255)
    )",
    
    "CREATE TABLE IF NOT EXISTS order_items (
        order_item_id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL
    )",
    
    "CREATE TABLE IF NOT EXISTS cart (
        cart_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_product (user_id, product_id)
    )",
    
    "CREATE TABLE IF NOT EXISTS browsing_history (
        history_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        product_id INT NOT NULL,
        viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        session_id VARCHAR(100)
    )",
    
    "CREATE TABLE IF NOT EXISTS product_views (
        view_id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        user_id INT,
        viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS product_reviews (
        review_id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        user_id INT NOT NULL,
        rating INT CHECK (rating >= 1 AND rating <= 5),
        review_text TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS wishlist (
        wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_product (user_id, product_id)
    )"
];

foreach ($tables as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<p>✅ Table created successfully</p>";
    } else {
        echo "<p>❌ Error creating table: " . $conn->error . "</p>";
    }
}

// Insert sample data
echo "<h2>Inserting Sample Data</h2>";

// Insert categories
$categories = [
    ['Electronics', 'Electronic devices and gadgets'],
    ['Clothing', 'Fashion and apparel'],
    ['Books', 'Books and educational materials'],
    ['Home & Garden', 'Home improvement and garden supplies'],
    ['Sports', 'Sports equipment and accessories']
];

foreach ($categories as $category) {
    $sql = "INSERT IGNORE INTO categories (category_name, description) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $category[0], $category[1]);
    $stmt->execute();
}
echo "<p>✅ Sample categories inserted</p>";

// Insert products
$products = [
    ['Laptop Pro 15"', 1, 999.99, 'High-performance laptop with 16GB RAM and 512GB SSD', 50],
    ['Wireless Mouse', 1, 29.99, 'Ergonomic wireless mouse with long battery life', 200],
    ['Smartphone X', 1, 699.99, 'Latest smartphone with advanced camera system', 100],
    ['Cotton T-Shirt', 2, 19.99, 'Comfortable 100% cotton t-shirt', 150],
    ['Jeans Classic', 2, 49.99, 'Classic fit denim jeans', 80],
    ['Programming Book', 3, 39.99, 'Learn programming from scratch', 75],
    ['Garden Tools Set', 4, 89.99, 'Complete garden tools set for beginners', 30],
    ['Yoga Mat', 5, 24.99, 'Non-slip yoga mat for all exercise types', 120]
];

foreach ($products as $product) {
    $sql = "INSERT IGNORE INTO products (name, category_id, price, description, stock_quantity) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sidis', $product[0], $product[1], $product[2], $product[3], $product[4]);
    $stmt->execute();
}
echo "<p>✅ Sample products inserted</p>";

// Insert admin user
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$sql = "INSERT IGNORE INTO users (name, email, password, user_type) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ssss', $name, $email, $admin_password, $user_type);
$name = 'Admin';
$email = 'admin@ecommerce.com';
$user_type = 'admin';
$stmt->execute();
echo "<p>✅ Admin user created (admin@ecommerce.com / admin123)</p>";

// Insert sample customer user
$customer_password = password_hash('customer123', PASSWORD_DEFAULT);
$name = 'John Doe';
$email = 'john@example.com';
$user_type = 'customer';
$stmt->bind_param('ssss', $name, $email, $customer_password, $user_type);
$stmt->execute();
echo "<p>✅ Sample customer created (john@example.com / customer123)</p>";

$conn->close();

echo "<h2>🎉 Database Setup Complete!</h2>";
echo "<p><a href='index_mysqli.php'>Go to AI-Ecommerce Platform</a></p>";
echo "<p><strong>Login Credentials:</strong></p>";
echo "<ul>";
echo "<li>Admin: admin@ecommerce.com / admin123</li>";
echo "<li>Customer: john@example.com / customer123</li>";
echo "</ul>";
?>
