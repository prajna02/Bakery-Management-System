<?php
session_start();

require_once __DIR__.'/../config/database.php';

function registerUser($email, $password, $userType, $fullName, $address = null) {
    $conn = getDBConnection();
      if ($conn->connect_error) {
        error_log("Database connection failed: " . $conn->connect_error);
        return "Registration failed. Please try again later.";
    }
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Invalid email format";
    }
    
    // Validate password strength
    if (strlen($password) < 8) {
        return "Password must be at least 8 characters";
    }
    if (!preg_match("#[0-9]+#", $password)) {
        return "Password must include at least one number";
    }
    if (!preg_match("#[a-zA-Z]+#", $password)) {
        return "Password must include at least one letter";
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        return "Email already exists";
    }
    
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO users (email, password, user_type, full_name, address) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $email, $hashedPassword, $userType, $fullName, $address);
    
    if ($stmt->execute()) {
        return true;
    } else {
        error_log("Registration failed: " . $conn->error);
        return "Registration failed. Please try again later.";
    }
}

function loginUser($email, $password) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT id, email, password, user_type, full_name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    
    if (!$stmt->execute()) {
        error_log("Login query failed: " . $stmt->error);
        return "Login failed. Please try again later.";
    }
    
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            return true;
        }
    }
    
    return "Invalid email or password";
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isOwner() {
    return isLoggedIn() && $_SESSION['user_type'] === 'owner';
}

function isCustomer() {
    return isLoggedIn() && $_SESSION['user_type'] === 'customer';
}

function logout() {
    // Unset all session variables
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
}