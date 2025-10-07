<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';

// Verify user is logged in and has items in cart
if (!isLoggedIn()) {
    $_SESSION['error'] = "You need to login to checkout";
    header('Location: ../login.php');
    exit;
}

if (empty($_SESSION['cart'])) {
    $_SESSION['error'] = "Your cart is empty";
    header('Location: cart.php');
    exit;
}

// Configuration
$config = [
    'google_maps_key' => 'YOUR_GOOGLE_API_KEY',
    'bakery_location' => ['lat' => 40.7128, 'lng' => -74.0060], // Example NYC coordinates
    'delivery_radius' => 2, // 2km radius
    'delivery_fee' => 5.00
];

// Process form data
$deliveryType = $_POST['delivery_type'] ?? 'pickup';
$address = $_POST['address'] ?? null;
$customerLocation = null;

// Validate delivery
if ($deliveryType === 'delivery') {
    if (empty($address)) {
        $_SESSION['error'] = "Address is required for delivery";
        header('Location: cart.php');
        exit;
    }

    $customerLocation = geocodeAddress($address, $config['google_maps_key']);
    if (!$customerLocation) {
        $_SESSION['error'] = "Could not validate address";
        header('Location: cart.php');
        exit;
    }

    $distance = calculateDistance(
        $config['bakery_location']['lat'],
        $config['bakery_location']['lng'],
        $customerLocation['lat'],
        $customerLocation['lng']
    );

    if ($distance > $config['delivery_radius']) {
        $_SESSION['error'] = sprintf(
            "Delivery only available within %dkm radius. Your distance: %.2fkm",
            $config['delivery_radius'],
            $distance
        );
        header('Location: cart.php');
        exit;
    }
}

// Calculate total amount
$totalAmount = getCartTotal();
if ($deliveryType === 'delivery') {
    $totalAmount += $config['delivery_fee'];
}

// Create order in database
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
            delivery_address, 
            delivery_lat, 
            delivery_lng
        ) VALUES (?, ?, 'pending', ?, ?, ?, ?)
    ");
    
    $stmt->bind_param(
        "ssdsss",
        $_SESSION['user_id'],
        $deliveryType,
        $totalAmount,
        $address,
        $customerLocation ? $customerLocation['lat'] : null,
        $customerLocation ? $customerLocation['lng'] : null
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Order creation failed: " . $stmt->error);
    }
    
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

    foreach ($_SESSION['cart'] as $item) {
        $itemStmt->bind_param(
            "iiid",
            $orderId,
            $item['id'],
            $item['quantity'],
            $item['price']
        );
        if (!$itemStmt->execute()) {
            throw new Exception("Order item insertion failed: " . $itemStmt->error);
        }
    }

    $conn->commit();

    // Clear cart and show success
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
?> 