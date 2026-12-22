<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$menuItems = [
    'index.php' => 'Dashboard',
    'categories.php' => 'Category Management',
    'products.php' => 'Product Management',
    'members.php' => 'Member Management',
    'orders.php' => 'Order Management',
    'audit-logs.php' => 'Audit Logs'
];
?>

<aside class="admin-sidebar">

    <div class="sidebar-brand">
        <img
            src="../assets/css/images/meli-logo.png"
            alt="Meli Logo"
            style="width: 130px; height: auto;"
        >
        <p>Administration Panel</p>
    </div>

    <nav class="sidebar-nav">

        <?php foreach ($menuItems as $page => $label): ?>

            <a href="<?= htmlspecialchars($page) ?>"
               class="<?= $currentPage === $page ? 'active' : '' ?>">

                <?= htmlspecialchars($label) ?>

            </a>

        <?php endforeach; ?>

        <a href="../profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>"> </a>

    </nav>

    <div class="sidebar-footer">
        <a href="../index.php">Back to Website</a>
        <p>&copy; <?= date('Y') ?> Meli</p>
    </div>

</aside>