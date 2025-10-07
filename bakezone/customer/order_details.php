<?php
// customer/order_details.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isCustomer() || !isset($_GET['id'])) {
    header('Location: login.php');
    exit;
}

// Get order details
$orderId = (int)$_GET['id'];
$userId = (int)$_SESSION['user_id'];

$order = executeQuery(
    "SELECT o.* FROM orders o 
     WHERE o.id = ? AND o.user_id = ?",
    [$orderId, $userId]
)->fetch_assoc();

if (!$order) {
    $_SESSION['error'] = 'Order not found';
    header('Location: /bakezone/customer/orders.php');
    exit;
}

// Get order items
$items = executeQuery(
    "SELECT p.name, p.image_path, oi.quantity, oi.price 
     FROM order_items oi
     JOIN products p ON oi.product_id = p.id
     WHERE oi.order_id = ?",
    [$orderId]
);

$pageTitle = 'Order #' . $order['id'];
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
        <h1>Order Details</h1>
        
        <div class="order-info">
            <div class="info-row">
                <div class="info-col">
                    <h3>Order Summary</h3>
                    <p><strong>Order #:</strong> <?= $order['id'] ?></p>
                    <p><strong>Date:</strong> <?= date('M j, Y', strtotime($order['created_at'])) ?></p>
                    <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
                    <p><strong>Total:</strong> ₹<?= number_format($order['total_amount'], 2) ?></p>
                </div>
                
                <div class="info-col">
                    <h3>Delivery Information</h3>
                    <p><strong>Type:</strong> <?= ucfirst($order['delivery_type']) ?></p>
                    <?php if ($order['delivery_type'] === 'delivery'): ?>
                        <p><strong>Address:</strong> <?= htmlspecialchars($order['delivery_address']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <h2>Order Items</h2>
            <table class="order-items">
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
                        <td>
                            <div class="product-info">
                                <?php if ($item['image_path']): ?>
                                <img src="/bakezone/assets/images/products/<?= htmlspecialchars($item['image_path']) ?>" 
                                     alt="<?= htmlspecialchars($item['name']) ?>" 
                                     width="50">
                                <?php endif; ?>
                                <?= htmlspecialchars($item['name']) ?>
                            </div>
                        </td>
                        <td>₹<?= number_format($item['price'], 2) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <div class="order-actions">
                <?php if ($order['status'] === 'pending'): ?>
                    <a href="customer/cancel_order.php?id=<?= $order['id'] ?>" class="btn btn-danger">Cancel Order</a>
                <?php endif; ?>
                <a href="orders.php" class="btn">Back to Orders</a>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>