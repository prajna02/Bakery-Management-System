<?php
require_once __DIR__ . '/../includes/auth.php';  // Changed from /../../ to /../
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'My Orders';

if (!isCustomer()) {
    header('Location: login.php');  // Added full path
    exit;
}

// Get customer orders
$orders = executeQuery(
    "SELECT o.id, o.delivery_type, o.status, o.total_amount, o.created_at 
     FROM orders o 
     WHERE o.user_id = ? 
     ORDER BY o.created_at DESC",
    [$_SESSION['user_id']]
);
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
<div class="customer-orders">
    <h1>My Orders</h1>
    
    <?php if ($orders && $orders->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Order #</th>
                <th>Type</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($order = $orders->fetch_assoc()): ?>
            <tr>
                <td><?= $order['id'] ?></td>
                <td><?= ucfirst($order['delivery_type']) ?></td>
                <td>₹<?= number_format($order['total_amount'], 2) ?></td>
                <td><?= ucfirst($order['status']) ?></td>
                <td><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                <td>
                    <a href="order_details.php?id=<?= $order['id'] ?>" class="btn">View</a>
                    <?php if ($order['status'] === 'pending'): ?>
                        <a href="cancel_order.php?id=<?= $order['id'] ?>" class="btn btn-danger">Cancel</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>You haven't placed any orders yet.</p>
    <?php endif; ?>
</div>
    </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>