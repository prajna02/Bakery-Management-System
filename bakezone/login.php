<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';

$pageTitle = 'Login';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isCustomer() ? '/bakezone/' : '/bakezone/');
}

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid form submission";
        redirect('/bakezone/login.php');
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $result = loginUser($email, $password);
    
    if ($result === true) {
        $_SESSION['message'] = "Login successful!";
        redirect(isCustomer() ? '/bakezone/' : '/bakezone/');
    } else {
        $_SESSION['error'] = $result;
        redirect('/bakezone/login.php');
    }
}
?>

<div class="auth-container">
    <div class="auth-form">
        <h2>Login to BakeZone</h2>
        
        <form method="POST" action="/bakezone/login.php">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Login</button>
        </form>
        
        <div class="auth-links">
            <p>Don't have an account? <a href="/bakezone/register.php">Register here</a></p>
            <p><a href="/bakezone/forgot_password.php">Forgot password?</a></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>