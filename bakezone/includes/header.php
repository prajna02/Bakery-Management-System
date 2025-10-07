<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
    <title>BakeZone - <?= $pageTitle ?? 'Bakery Management' ?></title>
    <link rel="stylesheet" href="/bakezone/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <nav>
            <div class="logo">BakeZone</div>
            <ul>
                <?php if (isLoggedIn()): ?>
                    <li><a href="/bakezone/index.php">Home</a></li>
                    <?php if (isOwner()): ?>
                        <li><a href="/bakezone/admin/dashboard.php">Dashboard</a></li>
                        <li><a href="/bakezone/admin/products.php">Products</a></li>
                    <?php else: ?>
                        <li><a href="/bakezone/customer/browse.php">Browse</a></li>
                        <li><a href="/bakezone/customer/cart.php">cart items</a></li>

                        <li><a href="/bakezone/about.php">About</a></li>
                    <?php endif; ?>
                    <li><a href="/bakezone/logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="/bakezone/login.php">Login</a></li>
                    <li><a href="/bakezone/register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main>
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success"><?= $_SESSION['message'] ?></div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>