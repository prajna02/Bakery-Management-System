<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Manage Requests';

if (!isOwner()) {
    header('Location: /bakezone/login.php');
    exit;
}

$message = '';
$error = '';

// Get pending requests
try {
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
)->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    error_log("Requests error: " . $e->getMessage());
    $error = "Error loading requests";
    $requests = [];
}

// Handle request fulfillment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_request'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid form submission";
    } else {
        $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
        $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
        $response = filter_input(INPUT_POST, 'response', FILTER_SANITIZE_STRING);
        
        if (!$requestId || !in_array($action, ['fulfilled', 'rejected'])) {
            $error = "Invalid request data";
        } else {
            try {
                // Start transaction
                $conn = getDBConnection();
                $conn->begin_transaction();
                
                // Update request status
                $result = executeQuery(
                    "UPDATE requests SET status = ?, owner_response = ?, responded_at = NOW() 
                     WHERE id = ? AND product_id IN 
                     (SELECT id FROM products WHERE created_by = ?)",
                    [$action, $response, $requestId, $_SESSION['user_id']],
                    'ssii'
                );
                
                if ($action === 'fulfilled') {
                    // Make the product available
                    executeQuery(
                        "UPDATE products SET available = TRUE WHERE id IN 
                         (SELECT product_id FROM requests WHERE id = ?)",
                        [$requestId],
                        'i'
                    );
                }
                
                $conn->commit();
                $message = "Request updated successfully!";
                
                // Refresh requests list
                header("Location: /bakezone/admin/requests.php");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Request update error: " . $e->getMessage());
                $error = "Error updating request";
            }
        }
    }
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <h1>Manage Item Requests</h1>
        
        <?php if (!empty($requests)): ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Request Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $request): ?>
                <tr>
                    <td><?= htmlspecialchars($request['customer_name']) ?></td>
                    <td><?= htmlspecialchars($request['product_name']) ?></td>
                    <td><?= date('M j, Y', strtotime($request['created_at'])) ?></td>
                    <td>
                        <form method="POST" class="request-form">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                            <textarea name="response" placeholder="Response message" required></textarea>
                            <div class="form-actions">
                                <button type="submit" name="update_request" value="fulfilled" class="btn btn-success">Fulfill</button>
                                <button type="submit" name="update_request" value="rejected" class="btn btn-danger">Reject</button>
                            </div>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <div class="alert alert-info">No pending requests found</div>
        <?php endif; ?>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>