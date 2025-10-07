<?php
// customer/cancel_order.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php'; // Add this line

if (!isCustomer() || !isset($_GET['id'])) {
    header('Location: login.php');
    exit;
}

// Get database connection
$conn = getDBConnection();

// Sanitize input
$orderId = (int)$_GET['id'];
$userId = (int)$_SESSION['user_id'];

try {
    // Verify order belongs to current user and is pending
    $stmt = $conn->prepare(
        "SELECT id FROM orders 
         WHERE id = ? AND user_id = ? AND status = 'pending'"
    );
    $stmt->bind_param('ii', $orderId, $userId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();

    if ($order) {
        // Cancel the order
        $update = $conn->prepare(
            "UPDATE orders SET status = 'cancelled' 
             WHERE id = ?"
        );
        $update->bind_param('i', $orderId);
        
        if ($update->execute()) {
            $_SESSION['message'] = 'Order #' . $orderId . ' cancelled successfully!';
            
            // Optional: Add to order history
            $history = $conn->prepare(
                "INSERT INTO order_history 
                 (order_id, status, changed_by) 
                 VALUES (?, 'cancelled', ?)"
            );
            $history->bind_param('ii', $orderId, $userId);
            $history->execute();
        } else {
            $_SESSION['error'] = 'Failed to cancel order';
        }
    } else {
        $_SESSION['error'] = 'Order not found or cannot be cancelled';
    }
} catch (Exception $e) {
    error_log("Order cancellation failed: " . $e->getMessage());
    $_SESSION['error'] = 'An error occurred while processing your request';
}

header('Location: orders.php');
exit;
?>