<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!isCustomer()) {
    header('Location: login.php');
    exit;
}

// Handle quantity updates and deletions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token for all POST requests
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid form submission";
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['update_quantity'])) {
        $productId = (int)$_POST['product_id'];
        $newQuantity = (int)$_POST['quantity'];
        
        if ($newQuantity > 0) {
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['product_id'] == $productId) {
                    $item['quantity'] = $newQuantity;
                    break;
                }
            }
        } else {
            // Remove item if quantity is 0 or negative
            $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($productId) {
                return $item['product_id'] != $productId;
            });
        }
    } elseif (isset($_POST['remove_item'])) {
        $productId = (int)$_POST['product_id'];
        $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($productId) {
            return $item['product_id'] != $productId;
        });
    } elseif (isset($_POST['checkout'])) {
        $deliveryType = $_POST['delivery_type'];
        $address = $_POST['address'] ?? null;
        
        // Validate delivery
        if ($deliveryType === 'delivery' && empty($address)) {
            $_SESSION['error'] = "Please provide a delivery address";
            header('Location: cart.php');
            exit;
        }
        
        // Get cart items with full product details
        $cartItems = getCartItems();
        $subtotal = array_reduce($cartItems, function($sum, $item) {
            return $sum + ($item['price'] * $item['quantity']);
        }, 0);
        
        // Add delivery fee if needed
        $totalAmount = $subtotal;
        if ($deliveryType === 'delivery') {
            $totalAmount += 5.00; // Delivery fee
        }
        
        try {
            $conn = getDBConnection();
            $conn->begin_transaction();
            
            // Insert order
            $stmt = $conn->prepare("
                INSERT INTO orders (
                    user_id, 
                    delivery_type, 
                    status, 
                    total_amount, 
                    delivery_address
                ) VALUES (?, ?, 'pending', ?, ?)
            ");
            $stmt->bind_param("isds", 
                $_SESSION['user_id'], 
                $deliveryType, 
                $totalAmount, 
                $address
            );
            $stmt->execute();
            $orderId = $conn->insert_id;
            
            // Insert order items
            $itemStmt = $conn->prepare("
                INSERT INTO order_items (
                    order_id, 
                    product_id, 
                    quantity, 
                    price
                ) VALUES (?, ?, ?, ?)
            ");
            
            foreach ($cartItems as $item) {
                $itemStmt->bind_param("iiid", 
                    $orderId, 
                    $item['id'], 
                    $item['quantity'], 
                    $item['price']
                );
                $itemStmt->execute();
            }
            
            $conn->commit();
            unset($_SESSION['cart']);
            $_SESSION['message'] = "Order placed successfully! Order ID: #$orderId";
            header('Location: order_details.php?id='.$orderId);
            exit;
            
        } catch (Exception $e) {
            if (isset($conn)) $conn->rollback();
            error_log("Order processing failed: " . $e->getMessage());
            $_SESSION['error'] = "Order processing failed. Please try again.";
            header('Location: cart.php');
            exit;
        }
    }
    
    // Redirect to prevent form resubmission
    header('Location: /bakezone/customer/cart.php');
    exit;
}

// Get cart items with full product details
function getCartItems() {
    if (empty($_SESSION['cart'])) return [];
    
    $conn = getDBConnection();
    $productIds = array_column($_SESSION['cart'], 'product_id');
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($productIds)), ...$productIds);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Combine with cart quantities
    $cartItems = [];
    foreach ($_SESSION['cart'] as $cartItem) {
        foreach ($products as $product) {
            if ($product['id'] == $cartItem['product_id']) {
                $product['quantity'] = $cartItem['quantity'];
                $cartItems[] = $product;
                break;
            }
        }
    }
    
    return $cartItems;
}

$cartItems = getCartItems();
$subtotal = array_reduce($cartItems, function($sum, $item) {
    return $sum + ($item['price'] * $item['quantity']);
}, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - BakeZone</title>
    <link rel="stylesheet" href="/bakezone/assets/css/style.css">
    <style>
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .quantity-btn {
            width: 25px;
            height: 25px;
            border: none;
            background: #f0f0f0;
            cursor: pointer;
            border-radius: 3px;
        }
        .quantity-btn:hover {
            background: #ddd;
        }
        .quantity-input {
            width: 40px;
            text-align: center;
        }
        .remove-btn {
            background: #ff6b6b;
            color: white;
            border: none;
            padding: 3px 8px;
            border-radius: 3px;
            cursor: pointer;
        }
        .remove-btn:hover {
            background: #ff5252;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8f8f8;
        }
        .actions-cell {
            display: flex;
            gap: 10px;
        }
        .checkout-form {
            background: #f8f8f8;
            padding: 2rem;
            border-radius: 8px;
            margin-top: 2rem;
        }
        .delivery-options {
            display: flex;
            gap: 1rem;
            margin: 1rem 0;
        }
        .delivery-options label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        #delivery-address {
            margin-top: 1rem;
        }
        #delivery-address textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin: 0.5rem 0;
        }
        .total-row {
            font-weight: bold;
            font-size: 1.1rem;
            border-top: 1px solid #ddd;
            padding-top: 1rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main class="container">
        <h1>Your Shopping Cart</h1>
        
        <?php if (empty($cartItems)): ?>
            <p>Your cart is empty. <a href="/bakezone/customer/browse.php">Browse products</a></p>
        <?php else: ?>
            <!-- Cart Items Display -->
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td>₹<?= number_format($item['price'], 2) ?></td>
                        <td>
                            <form method="POST" class="quantity-form">
                                <div class="quantity-control">
                                    <button type="button" class="quantity-btn minus" 
                                            onclick="this.parentNode.querySelector('input').stepDown(); this.parentNode.parentNode.submit();">-</button>
                                    <input type="number" name="quantity" class="quantity-input" 
                                           value="<?= $item['quantity'] ?>" min="1" 
                                           onchange="this.parentNode.parentNode.submit()">
                                    <button type="button" class="quantity-btn plus" 
                                            onclick="this.parentNode.querySelector('input').stepUp(); this.parentNode.parentNode.submit();">+</button>
                                </div>
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <input type="hidden" name="update_quantity" value="1">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            </form>
                        </td>
                        <td>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                        <td class="actions-cell">
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <button type="submit" name="remove_item" class="remove-btn">Remove</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Checkout Form -->
            <form method="POST" class="checkout-form">
                <h2>Order Summary</h2>
                
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span>₹<?= number_format($subtotal, 2) ?></span>
                </div>
                
                <div class="form-group">
                    <label><strong>Delivery Method:</strong></label>
                    <div class="delivery-options">
                        <label>
                            <input type="radio" name="delivery_type" value="pickup" checked> Pickup (Free)
                        </label>
                        <label>
                            <input type="radio" name="delivery_type" value="delivery"> Delivery (+₹5.00)
                        </label>
                    </div>
                </div>
                
                <div id="delivery-address" style="display: none;">
                    <div class="form-group">
                        <label for="address">Delivery Address</label>
                        <textarea name="address" id="address" rows="3" placeholder="Enter your full address including postal code"></textarea>
                    </div>
                </div>
                
                <div class="summary-row total-row">
                    <span>Total:</span>
                    <span id="total-amount">₹<?= number_format($subtotal, 2) ?></span>
                </div>
                
                <div class="form-group" style="margin-top: 1.5rem;">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <button type="submit" name="checkout" class="btn btn-primary">Proceed to Checkout</button>
                </div>
            </form>
        <?php endif; ?>
    </main>

    <script>
    // Show/hide delivery address based on selection
    document.querySelectorAll('input[name="delivery_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const deliveryAddress = document.getElementById('delivery-address');
            const totalAmount = document.getElementById('total-amount');
            const subtotal = <?= $subtotal ?>;
            
            deliveryAddress.style.display = this.value === 'delivery' ? 'block' : 'none';
            
            // Update total amount
            if (this.value === 'delivery') {
                totalAmount.textContent = '₹' + (subtotal + 5).toFixed(2);
            } else {
                totalAmount.textContent = '₹' + subtotal.toFixed(2);
            }
        });
    });

    // Form validation
    document.querySelector('.checkout-form').addEventListener('submit', function(e) {
        const deliveryType = document.querySelector('input[name="delivery_type"]:checked').value;
        const address = document.getElementById('address');
        
        if (deliveryType === 'delivery' && !address.value.trim()) {
            e.preventDefault();
            alert('Please provide a delivery address');
            address.focus();
        }
    });
    </script>
    
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>