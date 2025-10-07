<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (isset($data['action'])) {
            switch ($data['action']) {
                case 'login':
                    // Handle login
                    $email = $data['email'] ?? '';
                    $password = $data['password'] ?? '';
                    
                    $user = executeQuery(
                        "SELECT id, email, password, user_type FROM users WHERE email = ?",
                        [$email],
                        's'
                    )->fetch_assoc();
                    
                    if ($user && password_verify($password, $user['password'])) {
                        session_start();
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_type'] = $user['user_type'];
                        $_SESSION['email'] = $user['email'];
                        
                        echo json_encode([
                            'success' => true,
                            'user_type' => $user['user_type']
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Invalid email or password'
                        ]);
                    }
                    break;
                    
                case 'register':
                    // Handle registration
                    $email = $data['email'] ?? '';
                    $password = $data['password'] ?? '';
                    $userType = $data['user_type'] ?? 'customer';
                    $fullName = $data['full_name'] ?? '';
                    
                    // Validate input
                    if (empty($email) || empty($password) || empty($fullName)) {
                        echo json_encode([
                            'success' => false,
                            'message' => 'All fields are required'
                        ]);
                        break;
                    }
                    
                    // Check if email exists
                    $exists = executeQuery(
                        "SELECT id FROM users WHERE email = ?",
                        [$email],
                        's'
                    )->fetch_assoc();
                    
                    if ($exists) {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Email already registered'
                        ]);
                        break;
                    }
                    
                    // Create user
                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    $result = executeQuery(
                        "INSERT INTO users (email, password, user_type, full_name) 
                         VALUES (?, ?, ?, ?)",
                        [$email, $hashedPassword, $userType, $fullName],
                        'ssss'
                    );
                    
                    if ($result) {
                        echo json_encode([
                            'success' => true,
                            'message' => 'Registration successful'
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Registration failed'
                        ]);
                    }
                    break;
                    
                case 'logout':
                    // Handle logout
                    session_start();
                    session_unset();
                    session_destroy();
                    echo json_encode(['success' => true]);
                    break;
                    
                default:
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid action'
                    ]);
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No action specified'
            ]);
        }
        break;
        
    default:
        header('Allow: POST');
        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
}