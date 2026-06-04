<?php
header('Content-Type: application/json');
require_once '../config/db.php';

// Get POST data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

$event_type = $data['event_type'] ?? '';
$tracking_data = $data['data'] ?? [];
$user_id = $data['user_id'] ?? null;
$session_id = $data['session_id'] ?? '';

if (empty($event_type) || empty($tracking_data)) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required data'
    ]);
    exit();
}

try {
    $db = getDB();
    
    switch ($event_type) {
        case 'product_view':
            trackProductView($db, $tracking_data, $user_id, $session_id);
            break;
            
        case 'page_view':
            trackPageView($db, $tracking_data, $user_id, $session_id);
            break;
            
        case 'cart_addition':
            trackCartAddition($db, $tracking_data, $user_id, $session_id);
            break;
            
        case 'purchase':
            trackPurchase($db, $tracking_data, $user_id, $session_id);
            break;
            
        default:
            throw new Exception('Unknown event type');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Tracking data recorded successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to record tracking data',
        'error' => $e->getMessage()
    ]);
}

function trackProductView($db, $data, $user_id, $session_id) {
    $product_id = (int)$data['product_id'];
    $timestamp = $data['timestamp'] ?? time();
    
    // Record product view
    $stmt = $db->prepare("
        INSERT INTO product_views (product_id, user_id, viewed_at) 
        VALUES (?, ?, FROM_UNIXTIME(?))
    ");
    $stmt->execute([$product_id, $user_id, $timestamp]);
    
    // Record browsing history for logged-in users
    if ($user_id && $user_id !== 'anonymous') {
        $stmt = $db->prepare("
            INSERT INTO browsing_history (user_id, product_id, viewed_at, session_id) 
            VALUES (?, ?, FROM_UNIXTIME(?), ?)
            ON DUPLICATE KEY UPDATE viewed_at = FROM_UNIXTIME(?)
        ");
        $stmt->execute([$user_id, $product_id, $timestamp, $session_id, $timestamp]);
    }
}

function trackPageView($db, $data, $user_id, $session_id) {
    // This could be expanded to track page views for analytics
    // For now, we'll just log it
    $page = $data['page'];
    $timestamp = $data['timestamp'] ?? time();
    
    // You could create a page_views table here if needed
    error_log("Page view: $page by user $user_id in session $session_id at $timestamp");
}

function trackCartAddition($db, $data, $user_id, $session_id) {
    $product_id = (int)$data['product_id'];
    $timestamp = $data['timestamp'] ?? time();
    
    // This could be used for cart abandonment analysis
    error_log("Cart addition: product $product_id by user $user_id in session $session_id at $timestamp");
}

function trackPurchase($db, $data, $user_id, $session_id) {
    $order_id = $data['order_id'];
    $products = $data['products'];
    $total_amount = $data['total_amount'];
    $timestamp = $data['timestamp'] ?? time();
    
    // This could be used for purchase analytics
    error_log("Purchase: order $order_id by user $user_id in session $session_id at $timestamp");
}
?>
