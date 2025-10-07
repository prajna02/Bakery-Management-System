<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Browse Products';

if (!isCustomer()) {
    header('Location: /bakezone/login.php');
    exit;
}

// Initialize search variable
$search = $_GET['search'] ?? '';

// Get available products with search
function getFilteredProducts($search = '') {
    try {
        $query = "SELECT * FROM products WHERE available = TRUE";
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $query .= " AND (name LIKE ? OR description LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
        }
        
        $query .= " ORDER BY name";
        return executeQuery($query, $params, $types);
    } catch (Exception $e) {
        error_log("Products error: " . $e->getMessage());
        $_SESSION['error'] = "Error loading products";
        return false;
    }
}

$products_result = getFilteredProducts($search);
$products = $products_result ? $products_result->fetch_all(MYSQLI_ASSOC) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid form submission";
        header('Location: browse.php');
        exit;
    }

    $productId = (int)$_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    if ($quantity < 1 || $quantity > 10) {
        $_SESSION['error'] = "Quantity must be between 1 and 10";
        header('Location: browse.php');
        exit;
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $productExists = false;
    $productAvailable = false;
    foreach ($products as $product) {
        if ($product['id'] == $productId) {
            $productExists = true;
            $productAvailable = $product['available'];
            break;
        }
    }
    
    if (!$productExists) {
        $_SESSION['error'] = "Invalid product";
        header('Location: browse.php');
        exit;
    }

    if (!$productAvailable) {
        $_SESSION['error'] = "This product is currently not available";
        header('Location: browse.php');
        exit;
    }

    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['product_id'] == $productId) {
            $newQuantity = $item['quantity'] + $quantity;
            if ($newQuantity > 10) {
                $_SESSION['error'] = "Maximum quantity per product is 10";
                header('Location: browse.php');
                exit;
            }
            $item['quantity'] = $newQuantity;
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $_SESSION['cart'][] = [
            'product_id' => $productId,
            'quantity' => $quantity
        ];
    }
    
    $_SESSION['message'] = "Product added to cart!";
    header('Location: /bakezone/customer/cart.php');
    exit;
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
    .search-container {
        background: white;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }
    
    .search-form {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
    }
    
    .search-input {
        flex: 1;
        min-width: 300px;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1rem;
    }
    
    .search-btn {
        background: #e67e22;
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 4px;
        cursor: pointer;
        font-size: 1rem;
        white-space: nowrap;
    }
    
    .search-btn:hover { background: #d35400; }
    
    .clear-btn {
        background: #95a5a6;
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 4px;
        cursor: pointer;
        font-size: 1rem;
        text-decoration: none;
        display: inline-block;
        white-space: nowrap;
    }
    
    .clear-btn:hover { background: #7f8c8d; }
    
    .search-results-info {
        margin: 1rem 0;
        color: #666;
        font-style: italic;
    }

    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 2rem;
        padding: 2rem 0;
    }
    
    .product-card {
        background: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
        display: flex;
        flex-direction: column;
        min-height: 400px;
        margin-bottom: 1.5rem;
    }
    
    .product-card:hover { transform: translateY(-5px); }
    
    .product-image {
        height: 180px;
        overflow: hidden;
        flex-shrink: 0;
    }
    
    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }
    
    .product-card:hover .product-image img {
        transform: scale(1.05);
    }
    
    .product-info {
        padding: 1.2rem;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        justify-content: space-between;
    }
    
    .product-text { flex-grow: 1; }

    .product-info h3 {
        margin: 0 0 0.4rem 0;
        font-size: 1.1rem;
        color: #333;
    }
    
    .product-info p {
        margin: 0 0 0.4rem 0;
        color: #666;
        font-size: 0.9rem;
        line-height: 1.3;
    }

    .read-more {
        color: #e67e22;
        cursor: pointer;
        font-weight: bold;
        font-size: 0.85rem;
        text-decoration: underline;
    }
    
    .price {
        font-weight: bold;
        color: #e67e22;
        font-size: 1.1rem;
        margin-bottom: 0.4rem;
        display: block;
    }
    
    .availability {
        margin-bottom: 0.8rem;
        font-size: 0.9rem;
    }
    
    .available { color: #27ae60; font-weight: bold; }
    .not-available { color: #e74c3c; font-weight: bold; font-style: italic; }
    
    .add-to-cart-form {
        display: flex;
        gap: 0.5rem;
        align-items: center;
        margin-top: auto;
    }
    
    .add-to-cart-form input[type="number"] {
        width: 55px;
        padding: 0.4rem;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .add-to-cart-form button {
        background: #e67e22;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 4px;
        cursor: pointer;
        flex-grow: 1;
        font-size: 1rem;
    }
    
    .add-to-cart-form button:hover { background: #d35400; }
    .add-to-cart-form button:disabled { background: #95a5a6; cursor: not-allowed; }

    .no-products { text-align: center; padding: 2rem; color: #666; }
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<main class="container">
    <h1>Browse Our Products</h1>
    
    <div class="search-container">
        <form method="GET" class="search-form">
            <input type="text" name="search" class="search-input" 
                   placeholder="Search products by name or description..." 
                   value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="search-btn">Search</button>
            <?php if (!empty($search)): ?>
                <a href="/bakezone/customer/browse.php" class="clear-btn">Clear Search</a>
            <?php endif; ?>
        </form>
        
        <?php if (!empty($search)): ?>
            <div class="search-results-info">
                Showing results for '<strong><?= htmlspecialchars($search) ?></strong>' 
                (<?= count($products) ?> products found)
            </div>
        <?php endif; ?>
    </div>
    
    <?php if (empty($products)): ?>
        <div class="no-products">
            <p>No products found matching your criteria.</p>
            <?php if (!empty($search)): ?>
                <p><a href="/bakezone/customer/browse.php">View all products</a></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): 
                $desc = htmlspecialchars($product['description']);
                $shortDesc = strlen($desc) > 80 ? substr($desc, 0, 80) . "..." : $desc;
            ?>
            <div class="product-card">
                <div class="product-image">
                    <img src="<?= getProductImage($product['image_path'] ?? '') ?>" 
                         alt="<?= htmlspecialchars($product['name']) ?>">
                </div>
                <div class="product-info">
                    <div class="product-text">
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p class="desc-short"><?= $shortDesc ?></p>
                        <?php if(strlen($desc) > 80): ?>
                            <p class="desc-full" style="display:none;"><?= $desc ?></p>
                            <span class="read-more" onclick="toggleDesc(this)">Read More</span>
                        <?php endif; ?>
                        <span class="price">₹<?= number_format($product['price'], 2) ?></span>
                        <div class="availability">
                            <?php if ($product['available']): ?>
                                <span class="available">✓ In Stock</span>
                            <?php else: ?>
                                <span class="not-available">⨯ Currently Not Available</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <form method="POST" class="add-to-cart-form">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <input type="number" name="quantity" value="1" min="1" max="10" <?= !$product['available'] ? 'disabled' : '' ?>>
                        <button type="submit" name="add_to_cart" class="btn" <?= !$product['available'] ? 'disabled' : '' ?>>
                            <?= $product['available'] ? 'Add to Cart' : 'Out of Stock' ?>
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
function toggleDesc(el) {
    const shortP = el.previousElementSibling.previousElementSibling; // short description
    const fullP = el.previousElementSibling; // full description
    if (fullP.style.display === "none") {
        fullP.style.display = "block";
        shortP.style.display = "none";
        el.textContent = "Show Less";
    } else {
        fullP.style.display = "none";
        shortP.style.display = "block";
        el.textContent = "Read More";
    }
}
</script>
</body>
</html>
