<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isCustomer()) {
    header('Location: /bakezone/login.php');
    exit;
}

$message = '';
$error = '';

// Get unavailable products
function getUnavailableProducts() {
    try {
        $result = executeQuery("SELECT * FROM products WHERE available = FALSE");
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        error_log("Unavailable products error: " . $e->getMessage());
        return [];
    }
}

// Handle request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_item'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid form submission";
    } else {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        
        if (!$productId) {
            $error = "Invalid product selection";
        } else {
            try {
                $result = executeQuery(
                    "INSERT INTO requests (user_id, product_id, status) VALUES (?, ?, 'pending')",
                    [$_SESSION['user_id'], $productId],
                    'ii'
                );
                
                if ($result) {
                    $message = "Request submitted successfully!";
                } else {
                    $error = "Error submitting request";
                }
            } catch (Exception $e) {
                error_log("Request submission error: " . $e->getMessage());
                $error = "Error submitting request. Please try again.";
            }
        }
    }
}

$unavailableProducts = getUnavailableProducts();
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Items - BakeZone</title>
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
        
        <h1>Request Unavailable Items</h1>
        
        <?php if (!empty($unavailableProducts)): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="product_id">Select Item</label>
                    <select name="product_id" id="product_id" required>
                        <option value="">-- Select an item --</option>
                        <?php foreach ($unavailableProducts as $product): ?>
                        <option value="<?= htmlspecialchars($product['id']) ?>">
                            <?= htmlspecialchars($product['name']) ?> - $<?= number_format($product['price'], 2) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" name="request_item" class="btn">Submit Request</button>
            </form>
        <?php else: ?>
            <div class="alert alert-info">All items are currently available!</div>
        <?php endif; ?>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>