<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Manage Products';

if (!isOwner()) {
    header('Location: /bakezone/login.php');
    exit;
}

$message = '';
$error = '';

// Add new product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
    $available = isset($_POST['available']) ? 1 : 0;
    
    // Validate inputs
    if (empty($name) || empty($description) || $price === false || empty($category)) {
        $error = "Please fill all required fields with valid data";
    } else {
        try {
            // Handle image upload
            $imagePath = '';
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['product_image'];
                
                // Check file extension
                $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                
                if (!in_array($fileExt, $allowedExtensions)) {
                    throw new Exception("Only JPG, JPEG, and PNG images are allowed");
                }
                
                // Validate image content using exif_imagetype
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
                    $imagePath = $filename; // Store only filename in database
                } else {
                    throw new Exception("Failed to move uploaded file");
                }
            }
            
            $result = executeQuery(
                "INSERT INTO products (name, description, price, category, available, created_by, image_path) VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$name, $description, $price, $category, $available, $_SESSION['user_id'], $imagePath],
                'ssdsiis'
            );
            
            if ($result) {
                $message = "Product added successfully!";
            } else {
                $error = "Error adding product";
            }
        } catch (Exception $e) {
            error_log("Product add error: " . $e->getMessage());
            $error = $e->getMessage();
        }
    }
}

// Update product availability
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_availability'])) {
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $available = filter_input(INPUT_POST, 'available', FILTER_VALIDATE_BOOLEAN);
    
    if ($productId) {
        try {
            $result = executeQuery(
                "UPDATE products SET available = ? WHERE id = ? AND created_by = ?",
                [$available, $productId, $_SESSION['user_id']],
                'iii'
            );
            
            if ($result) {
                $_SESSION['message'] = "Product availability updated!";
            }
        } catch (Exception $e) {
            error_log("Availability update error: " . $e->getMessage());
            $_SESSION['error'] = "Error updating availability";
        }
    }
    
    header('Location: /bakezone/admin/products.php');
    exit;
}

// Get all products
try {
    $products = executeQuery(
        "SELECT * FROM products WHERE created_by = ?",
        [$_SESSION['user_id']],
        'i'
    );
} catch (Exception $e) {
    error_log("Products error: " . $e->getMessage());
    $error = "Error loading products";
    $products = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - BakeZone</title>
    <link rel="stylesheet" href="/bakezone/assets/css/style.css">
    <style>
        .availability-form {
            display: inline;
        }
        .availability-form select {
            padding: 0.25rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .status-available {
            color: #27ae60;
            font-weight: bold;
        }
        .status-unavailable {
            color: #e74c3c;
            font-weight: bold;
        }
    </style>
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
        
        <h1>Manage Products</h1>
        
        <div class="product-form">
            <h2>Add New Product</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label>Price</label>
                    <input type="number" step="0.01" name="price" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" required>
                </div>
                <div class="form-group">
                    <label>Product Image (JPG/PNG only)</label>
                    <input type="file" name="product_image" accept=".jpg,.jpeg,.png">
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="available" checked> Available
                    </label>
                </div>
                <button type="submit" name="add_product" class="btn">Add Product</button>
            </form>
        </div>
        
        <div class="product-list">
            <h2>Your Products</h2>
            <?php if ($products && $products->num_rows > 0): ?>
        <table>
    <thead>
        <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Price</th>
            <th>Category</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($product = $products->fetch_assoc()): ?>
        <tr>
            <td>
                <?php if (!empty($product['image_path'])): ?>
                    <img src="/bakezone/assets/images/products/<?= htmlspecialchars($product['image_path']) ?>" 
                         alt="<?= htmlspecialchars($product['name']) ?>" 
                         width="50" height="50" style="object-fit: cover; border-radius: 4px;">
                <?php else: ?>
                    No Image
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($product['name']) ?></td>
            <td>₹<?= number_format($product['price'], 2) ?></td>
            <td><?= ucfirst(htmlspecialchars($product['category'])) ?></td>
            <td>
                <form method="POST" class="availability-form">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <select name="available" onchange="this.form.submit()">
                        <option value="1" <?= $product['available'] ? 'selected' : '' ?>>Available</option>
                        <option value="0" <?= !$product['available'] ? 'selected' : '' ?>>Not Available</option>
                    </select>
                    <input type="hidden" name="update_availability" value="1">
                </form>
            </td>
           <td>
    <a href="edit_product.php?id=<?= $product['id'] ?>" class="btn">Edit</a>
    <a href="delete_product.php?id=<?= $product['id'] ?>" 
       class="btn btn-danger" 
       onclick="return confirm('Are you sure you want to delete this product?\nThis action cannot be undone.');">
       Delete
    </a>
</td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
            <?php else: ?>
                <p>No products found</p>
            <?php endif; ?>
        </div>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>