<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

requireAdmin();
$db = getDbConnection();

$sql = "
    SELECT
        p.*,
        c.category_name,
        COALESCE(v.rental_stock, 0) AS rental_stock,
        COALESCE(v.retail_stock, 0) AS retail_stock
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.category_id
    LEFT JOIN (
        SELECT
            product_id,
            SUM(CASE
                WHEN stock_category = 'rental'
                THEN stock_quantity ELSE 0
            END) AS rental_stock,
            SUM(CASE
                WHEN stock_category = 'retail'
                THEN stock_quantity ELSE 0
            END) AS retail_stock
        FROM product_variants
        WHERE variant_status = 1
        GROUP BY product_id
    ) v ON v.product_id = p.product_id
    ORDER BY p.product_id DESC
";

$products = $db->query($sql)->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Product Management | Meli Admin</title>

    <link rel="stylesheet"
      href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-header">
            <h1>Product Management</h1>
            <p>Manage Meli's products, prices and stock.</p>
        </div>

        <div class="admin-card">

            <div class="product-toolbar">
    <h2>All Products (<?= count($products) ?>)</h2>

    <a href="product-add.php" class="btn-add">
        + Add Product
    </a>
</div>

            <div style="overflow-x: auto;">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Selling Price</th>
                            <th>Rental Price / Day</th>
                            <th>Retail Stock</th>
                            <th>Rental Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($products as $product): ?>

                        <tr>

                            <td>
                                <?= e((string) $product['product_id']) ?>
                            </td>

                            <td>
                                <?= e($product['product_name']) ?>
                            </td>

                            <td>
                                <?= e((string) ($product['category_name'] ?? 'Uncategorized')) ?>
                            </td>

                            <td>
                                <?= e(ucfirst($product['product_type'])) ?>
                            </td>

                            <td>
                                <?= $product['selling_price'] !== null
                                    ? 'RM ' . number_format((float) $product['selling_price'], 2)
                                    : '-' ?>
                            </td>

                            <td>
                                <?= $product['daily_rental_price'] !== null
                                    ? 'RM ' . number_format((float) $product['daily_rental_price'], 2)
                                    : '-' ?>
                            </td>

                            <td>
                                <?= e((string) $product['retail_stock']) ?>
                            </td>

                            <td>
                                <?= e((string) $product['rental_stock']) ?>
                            </td>

                            <td>
                                <?php if ($product['availability_status'] == 1): ?>

                                    <span class="status-active">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="status-inactive">
                                        Hidden
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="product-actions">

                                    <a class="btn-edit"
                                       href="product-edit.php?id=<?= (int) $product['product_id'] ?>">
                                        Edit
                                    </a>

                                    <a class="btn-stock"
                                       href="product-stock.php?id=<?= (int) $product['product_id'] ?>">
                                        Stock
                                    </a>

                                    <?php if ($product['availability_status'] == 1): ?>
                                        <a class="btn-delete"
                                           href="product-delete.php?id=<?= (int) $product['product_id'] ?>">
                                            Delete
                                        </a>
                                    <?php endif; ?>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="10">
                                No products found.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>

</body>
</html>