<?php
require_once __DIR__ . '/../config/auth.php';
?>

<header class="meli-header">

    <a href="index.php" class="meli-brand">

        <img src="assets/css/images/meli-logo.png"
             alt="Meli logo">

    </a>

    <nav class="meli-nav">

        <a href="index.php">Home</a>

        <a href="products.php">Catalogue</a>

        <a href="about.php">About Us</a>

        <a href="cart.php">Cart</a>

        <?php if (isLoggedIn()): ?>

            <?php if (($_SESSION['role'] ?? '') === 'member'): ?>

                <a href="profile.php">My Profile</a>

                <a href="orders.php">My Orders</a>

            <?php endif; ?>

            <form action="logout.php"
                  method="POST"
                  class="logout-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <button type="submit" class="logout-btn">
                    Logout
                </button>

            </form>

        <?php else: ?>

            <a href="login.php">Login</a>

            <a href="register.php">Register</a>

        <?php endif; ?>

    </nav>

</header>
