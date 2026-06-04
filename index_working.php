<?php
// Clean working version - no database dependencies
session_start();

// Sample data directly in the file
$categories = [
    ['category_id' => 1, 'category_name' => 'Electronics', 'description' => 'Electronic devices and gadgets'],
    ['category_id' => 2, 'category_name' => 'Clothing', 'description' => 'Fashion and apparel'],
    ['category_id' => 3, 'category_name' => 'Books', 'description' => 'Books and educational materials'],
    ['category_id' => 4, 'category_name' => 'Home & Garden', 'description' => 'Home improvement and garden supplies'],
    ['category_id' => 5, 'category_name' => 'Sports', 'description' => 'Sports equipment and accessories']
];

$products = [
    ['product_id' => 1, 'name' => 'Laptop Pro 15"', 'category_id' => 1, 'price' => 999.99, 'description' => 'High-performance laptop with 16GB RAM and 512GB SSD', 'stock_quantity' => 50],
    ['product_id' => 2, 'name' => 'Wireless Mouse', 'category_id' => 1, 'price' => 29.99, 'description' => 'Ergonomic wireless mouse with long battery life', 'stock_quantity' => 200],
    ['product_id' => 3, 'name' => 'Smartphone X', 'category_id' => 1, 'price' => 699.99, 'description' => 'Latest smartphone with advanced camera system', 'stock_quantity' => 100],
    ['product_id' => 4, 'name' => 'Cotton T-Shirt', 'category_id' => 2, 'price' => 19.99, 'description' => 'Comfortable 100% cotton t-shirt', 'stock_quantity' => 150],
    ['product_id' => 5, 'name' => 'Jeans Classic', 'category_id' => 2, 'price' => 49.99, 'description' => 'Classic fit denim jeans', 'stock_quantity' => 80],
    ['product_id' => 6, 'name' => 'Programming Book', 'category_id' => 3, 'price' => 39.99, 'description' => 'Learn programming from scratch', 'stock_quantity' => 75],
    ['product_id' => 7, 'name' => 'Garden Tools Set', 'category_id' => 4, 'price' => 89.99, 'description' => 'Complete garden tools set for beginners', 'stock_quantity' => 30],
    ['product_id' => 8, 'name' => 'Yoga Mat', 'category_id' => 5, 'price' => 24.99, 'description' => 'Non-slip yoga mat for all exercise types', 'stock_quantity' => 120]
];

// Helper functions
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function formatPrice($price) {
    return '$' . number_format($price, 2);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Simple demo login
    if ($email === 'admin@ecommerce.com' && $password === 'admin123') {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Admin';
        $_SESSION['user_email'] = $email;
        $_SESSION['user_type'] = 'admin';
    } elseif ($email === 'john@example.com' && $password === 'customer123') {
        $_SESSION['user_id'] = 2;
        $_SESSION['user_name'] = 'John Doe';
        $_SESSION['user_email'] = $email;
        $_SESSION['user_type'] = 'customer';
    }
    
    // Redirect to prevent form resubmission
    header('Location: index_working.php');
    exit();
}

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: index_working.php');
    exit();
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    if (isLoggedIn()) {
        $product_id = (int)$_POST['product_id'];
        $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + 1;
    }
    header('Location: index_working.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI-Powered E-commerce Platform</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <div class="header-top">
            <div class="container">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span>Welcome to AI-Powered E-commerce!</span>
                    <div>
                        <?php if (isLoggedIn()): ?>
                            <span>Welcome, <?php echo sanitize($_SESSION['user_name']); ?>!</span>
                            <?php if ($_SESSION['user_type'] === 'admin'): ?>
                                <a href="#" style="color: white; margin-left: 15px;">Admin Panel</a>
                            <?php endif; ?>
                            <a href="?action=logout" style="color: white; margin-left: 15px;">Logout</a>
                        <?php else: ?>
                            <a href="#login" style="color: white;">Login</a>
                            <a href="#register" style="color: white; margin-left: 15px;">Register</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="header-bottom">
            <div class="container">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <a href="index_working.php" class="logo">🛍️ AI-Ecommerce</a>
                    
                    <form class="search-bar" method="GET" action="index_working.php">
                        <input type="text" name="q" placeholder="Search products..." value="<?php echo isset($_GET['q']) ? sanitize($_GET['q']) : ''; ?>">
                        <button type="submit">Search</button>
                    </form>
                    
                    <nav class="nav-links">
                        <a href="index_working.php">Home</a>
                        <a href="#products">Products</a>
                        <a href="#categories">Categories</a>
                        <a href="#cart" class="cart-icon">
                            🛒 Cart
                            <?php if (isLoggedIn() && !empty($_SESSION['cart'])): ?>
                                <span class="cart-count"><?php echo count($_SESSION['cart']); ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if (isLoggedIn()): ?>
                            <a href="#orders">My Orders</a>
                            <a href="#profile">Profile</a>
                        <?php endif; ?>
                    </nav>
                </div>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <!-- Hero Section -->
            <section class="hero">
                <h1>Welcome to AI-Powered Shopping</h1>
                <p>Discover products personalized just for you with our intelligent recommendation system</p>
                <a href="#products" class="btn">Start Shopping</a>
            </section>

            <!-- Categories Section -->
            <section class="categories-section" id="categories">
                <h2 style="text-align: center; margin-bottom: 30px; color: #2c3e50;">Shop by Category</h2>
                <div class="categories">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-card">
                            <h3><?php echo sanitize($category['category_name']); ?></h3>
                            <p><?php echo sanitize($category['description']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Products Section -->
            <section class="featured-products" id="products">
                <h2 style="text-align: center; margin-bottom: 30px; color: #2c3e50;">Featured Products</h2>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <img src="https://via.placeholder.com/280x200?text=<?php echo urlencode($product['name']); ?>" alt="<?php echo sanitize($product['name']); ?>" class="product-image">
                            <div class="product-info">
                                <h3 class="product-title"><?php echo sanitize($product['name']); ?></h3>
                                <p class="product-description"><?php echo sanitize(substr($product['description'], 0, 100)) . '...'; ?></p>
                                <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                                <div class="product-actions">
                                    <a href="#" class="btn" onclick="showProductDetails(<?php echo $product['product_id']; ?>)">View Details</a>
                                    <?php if (isLoggedIn()): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="add_to_cart">
                                            <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                            <button type="submit" class="btn btn-secondary">Add to Cart</button>
                                        </form>
                                    <?php else: ?>
                                        <a href="#login" class="btn btn-secondary">Login to Buy</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- AI Recommendations Section -->
            <?php if (isLoggedIn()): ?>
            <section class="recommendations" id="ai-recommendations">
                <h2>🤖 AI Recommendations For You</h2>
                <p style="color: #666; margin-bottom: 20px;">Based on your browsing history and preferences</p>
                <div class="products-grid">
                    <?php 
                    // Simple recommendation: show random products
                    $recommended = array_slice($products, 0, 3);
                    shuffle($recommended);
                    foreach ($recommended as $product): 
                    ?>
                        <div class="product-card">
                            <img src="https://via.placeholder.com/280x200?text=Recommended" alt="<?php echo sanitize($product['name']); ?>" class="product-image">
                            <div class="product-info">
                                <h3 class="product-title"><?php echo sanitize($product['name']); ?></h3>
                                <p class="product-description"><?php echo sanitize(substr($product['description'], 0, 100)) . '...'; ?></p>
                                <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                                <div class="product-actions">
                                    <a href="#" class="btn">View Details</a>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="add_to_cart">
                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                        <button type="submit" class="btn btn-secondary">Add to Cart</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Login Section -->
            <?php if (!isLoggedIn()): ?>
            <section id="login" style="background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin: 40px 0;">
                <h2 style="text-align: center; margin-bottom: 30px;">Login to Your Account</h2>
                <form method="POST" style="max-width: 400px; margin: 0 auto;">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn" style="width: 100%;">Login</button>
                </form>
                <div style="text-align: center; margin-top: 20px;">
                    <p><strong>Demo Accounts:</strong></p>
                    <p>Admin: admin@ecommerce.com / admin123</p>
                    <p>Customer: john@example.com / customer123</p>
                </div>
            </section>
            <?php endif; ?>

            <!-- Features Section -->
            <section style="background: white; padding: 60px 0; margin-top: 40px;">
                <div class="container">
                    <h2 style="text-align: center; margin-bottom: 40px; color: #2c3e50;">Why Choose AI-Ecommerce?</h2>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
                        <div style="text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 15px;">🤖</div>
                            <h3>AI-Powered Recommendations</h3>
                            <p>Get personalized product suggestions based on your preferences and browsing history.</p>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 15px;">🔒</div>
                            <h3>Secure Shopping</h3>
                            <p>Shop with confidence using secure payment processing and data protection.</p>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 15px;">🚚</div>
                            <h3>Fast Delivery</h3>
                            <p>Quick and reliable shipping with real-time order tracking and updates.</p>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 15px;">💬</div>
                            <h3>24/7 Support</h3>
                            <p>Our customer service team is always here to help with any questions or concerns.</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Us</h3>
                    <p>AI-Powered E-commerce Platform providing personalized shopping experiences with intelligent product recommendations.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index_working.php">Home</a></li>
                        <li><a href="#products">Products</a></li>
                        <li><a href="#categories">Categories</a></li>
                        <li><a href="#about">About Us</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Customer Service</h3>
                    <ul>
                        <li><a href="#help">Help Center</a></li>
                        <li><a href="#shipping">Shipping Info</a></li>
                        <li><a href="#returns">Returns</a></li>
                        <li><a href="#privacy">Privacy Policy</a></li>
                        <li><a href="#terms">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Us</h3>
                    <ul>
                        <li>📧 support@ai-ecommerce.com</li>
                        <li>📞 1-800-AI-SHOP</li>
                        <li>📍 123 Tech Street, Silicon Valley, CA 94000</li>
                    </ul>
                    <div style="margin-top: 15px;">
                        <a href="#" style="color: #bdc3c7; margin-right: 10px;">📘 Facebook</a>
                        <a href="#" style="color: #bdc3c7; margin-right: 10px;">🐦 Twitter</a>
                        <a href="#" style="color: #bdc3c7; margin-right: 10px;">📷 Instagram</a>
                        <a href="#" style="color: #bdc3c7;">💼 LinkedIn</a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> AI-Powered E-commerce Platform. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        function showProductDetails(productId) {
            alert('Product details for product ID: ' + productId + '\n\nThis would show a detailed product page with reviews, specifications, and more!');
        }
    </script>
</body>
</html>
