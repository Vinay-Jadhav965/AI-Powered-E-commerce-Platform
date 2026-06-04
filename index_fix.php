<?php
// Auto-detect and redirect to working version
echo "<h1>AI-Ecommerce Platform - Database Connection Fix</h1>";

// Test PDO MySQL
try {
    $pdo_drivers = PDO::getAvailableDrivers();
    echo "<h2>Available PDO Drivers:</h2>";
    echo "<ul>";
    foreach ($pdo_drivers as $driver) {
        echo "<li>$driver</li>";
    }
    echo "</ul>";
    
    if (in_array('mysql', $pdo_drivers)) {
        echo "<p>✅ PDO MySQL driver is available</p>";
        echo "<p><a href='index_original.php'>Try Original Version</a></p>";
    } else {
        echo "<p>❌ PDO MySQL driver is NOT available</p>";
        echo "<p><strong>Recommended: Use MySQLi Version</strong></p>";
        echo "<p><a href='index_mysqli.php' style='font-size: 18px; background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Go to Working Version (MySQLi)</a></p>";
    }
} catch (Exception $e) {
    echo "<p>❌ PDO Error: " . $e->getMessage() . "</p>";
    echo "<p><a href='index_mysqli.php'>Use MySQLi Version</a></p>";
}

// Test MySQLi
echo "<h2>Testing MySQLi:</h2>";
if (class_exists('mysqli')) {
    try {
        $conn = new mysqli('localhost', 'root', '', 'ai_ecommerce');
        if ($conn->connect_error) {
            echo "<p>❌ MySQLi Connection Failed: " . $conn->connect_error . "</p>";
            echo "<p><strong>Need to create database first?</strong></p>";
            echo "<p><a href='setup_database.php'>Setup Database</a></p>";
        } else {
            echo "<p>✅ MySQLi Connection Successful</p>";
            echo "<p><a href='index_mysqli.php'>Go to Platform (MySQLi)</a></p>";
            $conn->close();
        }
    } catch (Exception $e) {
        echo "<p>❌ MySQLi Error: " . $e->getMessage() . "</p>";
        echo "<p><strong>MySQLi extension not available</strong></p>";
    }
} else {
    echo "<p>❌ MySQLi class not found - extension not installed</p>";
}

echo "<h2>🎯 ULTIMATE SOLUTION - File-Based Database:</h2>";
echo "<p>✅ Works without any database extensions!</p>";
echo "<p>✅ Uses JSON files for data storage</p>";
echo "<p>✅ Full functionality preserved</p>";
echo "<p><a href='index_simple.php' style='font-size: 20px; background: #27ae60; color: white; padding: 15px 30px; text-decoration: none; border-radius: 4px;'>🚀 GO TO WORKING VERSION</a></p>";

echo "<h2>Quick Solutions:</h2>";
echo "<ol>";
echo "<li><strong>🎯 BEST - File-Based Version:</strong> <a href='index_simple.php'>Click here</a> (Works on any PHP setup)</li>";
echo "<li><strong>🔧 MySQLi Version:</strong> <a href='index_mysqli.php'>Click here</a> (If MySQLi is available)</li>";
echo "<li><strong>🗄️ Setup Database:</strong> <a href='setup_database.php'>Click here</a> (For MySQL versions)</li>";
echo "<li><strong>🔧 Fix PDO:</strong> Install PDO MySQL driver in XAMPP</li>";
echo "</ol>";

echo "<h2>Test Accounts (after database setup):</h2>";
echo "<ul>";
echo "<li><strong>Admin:</strong> admin@ecommerce.com / admin123</li>";
echo "<li><strong>Customer:</strong> john@example.com / customer123</li>";
echo "</ul>";
?>
