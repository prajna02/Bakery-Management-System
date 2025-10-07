<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';

$pageTitle = 'Register';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isCustomer() ? '/bakezone/customer/browse.php' : '/bakezone/admin/dashboard.php');
}

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid form submission";
        redirect('/bakezone/register.php');
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $userType = $_POST['user_type'] ?? 'customer';
    $fullName = trim($_POST['full_name'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Basic validation
    if ($password !== $confirmPassword) {
        $_SESSION['error'] = "Passwords do not match";
        redirect('/bakezone/register.php');
    }

    $result = registerUser($email, $password, $userType, $fullName, $address);
    
    if ($result === true) {
        $_SESSION['message'] = "Registration successful! Please login.";
        redirect('/bakezone/login.php');
    } else {
        $_SESSION['error'] = $result;
        redirect('/bakezone/register.php');
    }
}
?>

<div class="auth-container">
    <div class="auth-form">
        <h2>Create an Account</h2>
        
        <form method="POST" action="/bakezone/register.php">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                <small>Minimum 8 characters with at least one number and one letter</small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <div class="form-group">
                <label for="address">Address (Optional)</label>
                <textarea id="address" name="address" rows="3"></textarea>
            </div>
            
            <div class="form-group">
                <label for="user_type">Account Type</label>
                <select id="user_type" name="user_type" required>
                    <option value="customer">Customer</option>
                 <option value="owner">Bakery Owner</option> 
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Register</button>
        </form>
        
        <div class="auth-links">
            <p>Already have an account? <a href="/bakezone/login.php">Login here</a></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>