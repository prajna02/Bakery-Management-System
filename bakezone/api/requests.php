<?php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isOwner()) {
    header('Location: /prajna/login.php');
    exit;
}

$pageTitle = 'Item Requests';

// Get pending requests
$requests = executeQuery(
    "SELECT r.*, p.name as product_name, u.full_name as customer_name 
     FROM requests r
     JOIN products p ON r.product_id = p.id
     JOIN users u ON r.user_id = u.id
     WHERE p.created_by = ? AND r.status = 'pending'
     ORDER BY r.created_at DESC",
    [$_SESSION['user_id']],
    'i'
);

// Handle request actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = (int)$_POST['request_id'];
    $action = $_POST['action'];
    
    $conn = getDBConnection();
    $conn->begin_transaction();
    
    try {
        // Update request status
        $stmt = $conn->prepare("UPDATE requests SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $requestId);
        $stmt->execute();
        
        // If fulfilled, make product available
        if ($action === 'fulfilled') {
            $conn->query("UPDATE products SET available = TRUE WHERE id IN 
                         (SELECT product_id FROM requests WHERE id = $requestId)");
        }
        
        $conn->commit();
        $_SESSION['message'] = 'Request updated successfully!';
        header('Location: /prajna/admin/requests.php');
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = 'Error updating request: ' . $e->getMessage();
    }
}
?>

<div class="admin-requests">
    <h1>Customer Item Requests</h1>
    
    <?php if ($requests->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Request ID</th>
                <th>Product</th>
                <th>Customer</th>
                <th>Request Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($request = $requests->fetch_assoc()): ?>
            <tr>
                <td><?= $request['id'] ?></td>
                <td><?= htmlspecialchars($request['product_name']) ?></td>
                <td><?= htmlspecialchars($request['customer_name']) ?></td>
                <td><?= date('M j, Y', strtotime($request['created_at'])) ?></td>
                <td class="actions">
                    <form method="POST" class="action-form">
                        <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                        <button type="submit" name="action" value="fulfilled" class="btn btn-success">Fulfill</button>
                        <button type="submit" name="action" value="rejected" class="btn btn-danger">Reject</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No pending requests found.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>