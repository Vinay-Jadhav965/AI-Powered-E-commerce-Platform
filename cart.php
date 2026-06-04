<?php
$page_title = 'Shopping Cart - AI-Powered E-commerce';
require_once '../includes/header.php';

// Require login to access cart
requireLogin();

$user_id = getCurrentUserId();
$cart_items = [];
$total_amount = 0;

try {
    $db = getDB();
    
    // Get cart items with product details
    $stmt = $db->prepare("
        SELECT c.*, p.name, p.price, p.image, p.stock_quantity, c.quantity as cart_quantity,
               (p.price * c.quantity) as subtotal
        FROM cart c
        LEFT JOIN products p ON c.product_id = p.product_id
        WHERE c.user_id = ? AND p.is_active = 1
        ORDER BY c.added_date DESC
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();
    
    // Calculate total
    foreach ($cart_items as $item) {
        $total_amount += $item['subtotal'];
    }
    
    // Handle cart updates
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $product_id = (int)($_POST['product_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);
        
        switch ($action) {
            case 'update_quantity':
                if ($product_id > 0 && $quantity > 0) {
                    // Check stock availability
                    $stmt = $db->prepare("SELECT stock_quantity FROM products WHERE product_id = ?");
                    $stmt->execute([$product_id]);
                    $product = $stmt->fetch();
                    
                    if ($product && $product['stock_quantity'] >= $quantity) {
                        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                        $stmt->execute([$quantity, $user_id, $product_id]);
                        $_SESSION['success'] = 'Cart updated successfully!';
                    } else {
                        $_SESSION['error'] = 'Insufficient stock available!';
                    }
                }
                break;
                
            case 'remove_item':
                if ($product_id > 0) {
                    $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                    $stmt->execute([$user_id, $product_id]);
                    $_SESSION['success'] = 'Item removed from cart!';
                }
                break;
                
            case 'clear_cart':
                $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $_SESSION['success'] = 'Cart cleared!';
                break;
        }
        
        // Redirect to prevent form resubmission
        header('Location: cart.php');
        exit();
    }
    
} catch(PDOException $e) {
    $_SESSION['error'] = 'Error loading cart. Please try again.';
}
?>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
    <!-- Cart Items -->
    <div>
        <h2 style="margin-bottom: 20px; color: #2c3e50;">Shopping Cart</h2>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($cart_items)): ?>
            <div style="background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center;">
                <div style="font-size: 48px; margin-bottom: 20px;">🛒</div>
                <h3 style="margin-bottom: 15px;">Your cart is empty</h3>
                <p style="color: #666; margin-bottom: 20px;">Looks like you haven't added any products yet.</p>
                <a href="../index.php" class="btn">Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-table-container">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <?php if ($item['image']): ?>
                                            <img src="../images/<?php echo Security::sanitize($item['image']); ?>" 
                                                 alt="<?php echo Security::sanitize($item['name']); ?>" 
                                                 style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">
                                        <?php else: ?>
                                            <img src="https://via.placeholder.com/60x60?text=Product" 
                                                 alt="<?php echo Security::sanitize($item['name']); ?>" 
                                                 style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">
                                        <?php endif; ?>
                                        <div>
                                            <h4 style="margin: 0; font-size: 16px;"><?php echo Security::sanitize($item['name']); ?></h4>
                                            <small style="color: #666;">
                                                <?php if ($item['stock_quantity'] >= $item['cart_quantity']): ?>
                                                    ✅ In Stock
                                                <?php else: ?>
                                                    ⚠️ Only <?php echo $item['stock_quantity']; ?> available
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo formatPrice($item['price']); ?></td>
                                <td>
                                    <form method="POST" style="display: flex; align-items: center; gap: 5px;">
                                        <input type="hidden" name="action" value="update_quantity">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <input type="number" name="quantity" value="<?php echo $item['cart_quantity']; ?>" 
                                               min="1" max="<?php echo $item['stock_quantity']; ?>" 
                                               style="width: 60px; padding: 4px; border: 1px solid #ddd; border-radius: 4px;">
                                        <button type="submit" style="background: none; border: none; cursor: pointer; color: #3498db;">Update</button>
                                    </form>
                                </td>
                                <td><strong><?php echo formatPrice($item['subtotal']); ?></strong></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="remove_item">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="margin-top: 20px; text-align: left;">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="clear_cart">
                    <button type="submit" class="btn btn-secondary">Clear Cart</button>
                </form>
                <a href="../index.php" class="btn btn-secondary" style="margin-left: 10px;">Continue Shopping</a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Cart Summary -->
    <div>
        <?php if (!empty($cart_items)): ?>
            <div class="cart-summary">
                <h3 style="margin-bottom: 20px; color: #2c3e50;">Order Summary</h3>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <span>Subtotal (<?php echo count($cart_items); ?> items):</span>
                    <span><?php echo formatPrice($total_amount); ?></span>
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <span>Shipping:</span>
                    <span><?php echo $total_amount >= 50 ? 'FREE' : formatPrice(9.99); ?></span>
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <span>Tax:</span>
                    <span><?php echo formatPrice($total_amount * 0.08); ?></span>
                </div>
                
                <hr style="margin: 20px 0; border: none; border-top: 1px solid #eee;">
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 18px; font-weight: bold;">
                    <span>Total:</span>
                    <span style="color: #3498db;">
                        <?php 
                        $shipping_cost = $total_amount >= 50 ? 0 : 9.99;
                        $tax = $total_amount * 0.08;
                        $final_total = $total_amount + $shipping_cost + $tax;
                        echo formatPrice($final_total);
                        ?>
                    </span>
                </div>
                
                <?php if ($total_amount >= 50): ?>
                    <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center;">
                        🎉 You qualify for free shipping!
                    </div>
                <?php else: ?>
                    <div style="background: #fff3cd; color: #856404; padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center;">
                        Add <?php echo formatPrice(50 - $total_amount); ?> more for free shipping!
                    </div>
                <?php endif; ?>
                
                <a href="../checkout/checkout.php" class="btn" style="width: 100%; text-align: center; font-size: 18px; padding: 15px;">
                    Proceed to Checkout
                </a>
            </div>
            
            <!-- AI Recommendations -->
            <div class="recommendations" style="margin-top: 30px;">
                <h3>🤖 You might also like</h3>
                <div id="cart-recommendations" class="products-grid">
                    <div class="spinner"></div>
                </div>
            </div>
            
            <script>
            // Load recommendations when page loads
            document.addEventListener('DOMContentLoaded', function() {
                if (window.loadRecommendations) {
                    window.loadRecommendations('collaborative');
                }
            });
            </script>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
