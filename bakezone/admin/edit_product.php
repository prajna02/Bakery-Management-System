<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Edit Product';

if (!isOwner()) {
    header('Location: /bakezone/login.php');
    exit;
}

// Validate product ID
$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$productId) {
    $_SESSION['error'] = 'Invalid product ID';
    header('Location: /bakezone/admin/products.php');
    exit;
}

// Get product data
try {
    $product = executeQuery(
        "SELECT * FROM products WHERE id = ? AND created_by = ?",
        [$productId, $_SESSION['user_id']],
        'ii'
    )->fetch_assoc();

    if (!$product) {
        $_SESSION['error'] = 'Product not found or you don\'t have permission to edit it';
        header('Location: /bakezone/admin/products.php');
        exit;
    }
} catch (Exception $e) {
    error_log("Edit product error: " . $e->getMessage());
    $_SESSION['error'] = 'Error loading product data';
    header('Location: /bakezone/admin/products.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
    $available = isset($_POST['available']) ? 1 : 0;
    
    // Validate inputs
    if (empty($name) || empty($description) || $price === false || empty($category)) {
        $_SESSION['error'] = "Please fill all required fields with valid data";
    } else {
        try {
            // Handle image upload if a new one was provided
            $imagePath = $product['image_path'];
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['product_image'];
                
                // Check file extension
                $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                
                if (!in_array($fileExt, $allowedExtensions)) {
                    throw new Exception("Only JPG, JPEG, and PNG images are allowed");
                }
                
                // Validate image content
                $imageType = @exif_imagetype($file['tmp_name']);
                if (!$imageType || !in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG])) {
                    throw new Exception("Invalid image file - please upload a valid JPG or PNG image");
                }
                
                // Create uploads directory if it doesn't exist
                $uploadDir = __DIR__ . '/../assets/images/products/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                // Generate unique filename
                $filename = uniqid() . '.' . $fileExt;
                $destination = $uploadDir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Delete old image if it exists
                    if (!empty($imagePath) && file_exists($uploadDir . $imagePath)) {
                        unlink($uploadDir . $imagePath);
                    }
                    $imagePath = $filename;
                } else {
                    throw new Exception("Failed to move uploaded file");
                }
            }
            
            $result = executeQuery(
                "UPDATE products SET name = ?, description = ?, price = ?, category = ?, available = ?, image_path = ? WHERE id = ?",
                [$name, $description, $price, $category, $available, $imagePath, $productId],
                'ssdsisi'
            );
            
            if ($result) {
                $_SESSION['message'] = "Product updated successfully!";
                header('Location: /bakezone/admin/products.php');
                exit;
            } else {
                throw new Exception("Error updating product in database");
            }
        } catch (Exception $e) {
            error_log("Product update error: " . $e->getMessage());
            $_SESSION['error'] = $e->getMessage();
        }
    }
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
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <h1>Edit Product</h1>
        
        <div class="product-form">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" required><?= htmlspecialchars($product['description']) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Price</label>
                    <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($product['price']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" value="<?= htmlspecialchars($product['category']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Product Image (JPG/PNG only)</label>
                    <input type="file" name="product_image" accept=".jpg,.jpeg,.png">
                    <?php if (!empty($product['image_path'])): ?>
                        <p>Current image: 
                            <img src="/bakezone/assets/images/products/<?= htmlspecialchars($product['image_path']) ?>" 
                                 alt="Current product image" width="100">
                        </p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="available" <?= $product['available'] ? 'checked' : '' ?>> Available
                    </label>
                </div>
                <button type="submit" name="update_product" class="btn">Update Product</button>
                <a href="/bakezone/admin/products.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>