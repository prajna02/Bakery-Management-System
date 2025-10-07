<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Order Details';

if (!isOwner() || !isset($_GET['id']) ){
    header('Location: /bakezone/login.php');
    exit;
}

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId) {
    header('Location: /bakezone/admin/orders.php');
    exit;
}

try {
    // Get order details
    $order = executeQuery(
        "SELECT o.*, u.full_name as customer_name, u.email as customer_email 
         FROM orders o 
         JOIN users u ON o.user_id = u.id 
         WHERE o.id = ?",
        [$orderId],
        'i'
    )->fetch_assoc();

    if (!$order) {
        header('Location: /bakezone/admin/orders.php');
        exit;
    }

    // Get order items
    $items = executeQuery(
        "SELECT oi.*, p.name as product_name 
         FROM order_items oi 
         JOIN products p ON oi.product_id = p.id 
         WHERE oi.order_id = ?",
        [$orderId],
        'i'
    );
} catch (Exception $e) {
    error_log("Order details error: " . $e->getMessage());
    $_SESSION['error'] = "Error loading order details";
    header('Location: /bakezone/admin/orders.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - BakeZone</title>
    <link rel="stylesheet" href="/bakezone/assets/css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main class="container">
        <div class="order-details">
            <h1>Order #<?= htmlspecialchars($order['id']) ?></h1>
            
            <div class="order-info">
                <div class="info-row">
                    <div class="info-col">
                        <h3>Customer Information</h3>
                        <p><strong>Name:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($order['customer_email']) ?></p>
                    </div>
                    <div class="info-col">
                        <h3>Order Information</h3>
                        <p><strong>Date:</strong> <?= date('F j, Y \a\t g:i a', strtotime($order['created_at'])) ?></p>
                        <p><strong>Status:</strong> <?= ucfirst(htmlspecialchars($order['status'])) ?></p>
                        <p><strong>Type:</strong> <?= ucfirst(htmlspecialchars($order['delivery_type'])) ?></p>
                    </div>
                </div>
                
                <?php if ($order['delivery_type'] === 'delivery'): ?>
                <div class="delivery-info">
                    <h3>Delivery Information</h3>
                    <p><strong>Address:</strong> <?= htmlspecialchars($order['delivery_address']) ?></p>
                </div>
                <?php endif; ?>
            </div>
            
            <h2>Order Items</h2>
            <?php if ($items && $items->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($item = $items->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td>$<?= number_format($item['price'], 2) ?></td>
                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                        <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3"><strong>Total:</strong></td>
                        <td>$<?= number_format($order['total_amount'], 2) ?></td>
                    </tr>
                </tfoot>
            </table>
            <?php else: ?>
                <p>No items found for this order</p>
            <?php endif; ?>
            
            <div class="order-actions">
                <a href="/bakezone/admin/orders.php" class="btn">Back to Orders</a>
            </div>
        </div>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>