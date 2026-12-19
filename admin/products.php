<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admin privileges required.');
}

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

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Product Management | Meli Admin</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">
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

            <h2>All Products (<?= count($products) ?>)</h2>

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
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($products as $product): ?>

                        <tr>

                            <td>
                                <?= e($product['product_id']) ?>
                            </td>

                            <td>
                                <?= e($product['product_name']) ?>
                            </td>

                            <td>
                                <?= e($product['category_name']) ?>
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
                                <?= e($product['retail_stock']) ?>
                            </td>

                            <td>
                                <?= e($product['rental_stock']) ?>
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

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="9">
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