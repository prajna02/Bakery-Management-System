<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get all available products
        $products = executeQuery("SELECT * FROM products WHERE available = TRUE");
        echo json_encode($products->fetch_all(MYSQLI_ASSOC));
        break;
        
    case 'POST':
        // Add new product (owner only)
        if (!isOwner()) {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $result = executeQuery(
            "INSERT INTO products (name, description, price, category, available, created_by) 
             VALUES (?, ?, ?, ?, ?, ?)",
            [
                $data['name'],
                $data['description'],
                $data['price'],
                $data['category'],
                $data['available'] ?? true,
                $_SESSION['user_id']
            ],
            'ssdsii'
        );
        
        echo json_encode(['success' => $result !== false, 'product_id' => $result->insert_id]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
?>