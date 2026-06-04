<?php
$page_title = 'Product Details - AI-Powered E-commerce';
require_once '../includes/header.php';

// Get product ID from URL
$product_id = (int)($_GET['id'] ?? 0);

if ($product_id <= 0) {
    header('Location: ../index.php');
    exit();
}

// Get product details
try {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT p.*, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.product_id = ? AND p.is_active = 1
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header('Location: ../index.php');
        exit();
    }
    
    // Track product view for AI recommendations
    if (isLoggedIn()) {
        $user_id = getCurrentUserId();
        $stmt = $db->prepare("INSERT INTO browsing_history (user_id, product_id, viewed_at) VALUES (?, ?, CURRENT_TIMESTAMP)");
        $stmt->execute([$user_id, $product_id]);
        
        $stmt = $db->prepare("INSERT INTO product_views (product_id, user_id, viewed_at) VALUES (?, ?, CURRENT_TIMESTAMP)");
        $stmt->execute([$product_id, $user_id]);
    }
    
    // Get related products
    $stmt = $db->prepare("
        SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1 
        AND p.stock_quantity > 0
        AND p.product_id != ?
        AND (p.category_id = ? OR ABS(p.price - ?) < ?)
        ORDER BY 
            CASE WHEN p.category_id = ? THEN 1 ELSE 2 END,
            ABS(p.price - ?) ASC,
            RAND()
        LIMIT 4
    ");
    $stmt->execute([$product_id, $product['category_id'], $product['price'], $product['price'] * 0.3, $product['category_id'], $product['price']]);
    $related_products = $stmt->fetchAll();
    
    // Get product reviews
    $stmt = $db->prepare("
        SELECT pr.*, u.name 
        FROM product_reviews pr 
        LEFT JOIN users u ON pr.user_id = u.user_id 
        WHERE pr.product_id = ? 
        ORDER BY pr.created_at DESC
    ");
    $stmt->execute([$product_id]);
    $reviews = $stmt->fetchAll();
    
    // Get average rating
    $stmt = $db->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM product_reviews WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $rating_stats = $stmt->fetch();
    
} catch(PDOException $e) {
    echo "<div class='alert alert-error'>Error loading product details.</div>";
    require_once '../includes/footer.php';
    exit();
}
?>

<!-- Product Details Section -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 40px;">
    <div>
        <?php if ($product['image']): ?>
            <img src="../images/<?php echo Security::sanitize($product['image']); ?>" 
                 alt="<?php echo Security::sanitize($product['name']); ?>" 
                 style="width: 100%; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <?php else: ?>
            <img src="https://via.placeholder.com/600x400?text=Product+Image" 
                 alt="<?php echo Security::sanitize($product['name']); ?>" 
                 style="width: 100%; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <?php endif; ?>
    </div>
    
    <div>
        <h1 style="font-size: 32px; margin-bottom: 10px; color: #2c3e50;"><?php echo Security::sanitize($product['name']); ?></h1>
        
        <div style="margin-bottom: 20px;">
            <span class="product-category" style="color: #7f8c8d;">
                Category: <?php echo Security::sanitize($product['category_name']); ?>
            </span>
            
            <?php if ($rating_stats['review_count'] > 0): ?>
                <div style="margin-top: 10px;">
                    <?php
                    $avg_rating = round($rating_stats['avg_rating'], 1);
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= $avg_rating ? '⭐' : '☆';
                    }
                    ?>
                    <span style="margin-left: 10px; color: #666;">
                        <?php echo $avg_rating; ?> (<?php echo $rating_stats['review_count']; ?> reviews)
                    </span>
                </div>
            <?php endif; ?>
        </div>
        
        <div style="font-size: 36px; font-weight: bold; color: #3498db; margin-bottom: 20px;">
            <?php echo formatPrice($product['price']); ?>
        </div>
        
        <div style="margin-bottom: 20px;">
            <span style="color: <?php echo $product['stock_quantity'] > 10 ? '#27ae60' : '#e74c3c'; ?>;">
                <?php if ($product['stock_quantity'] > 10): ?>
                    ✅ In Stock (<?php echo $product['stock_quantity']; ?> available)
                <?php elseif ($product['stock_quantity'] > 0): ?>
                    ⚠️ Only <?php echo $product['stock_quantity']; ?> left in stock!
                <?php else: ?>
                    ❌ Out of Stock
                <?php endif; ?>
            </span>
        </div>
        
        <div style="margin-bottom: 30px;">
            <h3 style="margin-bottom: 10px;">Description</h3>
            <p style="line-height: 1.6; color: #555;">
                <?php echo nl2br(Security::sanitize($product['description'])); ?>
            </p>
        </div>
        
        <?php if ($product['stock_quantity'] > 0): ?>
            <form id="add-to-cart-form" style="margin-bottom: 30px;">
                <div style="display: flex; gap: 15px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <label for="quantity" style="font-weight: bold;">Quantity:</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" 
                               style="width: 80px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    </div>
                    
                    <?php if (isLoggedIn()): ?>
                        <button type="submit" class="btn" style="font-size: 18px; padding: 12px 30px;">
                            🛒 Add to Cart
                        </button>
                    <?php else: ?>
                        <a href="../login.php" class="btn" style="font-size: 18px; padding: 12px 30px;">
                            Login to Purchase
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
        
        <div style="padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h4 style="margin-bottom: 10px;">🚚 Shipping & Returns</h4>
            <ul style="list-style: none; padding: 0;">
                <li>✓ Free shipping on orders over $50</li>
                <li>✓ 30-day return policy</li>
                <li>✓ Secure payment processing</li>
                <li>✓ 24/7 customer support</li>
            </ul>
        </div>
    </div>
</div>

<!-- Related Products Section -->
<?php if (!empty($related_products)): ?>
<section style="margin-bottom: 40px;">
    <h2 style="margin-bottom: 30px; color: #2c3e50;">Related Products</h2>
    <div class="products-grid">
        <?php foreach ($related_products as $related): ?>
            <div class="product-card">
                <?php if ($related['image']): ?>
                    <img src="../images/<?php echo Security::sanitize($related['image']); ?>" 
                         alt="<?php echo Security::sanitize($related['name']); ?>" class="product-image">
                <?php else: ?>
                    <img src="https://via.placeholder.com/280x200?text=Product" 
                         alt="<?php echo Security::sanitize($related['name']); ?>" class="product-image">
                <?php endif; ?>
                <div class="product-info">
                    <h3 class="product-title"><?php echo Security::sanitize($related['name']); ?></h3>
                    <p class="product-description"><?php echo Security::sanitize(substr($related['description'], 0, 100)) . '...'; ?></p>
                    <div class="product-price"><?php echo formatPrice($related['price']); ?></div>
                    <div class="product-actions">
                        <a href="product_details.php?id=<?php echo $related['product_id']; ?>" class="btn">View Details</a>
                        <?php if (isLoggedIn()): ?>
                            <button class="btn btn-secondary" onclick="addToCart(<?php echo $related['product_id']; ?>)">Add to Cart</button>
                        <?php else: ?>
                            <a href="../login.php" class="btn btn-secondary">Login to Buy</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Reviews Section -->
<section style="margin-bottom: 40px;">
    <h2 style="margin-bottom: 30px; color: #2c3e50;">Customer Reviews</h2>
    
    <?php if (isLoggedIn()): ?>
        <div style="background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px;">
            <h3 style="margin-bottom: 20px;">Write a Review</h3>
            <form id="review-form">
                <div class="form-group">
                    <label for="rating">Rating</label>
                    <select id="rating" name="rating" required>
                        <option value="">Select Rating</option>
                        <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                        <option value="4">⭐⭐⭐⭐ Very Good</option>
                        <option value="3">⭐⭐⭐ Good</option>
                        <option value="2">⭐⭐ Fair</option>
                        <option value="1">⭐ Poor</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="review_text">Your Review</label>
                    <textarea id="review_text" name="review_text" rows="4" required placeholder="Share your experience with this product..."></textarea>
                </div>
                
                <button type="submit" class="btn">Submit Review</button>
            </form>
        </div>
    <?php endif; ?>
    
    <?php if (empty($reviews)): ?>
        <p style="text-align: center; color: #666;">No reviews yet. Be the first to review this product!</p>
    <?php else: ?>
        <div style="display: grid; gap: 20px;">
            <?php foreach ($reviews as $review): ?>
                <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <div>
                            <strong><?php echo Security::sanitize($review['name']); ?></strong>
                            <div style="color: #f39c12;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php echo $i <= $review['rating'] ? '⭐' : '☆'; ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <small style="color: #666;">
                            <?php echo date('M j, Y', strtotime($review['created_at'])); ?>
                        </small>
                    </div>
                    <p style="margin: 0; color: #555;">
                        <?php echo Security::sanitize($review['review_text']); ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script>
// Add to cart form submission
document.getElementById('add-to-cart-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const quantity = document.getElementById('quantity').value;
    const productId = <?php echo $product_id; ?>;
    
    // Track cart addition
    if (window.recommendationEngine) {
        window.recommendationEngine.trackCartAddition(
            productId, 
            '<?php echo addslashes($product['name']); ?>', 
            '<?php echo addslashes($product['category_name']); ?>'
        );
    }
    
    // Send AJAX request
    fetch('../api/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: parseInt(quantity)
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartCount(data.cart_count);
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to add product to cart', 'error');
    });
});

// Review form submission
document.getElementById('review-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const rating = document.getElementById('rating').value;
    const reviewText = document.getElementById('review_text').value;
    
    if (!rating || !reviewText) {
        showNotification('Please fill in all fields', 'error');
        return;
    }
    
    // Send review via AJAX
    fetch('../api/add_review.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: <?php echo $product_id; ?>,
            rating: parseInt(rating),
            review_text: reviewText
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Review submitted successfully!', 'success');
            document.getElementById('review-form').reset();
            // Reload page to show new review
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification(data.message || 'Failed to submit review', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to submit review', 'error');
    });
});

// Track product view for AI
if (window.recommendationEngine) {
    window.recommendationEngine.trackProductView(
        <?php echo $product_id; ?>, 
        '<?php echo addslashes($product['name']); ?>', 
        '<?php echo addslashes($product['category_name']); ?>'
    );
}
</script>

<?php require_once '../includes/footer.php'; ?>
