<?php
require_once 'config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'AI-Powered E-commerce'; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
                            <span>Welcome, <?php echo Security::sanitize($_SESSION['user_name']); ?>!</span>
                            <?php if (isAdmin()): ?>
                                <a href="admin/dashboard.php" style="color: white; margin-left: 15px;">Admin Panel</a>
                            <?php endif; ?>
                            <a href="logout.php" style="color: white; margin-left: 15px;">Logout</a>
                        <?php else: ?>
                            <a href="login.php" style="color: white;">Login</a>
                            <a href="register.php" style="color: white; margin-left: 15px;">Register</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="header-bottom">
            <div class="container">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <a href="index.php" class="logo">🛍️ AI-Ecommerce</a>
                    
                    <form class="search-bar" method="GET" action="search.php">
                        <input type="text" name="q" placeholder="Search products..." value="<?php echo isset($_GET['q']) ? Security::sanitize($_GET['q']) : ''; ?>">
                        <button type="submit">Search</button>
                    </form>
                    
                    <nav class="nav-links">
                        <a href="index.php">Home</a>
                        <a href="products.php">Products</a>
                        <a href="categories.php">Categories</a>
                        <a href="cart.php" class="cart-icon">
                            🛒 Cart
                            <?php
                            if (isLoggedIn()) {
                                $user_id = getCurrentUserId();
                                $db = getDB();
                                $stmt = $db->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
                                $stmt->execute([$user_id]);
                                $cart_count = $stmt->fetch()['count'];
                                if ($cart_count > 0) {
                                    echo '<span class="cart-count">' . $cart_count . '</span>';
                                }
                            }
                            ?>
                        </a>
                        <?php if (isLoggedIn()): ?>
                            <a href="orders/order_history.php">My Orders</a>
                            <a href="profile.php">Profile</a>
                        <?php endif; ?>
                    </nav>
                </div>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
