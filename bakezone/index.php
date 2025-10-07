<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';

$pageTitle = 'Home';

// Only fetch featured products if user is logged in
if (isLoggedIn()) {
    try {
        $featuredProducts = executeQuery(
            "SELECT * FROM products WHERE available = TRUE ORDER BY RAND() LIMIT 4"
        );
    } catch (Exception $e) {
        error_log("Featured products error: " . $e->getMessage());
        $_SESSION['error'] = "Error loading featured products";
        $featuredProducts = false;
    }
}
?>

<div class="hero">
    <div class="hero-content">
        <h1>Welcome to BakeZone</h1>
        <p>A taste of home in every treat</p>
        <?php if (!isLoggedIn()): ?>
            <div class="hero-buttons">
                <a href="/bakezone/register.php" class="btn btn-large">Register</a>
                <a href="/bakezone/login.php" class="btn btn-large btn-outline">Login</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (isLoggedIn()): ?>
    <section class="featured-products">
        <h2>Featured Items</h2>
        <?php if ($featuredProducts && $featuredProducts->num_rows > 0): ?>
        <div class="product-grid">
            <?php while ($product = $featuredProducts->fetch_assoc()): ?>
            <div class="product-card">
                <div class="product-image">
    <?php 
    $imgPath = getProductImage($product['image_path'] ?? '');
    echo "<!-- Debug: $imgPath -->";
    ?>
    <img src="<?= $imgPath ?>" alt="<?= htmlspecialchars($product['name']) ?>">
</div>
                <h3><?= htmlspecialchars($product['name']) ?></h3>
                <p class="price">₹<?= number_format($product['price'], 2) ?></p>
                
                <!-- Availability Status -->
                <div class="availability">
                    <?php if ($product['available']): ?>
                        <span class="available">✓ In Stock</span>
                    <?php else: ?>
                        <span class="not-available">⨯ Currently Not Available</span>
                    <?php endif; ?>
                </div>
                
                <?php if (isCustomer()): ?>
                    <form method="POST" action="/bakezone/customer/add_to_cart.php">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <button type="submit" class="btn" <?= !$product['available'] ? 'disabled' : '' ?>>
                            <?= $product['available'] ? 'Add to Cart' : 'Out of Stock' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
            <p>No featured products available at this time</p>
        <?php endif; ?>
    </section>

    <section class="quick-actions">
        <h2>Quick Actions</h2>
        <div class="action-grid">
            <?php if (isCustomer()): ?>
                <a href="/bakezone/customer/browse.php" class="action-card">
                    <h3>Browse Products</h3>
                    <p>View all available bakery items</p>
                </a>
                <a href="/bakezone/customer/orders.php" class="action-card">
                    <h3>My Orders</h3>
                    <p>View your order history</p>
                </a>
                <!--<a href="/bakezone/customer/request.php" class="action-card">
                    <h3>Request Item</h3>
                    <p>Ask for unavailable products</p>
                </a>-->
            <?php else: ?>
                <a href="/bakezone/admin/products.php" class="action-card">
                    <h3>Manage Products</h3>
                    <p>Add/edit bakery items</p>
                </a>
                <a href="/bakezone/admin/orders.php" class="action-card">
                    <h3>View Orders</h3>
                    <p>Process customer orders</p>
                </a>
                <a href="/bakezone/admin/request.php" class="action-card">
                    <h3>Item Requests</h3>
                    <p>Manage customer requests</p>
                </a>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>