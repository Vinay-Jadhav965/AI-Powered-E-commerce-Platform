<?php
// Simple file-based database for systems without MySQL extensions
class SimpleDatabase {
    private $dataDir;
    private $data = [];

    public function __construct() {
        $this->dataDir = __DIR__ . '/../data/';
        if (!file_exists($this->dataDir)) {
            mkdir($this->dataDir, 0777, true);
        }
        $this->loadData();
    }

    private function loadData() {
        $files = ['users.json', 'products.json', 'categories.json', 'cart.json', 'orders.json'];
        foreach ($files as $file) {
            $filepath = $this->dataDir . $file;
            if (file_exists($filepath)) {
                $this->data[str_replace('.json', '', $file)] = json_decode(file_get_contents($filepath), true) ?: [];
            } else {
                $this->data[str_replace('.json', '', $file)] = [];
            }
        }
    }

    private function saveData($table) {
        $filepath = $this->dataDir . $table . '.json';
        file_put_contents($filepath, json_encode($this->data[$table], JSON_PRETTY_PRINT));
    }

    public function query($sql, $params = []) {
        // Simple query parser for basic operations
        if (strpos($sql, 'SELECT') === 0) {
            return $this->handleSelect($sql, $params);
        } elseif (strpos($sql, 'INSERT') === 0) {
            return $this->handleInsert($sql, $params);
        } elseif (strpos($sql, 'UPDATE') === 0) {
            return $this->handleUpdate($sql, $params);
        } elseif (strpos($sql, 'DELETE') === 0) {
            return $this->handleDelete($sql, $params);
        }
        return null;
    }

    private function handleSelect($sql, $params) {
        // Simple SELECT parser for common queries
        if (strpos($sql, 'users') !== false) {
            return new SimpleStatement($this->data['users']);
        } elseif (strpos($sql, 'products') !== false) {
            return new SimpleStatement($this->data['products']);
        } elseif (strpos($sql, 'categories') !== false) {
            return new SimpleStatement($this->data['categories']);
        } elseif (strpos($sql, 'cart') !== false) {
            return new SimpleStatement($this->data['cart']);
        }
        return new SimpleStatement([]);
    }

    private function handleInsert($sql, $params) {
        // Simple INSERT parser
        if (strpos($sql, 'users') !== false) {
            $id = $this->getNextId('users');
            $user = [
                'user_id' => $id,
                'name' => $params[0] ?? '',
                'email' => $params[1] ?? '',
                'password' => $params[2] ?? '',
                'phone' => $params[3] ?? '',
                'address' => $params[4] ?? '',
                'registration_date' => date('Y-m-d H:i:s'),
                'last_login' => null,
                'user_type' => $params[5] ?? 'customer'
            ];
            $this->data['users'][] = $user;
            $this->saveData('users');
            return new SimpleStatement([], true);
        }
        return new SimpleStatement([]);
    }

    private function handleUpdate($sql, $params) {
        // Simple UPDATE parser
        return new SimpleStatement([]);
    }

    private function handleDelete($sql, $params) {
        // Simple DELETE parser
        return new SimpleStatement([]);
    }

    private function getNextId($table) {
        $maxId = 0;
        foreach ($this->data[$table] as $item) {
            if (isset($item[$table . '_id']) && $item[$table . '_id'] > $maxId) {
                $maxId = $item[$table . '_id'];
            }
        }
        return $maxId + 1;
    }

    public function prepare($sql) {
        return new SimpleStatement($this->data, $sql, $this);
    }
}

class SimpleStatement {
    private $data;
    private $sql;
    private $db;
    private $executed = false;

    public function __construct($data, $sql = '', $db = null) {
        $this->data = $data;
        $this->sql = $sql;
        $this->db = $db;
    }

    public function execute($params = []) {
        $this->executed = true;
        return true;
    }

    public function fetch() {
        if (is_array($this->data) && count($this->data) > 0) {
            return $this->data[0];
        }
        return null;
    }

    public function fetchAll($mode = null) {
        return $this->data;
    }

    public function get_result() {
        return new SimpleResult($this->data);
    }
}

class SimpleResult {
    private $data;

    public function __construct($data) {
        $this->data = $data;
    }

    public function fetch_all($mode = null) {
        return $this->data;
    }

    public function fetch_assoc() {
        if (is_array($this->data) && count($this->data) > 0) {
            return $this->data[0];
        }
        return null;
    }
}

// Database connection function
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new SimpleDatabase();
    }
    return $db;
}

// Security functions
class Security {
    // Generate CSRF token
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Verify CSRF token
    public static function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    // Sanitize input
    public static function sanitize($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }

    // Validate email
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    // Hash password
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    // Verify password
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: index.php');
        exit();
    }
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Format price
function formatPrice($price) {
    return '$' . number_format($price, 2);
}

// Initialize sample data
function initializeSampleData() {
    $db = new SimpleDatabase();
    
    // Check if data already exists
    $dataDir = __DIR__ . '/../data/';
    if (file_exists($dataDir . 'users.json') && filesize($dataDir . 'users.json') > 0) {
        return;
    }
    
    // Sample categories
    $categories = [
        ['category_id' => 1, 'category_name' => 'Electronics', 'description' => 'Electronic devices and gadgets', 'created_at' => date('Y-m-d H:i:s')],
        ['category_id' => 2, 'category_name' => 'Clothing', 'description' => 'Fashion and apparel', 'created_at' => date('Y-m-d H:i:s')],
        ['category_id' => 3, 'category_name' => 'Books', 'description' => 'Books and educational materials', 'created_at' => date('Y-m-d H:i:s')],
        ['category_id' => 4, 'category_name' => 'Home & Garden', 'description' => 'Home improvement and garden supplies', 'created_at' => date('Y-m-d H:i:s')],
        ['category_id' => 5, 'category_name' => 'Sports', 'description' => 'Sports equipment and accessories', 'created_at' => date('Y-m-d H:i:s')]
    ];
    
    // Sample products
    $products = [
        ['product_id' => 1, 'name' => 'Laptop Pro 15"', 'category_id' => 1, 'price' => 999.99, 'description' => 'High-performance laptop with 16GB RAM and 512GB SSD', 'image' => '', 'stock_quantity' => 50, 'is_active' => true, 'created_at' => date('Y-m-d H:i:s')],
        ['product_id' => 2, 'name' => 'Wireless Mouse', 'category_id' => 1, 'price' => 29.99, 'description' => 'Ergonomic wireless mouse with long battery life', 'image' => '', 'stock_quantity' => 200, 'is_active' => true, 'created_at' => date('Y-m-d H:i:s')],
        ['product_id' => 3, 'name' => 'Smartphone X', 'category_id' => 1, 'price' => 699.99, 'description' => 'Latest smartphone with advanced camera system', 'image' => '', 'stock_quantity' => 100, 'is_active' => true, 'created_at' => date('Y-m-d H:i:s')],
        ['product_id' => 4, 'name' => 'Cotton T-Shirt', 'category_id' => 2, 'price' => 19.99, 'description' => 'Comfortable 100% cotton t-shirt', 'image' => '', 'stock_quantity' => 150, 'is_active' => true, 'created_at' => date('Y-m-d H:i:s')],
        ['product_id' => 5, 'name' => 'Jeans Classic', 'category_id' => 2, 'price' => 49.99, 'description' => 'Classic fit denim jeans', 'image' => '', 'stock_quantity' => 80, 'is_active' => true, 'created_at' => date('Y-m-d H:i:s')],
        ['product_id' => 6, 'name' => 'Programming Book', 'category_id' => 3, 'price' => 39.99, 'description' => 'Learn programming from scratch', 'image' => '', 'stock_quantity' => 75, 'is_active' => true, 'created_at' => date('Y-m-d H:i:s')],
        ['product_id' => 7, 'name' => 'Garden Tools Set', 'category_id' => 4, 'price' => 89.99, 'description' => 'Complete garden tools set for beginners', 'image' => '', 'stock_quantity' => 30, 'is_active' => true, 'created_at' => date('Y-m-d H:i:s')],
        ['product_id' => 8, 'name' => 'Yoga Mat', 'category_id' => 5, 'price' => 24.99, 'description' => 'Non-slip yoga mat for all exercise types', 'image' => '', 'stock_quantity' => 120, 'is_active' => true, 'created_at' => date('Y-m-d H:i:s')]
    ];
    
    // Sample users
    $users = [
        ['user_id' => 1, 'name' => 'Admin', 'email' => 'admin@ecommerce.com', 'password' => password_hash('admin123', PASSWORD_DEFAULT), 'phone' => '', 'address' => '', 'registration_date' => date('Y-m-d H:i:s'), 'last_login' => null, 'user_type' => 'admin'],
        ['user_id' => 2, 'name' => 'John Doe', 'email' => 'john@example.com', 'password' => password_hash('customer123', PASSWORD_DEFAULT), 'phone' => '', 'address' => '', 'registration_date' => date('Y-m-d H:i:s'), 'last_login' => null, 'user_type' => 'customer']
    ];
    
    // Save data
    file_put_contents($dataDir . 'categories.json', json_encode($categories, JSON_PRETTY_PRINT));
    file_put_contents($dataDir . 'products.json', json_encode($products, JSON_PRETTY_PRINT));
    file_put_contents($dataDir . 'users.json', json_encode($users, JSON_PRETTY_PRINT));
    file_put_contents($dataDir . 'cart.json', json_encode([], JSON_PRETTY_PRINT));
    file_put_contents($dataDir . 'orders.json', json_encode([], JSON_PRETTY_PRINT));
}

// Auto-initialize sample data
initializeSampleData();
?>
