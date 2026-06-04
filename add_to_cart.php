<?php
header('Content-Type: application/json');
require_once '../config/db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'You must be logged in to add items to cart'
    ]);
    exit();
}

// Get POST data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

$product_id = (int)($data['product_id'] ?? 0);
$quantity = (int)($data['quantity'] ?? 1);

if ($product_id <= 0 || $quantity <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product or quantity'
    ]);
    exit();
}

try {
    $db = getDB();
    $user_id = getCurrentUserId();
    
    // Check if product exists and is in stock
    $stmt = $db->prepare("SELECT name, stock_quantity, is_active FROM products WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Product not found'
        ]);
        exit();
    }
    
    if (!$product['is_active']) {
        echo json_encode([
            'success' => false,
            'message' => 'Product is not available'
        ]);
        exit();
    }
    
    if ($product['stock_quantity'] < $quantity) {
        echo json_encode([
            'success' => false,
            'message' => 'Insufficient stock available'
        ]);
        exit();
    }
    
    // Check if item already in cart
    $stmt = $db->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing_item = $stmt->fetch();
    
    if ($existing_item) {
        // Update quantity
        $new_quantity = $existing_item['quantity'] + $quantity;
        
        if ($product['stock_quantity'] < $new_quantity) {
            echo json_encode([
                'success' => false,
                'message' => 'Cannot add more items than available stock'
            ]);
            exit();
        }
        
        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$new_quantity, $user_id, $product_id]);
    } else {
        // Add new item to cart
        $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $product_id, $quantity]);
    }
    
    // Get updated cart count
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $cart_count = $stmt->fetch()['count'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Product added to cart successfully',
        'cart_count' => (int)$cart_count,
        'product_name' => $product['name']
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to add product to cart',
        'error' => $e->getMessage()
    ]);
}
?>
