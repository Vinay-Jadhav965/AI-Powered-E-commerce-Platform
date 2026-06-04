<?php
header('Content-Type: application/json');
require_once '../config/db.php';

// Get request parameters
$type = $_GET['type'] ?? 'personalized';
$limit = min((int)($_GET['limit'] ?? 6), 20); // Max 20 recommendations
$user_id = $_GET['user_id'] ?? null;
$session_id = $_GET['session_id'] ?? null;

try {
    $db = getDB();
    $recommendations = [];

    switch ($type) {
        case 'personalized':
            $recommendations = getPersonalizedRecommendations($db, $user_id, $session_id, $limit);
            break;
            
        case 'popular':
            $recommendations = getPopularRecommendations($db, $limit);
            break;
            
        case 'similar':
            $product_id = $_GET['product_id'] ?? null;
            if ($product_id) {
                $recommendations = getSimilarProducts($db, $product_id, $limit);
            }
            break;
            
        case 'collaborative':
            $recommendations = getCollaborativeRecommendations($db, $user_id, $limit);
            break;
            
        default:
            $recommendations = getPopularRecommendations($db, $limit);
    }

    echo json_encode([
        'success' => true,
        'recommendations' => $recommendations,
        'type' => $type,
        'count' => count($recommendations)
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load recommendations',
        'error' => $e->getMessage()
    ]);
}

// Personalized recommendations based on user history
function getPersonalizedRecommendations($db, $user_id, $session_id, $limit) {
    $recommendations = [];
    
    if ($user_id && $user_id !== 'anonymous') {
        // Get user's browsing history and preferences
        $stmt = $db->prepare("
            SELECT p.*, c.category_name,
                   COUNT(bh.history_id) as view_count,
                   COUNT(oi.order_item_id) as purchase_count
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN browsing_history bh ON p.product_id = bh.product_id AND bh.user_id = ?
            LEFT JOIN order_items oi ON p.product_id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.order_id AND o.user_id = ?
            WHERE p.is_active = 1 AND p.stock_quantity > 0
            AND p.product_id NOT IN (
                SELECT DISTINCT product_id FROM browsing_history WHERE user_id = ?
            )
            GROUP BY p.product_id
            ORDER BY 
                (CASE WHEN p.category_id IN (
                    SELECT category_id FROM products p2 
                    LEFT JOIN browsing_history bh ON p2.product_id = bh.product_id 
                    WHERE bh.user_id = ?
                ) THEN 1 ELSE 0 END) DESC,
                view_count DESC,
                purchase_count DESC,
                RAND()
            LIMIT ?
        ");
        
        $stmt->execute([$user_id, $user_id, $user_id, $user_id, $limit]);
        $recommendations = $stmt->fetchAll();
    }
    
    // If no personalized recommendations, fallback to popular
    if (empty($recommendations)) {
        $recommendations = getPopularRecommendations($db, $limit);
    }
    
    return formatRecommendations($recommendations);
}

// Popular products based on views and purchases
function getPopularRecommendations($db, $limit) {
    $stmt = $db->prepare("
        SELECT p.*, c.category_name,
               COUNT(pv.view_id) as total_views,
               COUNT(DISTINCT o.order_id) as order_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN product_views pv ON p.product_id = pv.product_id
        LEFT JOIN order_items oi ON p.product_id = oi.product_id
        LEFT JOIN orders o ON oi.order_id = o.order_id AND o.status = 'delivered'
        WHERE p.is_active = 1 AND p.stock_quantity > 0
        GROUP BY p.product_id
        ORDER BY (total_views * 0.3 + order_count * 0.7) DESC, RAND()
        LIMIT ?
    ");
    
    $stmt->execute([$limit]);
    $recommendations = $stmt->fetchAll();
    
    return formatRecommendations($recommendations);
}

// Similar products based on category and attributes
function getSimilarProducts($db, $product_id, $limit) {
    // Get the original product's category
    $stmt = $db->prepare("SELECT category_id, price FROM products WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $original_product = $stmt->fetch();
    
    if (!$original_product) {
        return [];
    }
    
    $category_id = $original_product['category_id'];
    $price = $original_product['price'];
    $price_min = $price * 0.5;
    $price_max = $price * 2;
    
    $stmt = $db->prepare("
        SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1 
        AND p.stock_quantity > 0
        AND p.product_id != ?
        AND p.category_id = ?
        AND p.price BETWEEN ? AND ?
        ORDER BY ABS(p.price - ?) ASC, RAND()
        LIMIT ?
    ");
    
    $stmt->execute([$product_id, $category_id, $price_min, $price_max, $price, $limit]);
    $recommendations = $stmt->fetchAll();
    
    return formatRecommendations($recommendations);
}

// Collaborative filtering recommendations
function getCollaborativeRecommendations($db, $user_id, $limit) {
    if (!$user_id || $user_id === 'anonymous') {
        return getPopularRecommendations($db, $limit);
    }
    
    $stmt = $db->prepare("
        SELECT p.*, c.category_name,
               COUNT(DISTINCT o2.user_id) as similar_users_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN order_items oi1 ON p.product_id = oi1.product_id
        LEFT JOIN orders o1 ON oi1.order_id = o1.order_id AND o1.user_id = ?
        LEFT JOIN order_items oi2 ON p.product_id = oi2.product_id
        LEFT JOIN orders o2 ON oi2.order_id = o2.order_id AND o2.user_id != ? AND o2.status = 'delivered'
        LEFT JOIN order_items oi3 ON o2.order_id = oi3.order_id
        LEFT JOIN orders o3 ON oi3.order_id = o3.order_id AND o3.user_id = ?
        WHERE p.is_active = 1 AND p.stock_quantity > 0
        AND p.product_id NOT IN (SELECT product_id FROM order_items oi4 LEFT JOIN orders o4 ON oi4.order_id = o4.order_id WHERE o4.user_id = ?)
        AND oi3.product_id IN (SELECT product_id FROM order_items oi5 LEFT JOIN orders o5 ON oi5.order_id = o5.order_id WHERE o5.user_id = ?)
        GROUP BY p.product_id
        HAVING similar_users_count > 0
        ORDER BY similar_users_count DESC, RAND()
        LIMIT ?
    ");
    
    $stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $limit]);
    $recommendations = $stmt->fetchAll();
    
    return formatRecommendations($recommendations);
}

// Format recommendations for JSON response
function formatRecommendations($recommendations) {
    return array_map(function($product) {
        return [
            'product_id' => (int)$product['product_id'],
            'name' => htmlspecialchars($product['name']),
            'description' => htmlspecialchars($product['description'] ?? ''),
            'price' => (float)$product['price'],
            'category' => htmlspecialchars($product['category_name'] ?? ''),
            'image' => $product['image'] ? 'images/' . htmlspecialchars($product['image']) : 'https://via.placeholder.com/280x200?text=Product',
            'stock_quantity' => (int)$product['stock_quantity'],
            'view_count' => (int)($product['view_count'] ?? 0),
            'order_count' => (int)($product['order_count'] ?? 0),
            'score' => calculateRecommendationScore($product)
        ];
    }, $recommendations);
}

// Calculate recommendation score
function calculateRecommendationScore($product) {
    $score = 0;
    
    // Base score from views and orders
    $score += ($product['view_count'] ?? 0) * 0.1;
    $score += ($product['order_count'] ?? 0) * 0.5;
    
    // Add some randomness for variety
    $score += mt_rand(1, 10) * 0.1;
    
    return round($score, 2);
}
?>
