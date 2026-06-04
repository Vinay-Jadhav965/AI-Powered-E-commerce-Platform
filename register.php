<?php
$page_title = 'Register - AI-Powered E-commerce';
require_once 'includes/header.php';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = Security::sanitize($_POST['name'] ?? '');
    $email = Security::sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = Security::sanitize($_POST['phone'] ?? '');
    $address = Security::sanitize($_POST['address'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    $errors = [];
    
    // Validate CSRF token
    if (!Security::verifyCSRFToken($csrf_token)) {
        $errors[] = 'Invalid request. Please try again.';
    }
    
    // Validate inputs
    if (empty($name)) {
        $errors[] = 'Full name is required.';
    } elseif (strlen($name) < 2) {
        $errors[] = 'Name must be at least 2 characters long.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!Security::validateEmail($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email already exists.';
            }
        } catch(PDOException $e) {
            $errors[] = 'Registration failed. Please try again later.';
        }
    }
    
    // If no errors, create user
    if (empty($errors)) {
        try {
            $db = getDB();
            $hashed_password = Security::hashPassword($password);
            
            $stmt = $db->prepare("
                INSERT INTO users (name, email, password, phone, address) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $email, $hashed_password, $phone, $address]);
            
            // Get the new user ID
            $user_id = $db->lastInsertId();
            
            // Auto-login the user
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_type'] = 'customer';
            
            // Redirect to welcome page
            header('Location: welcome.php');
            exit();
            
        } catch(PDOException $e) {
            $errors[] = 'Registration failed. Please try again later.';
        }
    }
}
?>

<div class="auth-form">
    <h2>Create Your Account</h2>
    <p style="text-align: center; color: #666; margin-bottom: 20px;">
        Join us for personalized shopping experience with AI recommendations
    </p>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?php echo $error; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
        
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required 
                   value="<?php echo isset($_POST['name']) ? Security::sanitize($_POST['name']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required 
                   value="<?php echo isset($_POST['email']) ? Security::sanitize($_POST['email']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6">
            <small style="color: #666;">Minimum 6 characters</small>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        
        <div class="form-group">
            <label for="phone">Phone Number (Optional)</label>
            <input type="tel" id="phone" name="phone" 
                   value="<?php echo isset($_POST['phone']) ? Security::sanitize($_POST['phone']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="address">Address (Optional)</label>
            <textarea id="address" name="address" rows="3"><?php echo isset($_POST['address']) ? Security::sanitize($_POST['address']) : ''; ?></textarea>
        </div>
        
        <div class="form-group">
            <label style="display: flex; align-items: center;">
                <input type="checkbox" name="terms" required style="width: auto; margin-right: 8px;">
                I agree to the <a href="terms.php" style="color: #3498db;">Terms of Service</a> and <a href="privacy.php" style="color: #3498db;">Privacy Policy</a>
            </label>
        </div>
        
        <button type="submit" class="btn" style="width: 100%;">Create Account</button>
    </form>
    
    <div style="text-align: center; margin-top: 20px;">
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
