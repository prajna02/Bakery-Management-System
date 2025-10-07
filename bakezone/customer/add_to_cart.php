<?php
require_once __DIR__ . '/../includes/auth.php';  // Changed from /../../ to /../
require_once __DIR__ . '/../includes/functions.php';

if (!isCustomer()) {
    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $productId = (int)$_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    // Check if product exists and is available
    $product = executeQuery(
        "SELECT id, price FROM products WHERE id = ? AND available = TRUE",
        [$productId],
        'i'
    )->fetch_assoc();

    if ($product) {
        // Check if product already in cart
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['product_id'] == $productId) {
                $item['quantity'] += $quantity;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $_SESSION['cart'][] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'price' => $product['price']
            ];
        }

        $_SESSION['message'] = 'Item added to cart!';
    } else {
        $_SESSION['error'] = 'Product not available';
    }
}

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/customer/cart.php'));
exit;
?>