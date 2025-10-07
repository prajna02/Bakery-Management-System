<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get orders based on user type
        if (isOwner()) {
            $orders = executeQuery(
                "SELECT o.*, u.full_name 
                 FROM orders o 
                 JOIN users u ON o.user_id = u.id 
                 ORDER BY o.created_at DESC"
            );
        } elseif (isCustomer()) {
            $orders = executeQuery(
                "SELECT * FROM orders 
                 WHERE user_id = ? 
                 ORDER BY created_at DESC",
                [$_SESSION['user_id']],
                'i'
            );
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }
        
        echo json_encode($orders->fetch_all(MYSQLI_ASSOC));
        break;
        
    case 'POST':
        // Create new order
        if (!isCustomer()) {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $conn = getDBConnection();
        $conn->begin_transaction();
        
        try {
            // Create order
            $stmt = $conn->prepare(
                "INSERT INTO orders 
                 (user_id, delivery_type, total_amount, delivery_address, status) 
                 VALUES (?, ?, ?, ?, 'pending')"
            );
            $stmt->bind_param(
                "isds",
                $_SESSION['user_id'],
                $data['delivery_type'],
                $data['total_amount'],
                $data['delivery_address'] ?? null
            );
            $stmt->execute();
            $orderId = $conn->insert_id;
            
            // Add order items
            $stmt = $conn->prepare(
                "INSERT INTO order_items 
                 (order_id, product_id, quantity, price) 
                 VALUES (?, ?, ?, ?)"
            );
            
            foreach ($data['items'] as $item) {
                $stmt->bind_param(
                    "iiid",
                    $orderId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price']
                );
                $stmt->execute();
            }
            
            $conn->commit();
            echo json_encode(['success' => true, 'order_id' => $orderId]);
        } catch (Exception $e) {
            $conn->rollback();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
?>