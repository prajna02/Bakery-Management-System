<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Admin Dashboard';

if (!isOwner()) {
    header('Location: login.php');
    exit;
}

try {
    // Get statistics
    $conn = getDBConnection();
    $productsCount = $conn->query("SELECT COUNT(*) FROM products WHERE created_by = {$_SESSION['user_id']}")->fetch_row()[0];
    $pendingOrders = $conn->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetch_row()[0];
    $pendingRequests = $conn->query("SELECT COUNT(*) FROM requests r JOIN products p ON r.product_id = p.id WHERE p.created_by = {$_SESSION['user_id']} AND r.status = 'pending'")->fetch_row()[0];
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $_SESSION['error'] = "Error loading dashboard data";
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
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success"><?= $_SESSION['message'] ?></div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>
        
        <div class="dashboard">
            <h1>Dashboard</h1>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Products</h3>
                    <p><?= htmlspecialchars($productsCount ?? 0) ?></p>
                </div>
                <div class="stat-card">
                    <h3>Pending Orders</h3>
                    <p><?= htmlspecialchars($pendingOrders ?? 0) ?></p>
                </div>
                <!--<div class="stat-card">
                    <h3>Item Requests</h3>
                    <p><?= htmlspecialchars($pendingRequests ?? 0) ?></p>
                </div>-->
            </div>
            
            <div class="recent-orders">
                <h2>Recent Orders</h2>
                <?php
                try {
                    $orders = executeQuery(
                        "SELECT o.id, u.full_name, o.total_amount, o.status, o.created_at 
                         FROM orders o JOIN users u ON o.user_id = u.id 
                         ORDER BY o.created_at DESC LIMIT 5"
                    );
                } catch (Exception $e) {
                    error_log("Recent orders error: " . $e->getMessage());
                    echo "<p>Error loading recent orders</p>";
                    $orders = false;
                }
                ?>
                <?php if ($orders && $orders->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($order['id']) ?></td>
                            <td><?= htmlspecialchars($order['full_name']) ?></td>
                            <td>₹<?= number_format($order['total_amount'], 2) ?></td>
                            <td><?= ucfirst(htmlspecialchars($order['status'])) ?></td>
                            <td><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p>No recent orders found</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>