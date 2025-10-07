<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isOwner()) {
    $_SESSION['error'] = 'You must be logged in as an owner to delete products';
    header('Location: /bakezone/login.php');
    exit;
}

// Validate product ID
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    $_SESSION['error'] = 'Invalid product ID provided';
    header('Location: /bakezone/admin/products.php');
    exit;
}

try {
    // First verify the product exists and belongs to current owner
    $product = executeQuery(
        "SELECT id, image_path FROM products WHERE id = ? AND created_by = ? LIMIT 1",
        [$productId, $_SESSION['user_id']],
        'ii'
    );
    
    if (!$product || $product->num_rows === 0) {
        $_SESSION['error'] = 'Product not found or you don\'t have permission to delete it';
        header('Location: /bakezone/admin/products.php');
        exit;
    }
    
    $productData = $product->fetch_assoc();

    // Check for existing orders referencing this product
    $orderCount = executeQuery(
        "SELECT COUNT(*) FROM order_items WHERE product_id = ?",
        [$productId],
        'i'
    )->fetch_row()[0];

    if ($orderCount > 0) {
        $_SESSION['error'] = 'Cannot delete product - it has existing orders';
        header('Location: /bakezone/admin/products.php');
        exit;
    }

    // Get database connection
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception("Database connection failed");
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Delete the product
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            throw new Exception("No product found to delete");
        }

        // Delete associated image if exists
        if (!empty($productData['image_path'])) {
            $imagePath = __DIR__ . '/../assets/images/products/' . $productData['image_path'];
            if (file_exists($imagePath) && is_writable($imagePath)) {
                if (!unlink($imagePath)) {
                    error_log("Failed to delete image file: " . $imagePath);
                    // Don't fail the whole operation if image deletion fails
                }
            }
        }
        
        $conn->commit();
        $_SESSION['message'] = 'Product deleted successfully';
    } catch (Exception $e) {
        $conn->rollback();
        throw $e; // Re-throw to be caught by outer catch
    }
} catch (Exception $e) {
    error_log("Delete product error: " . $e->getMessage());
    $_SESSION['error'] = 'Error deleting product: ' . $e->getMessage();
}

header('Location: /bakezone/admin/products.php');
exit;
?>