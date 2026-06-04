<?php
$page_title = 'Home - AI-Powered E-commerce';
require_once 'includes/header_mysqli.php';

// Get database connection
$conn = getDB();

// Get featured products
$featured_products = [];
try {
    $sql = "
        SELECT p.*, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.is_active = 1 AND p.stock_quantity > 0 
        ORDER BY p.created_at DESC 
        LIMIT 8
    ";
    $stmt = mysqli_prepare_execute($conn, $sql);
    $featured_products = mysqli_fetch_all_assoc($stmt);
} catch(Exception $e) {
    $featured_products = [];
}

// Get categories
$categories = [];
try {
    $sql = "SELECT * FROM categories ORDER BY category_name";
    $stmt = mysqli_prepare_execute($conn, $sql);
    $categories = mysqli_fetch_all_assoc($stmt);
} catch(Exception $e) {
    $categories = [];
}

// Get popular products (most viewed)
$popular_products = [];
try {
    $sql = "
        SELECT p.*, c.category_name, COUNT(pv.view_id) as view_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN product_views pv ON p.product_id = pv.product_id
        WHERE p.is_active = 1 AND p.stock_quantity > 0
        GROUP BY p.product_id
        ORDER BY view_count DESC, p.created_at DESC
        LIMIT 4
    ";
    $stmt = mysqli_prepare_execute($conn, $sql);
    $popular_products = mysqli_fetch_all_assoc($stmt);
} catch(Exception $e) {
    $popular_products = [];
}

// Track page view for AI recommendations
if (isLoggedIn()) {
    $user_id = getCurrentUserId();
    try {
        $sql = "INSERT INTO product_views (product_id, user_id) VALUES (NULL, ?)";
        $stmt = mysqli_prepare_execute($conn, $sql, [$user_id]);
    } catch(Exception $e) {
        // Ignore tracking errors
    }
}
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <h1>Welcome to AI-Powered Shopping</h1>
        <p>Discover products personalized just for you with our intelligent recommendation system</p>
        <a href="products.php" class="btn">Start Shopping</a>
    </div>
</section>

<!-- Categories Section -->
<section class="categories-section">
    <h2 style="text-align: center; margin-bottom: 30px; color: #2c3e50;">Shop by Category</h2>
    <div class="categories">
        <?php foreach ($categories as $category): ?>
            <div class="category-card" onclick="window.location.href='products.php?category=<?php echo $category['category_id']; ?>'">
                <h3><?php echo Security::sanitize($category['category_name']); ?></h3>
                <p><?php echo Security::sanitize($category['description'] ?? 'Explore our collection'); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Featured Products -->
<section class="featured-products">
    <h2 style="text-align: center; margin-bottom: 30px; color: #2c3e50;">Featured Products</h2>
    <div class="products-grid">
        <?php if (empty($featured_products)): ?>
            <p style="text-align: center; grid-column: 1/-1;">No products available at the moment.</p>
        <?php else: ?>
            <?php foreach ($featured_products as $product): ?>
                <div class="product-card">
                    <?php if ($product['image']): ?>
                        <img src="images/<?php echo Security::sanitize($product['image']); ?>" alt="<?php echo Security::sanitize($product['name']); ?>" class="product-image">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/280x200?text=Product" alt="<?php echo Security::sanitize($product['name']); ?>" class="product-image">
                    <?php endif; ?>
                    <div class="product-info">
                        <h3 class="product-title"><?php echo Security::sanitize($product['name']); ?></h3>
                        <p class="product-description"><?php echo Security::sanitize(substr($product['description'], 0, 100)) . '...'; ?></p>
                        <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                        <div class="product-actions">
                            <a href="products/product_details.php?id=<?php echo $product['product_id']; ?>" class="btn">View Details</a>
                            <?php if (isLoggedIn()): ?>
                                <button class="btn btn-secondary" onclick="addToCart(<?php echo $product['product_id']; ?>)">Add to Cart</button>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-secondary">Login to Buy</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- AI Recommendations Section -->
<?php if (isLoggedIn()): ?>
<section class="recommendations" id="ai-recommendations">
    <h2>🤖 AI Recommendations For You</h2>
    <p style="color: #666; margin-bottom: 20px;">Based on your browsing history and preferences</p>
    <div id="recommendations-container" class="products-grid">
        <div class="spinner"></div>
    </div>
</section>

<script>
// Load AI recommendations when page loads
document.addEventListener('DOMContentLoaded', function() {
    loadRecommendations();
});
</script>
<?php endif; ?>

<!-- Popular Products -->
<section class="popular-products">
    <h2 style="text-align: center; margin-bottom: 30px; color: #2c3e50;">🔥 Trending Products</h2>
    <div class="products-grid">
        <?php if (empty($popular_products)): ?>
            <p style="text-align: center; grid-column: 1/-1;">No trending products available.</p>
        <?php else: ?>
            <?php foreach ($popular_products as $product): ?>
                <div class="product-card">
                    <?php if ($product['image']): ?>
                        <img src="images/<?php echo Security::sanitize($product['image']); ?>" alt="<?php echo Security::sanitize($product['name']); ?>" class="product-image">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/280x200?text=Popular" alt="<?php echo Security::sanitize($product['name']); ?>" class="product-image">
                    <?php endif; ?>
                    <div class="product-info">
                        <h3 class="product-title"><?php echo Security::sanitize($product['name']); ?></h3>
                        <p class="product-description"><?php echo Security::sanitize(substr($product['description'], 0, 100)) . '...'; ?></p>
                        <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                        <div class="product-actions">
                            <a href="products/product_details.php?id=<?php echo $product['product_id']; ?>" class="btn">View Details</a>
                            <?php if (isLoggedIn()): ?>
                                <button class="btn btn-secondary" onclick="addToCart(<?php echo $product['product_id']; ?>)">Add to Cart</button>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-secondary">Login to Buy</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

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

<?php require_once 'includes/footer.php'; ?>
