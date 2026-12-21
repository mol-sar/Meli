<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/audit.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

requireAdmin();

$db = getDbConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('Invalid product ID.');
}

$stmt = $db->prepare(
    "SELECT * FROM products WHERE product_id = ?"
);

$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

$stmt = $db->prepare(
    "SELECT * FROM product_variants
     WHERE product_id = ?
     AND variant_status = 1"
);

$stmt->execute([$id]);
$variants = $stmt->fetchAll();

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        (string) ($_POST['csrf_token'] ?? '')
    )) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $stocks = $_POST['stock'] ?? [];

    try {

        if (!is_array($stocks)) {
            throw new RuntimeException('Invalid stock data.');
        }

        $db->beginTransaction();

        // Retrieve and lock current stock records.
        $stmt = $db->prepare(
            "SELECT * FROM product_variants
             WHERE product_id = ?
             AND variant_status = 1
             FOR UPDATE"
        );

        $stmt->execute([$id]);
        $variants = $stmt->fetchAll();

        $update = $db->prepare(
            "UPDATE product_variants
             SET stock_quantity = ?
             WHERE variant_id = ?
             AND product_id = ?
             AND variant_status = 1"
        );

        // Prepare audit log insertion.
        $audit = $db->prepare(
            "INSERT INTO admin_audit_logs
            (
                admin_id,
                target_type,
                target_id,
                action_type,
                old_value,
                new_value
            )
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        foreach ($variants as $variant) {

            $variantId = (int) $variant['variant_id'];
            $oldQuantity = (int) $variant['stock_quantity'];
            $stockCategory = (string) $variant['stock_category'];

            $quantity = filter_var(
                $stocks[$variantId] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($quantity === false || $quantity < 0) {
                throw new RuntimeException(
                    'Stock must be a non-negative integer.'
                );
            }

            // Skip unchanged stock quantities.
            if ($oldQuantity === $quantity) {
                continue;
            }

            // Update stock quantity.
            $update->execute([
                $quantity,
                $variantId,
                $id
            ]);

            // Record old and new stock quantities.
            $audit->execute([
                (int) $_SESSION['user_id'],
                'products',
                $id,
                'UPDATE_STOCK',
                "Variant {$variantId} ({$stockCategory}): {$oldQuantity}",
                "Variant {$variantId} ({$stockCategory}): {$quantity}"
            ]);
        }

        $db->commit();

        header('Location: products.php');
        exit;

    } catch (Throwable $ex) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        error_log($ex->getMessage());
        $error = 'Unable to update stock. Check the quantities.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Stock Management | Meli Admin</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">

    <style>
        .stock-input {
            width: 110px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .save-btn {
            background: #800000;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .form-actions {
            margin-top: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .error-message {
            color: #800000;
            background: #ffe5e5;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
    </style>

</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-header">

            <h1>Stock Management</h1>

            <p>Manage retail and rental stock quantities.</p>

        </div>

        <div class="admin-card">

            <h2>
                <?= e((string) $product['product_name']) ?>
            </h2>

            <p>
                Product ID:
                <?= e((string) $product['product_id']) ?>
            </p>

            <?php if ($error !== ''): ?>

                <div class="error-message">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <?php if (empty($variants)): ?>

                <p>No active stock variants found.</p>

                <a href="products.php">
                    Back to Product Management
                </a>

            <?php else: ?>

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION['csrf_token']) ?>">

                    <div style="overflow-x: auto;">

                        <table class="admin-table">

                            <thead>
                                <tr>
                                    <th>Variant ID</th>
                                    <th>Stock Category</th>
                                    <th>Current Stock</th>
                                    <th>New Stock</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($variants as $variant): ?>

                                <tr>

                                    <td>
                                        <?= e((string) $variant['variant_id']) ?>
                                    </td>

                                    <td>
                                        <?= e(ucfirst((string) $variant['stock_category'])) ?>
                                    </td>

                                    <td>
                                        <?= e((string) $variant['stock_quantity']) ?>
                                    </td>

                                    <td>

                                        <input
                                            class="stock-input"
                                            type="number"
                                            name="stock[<?= (int) $variant['variant_id'] ?>]"
                                            value="<?= (int) $variant['stock_quantity'] ?>"
                                            min="0"
                                            step="1"
                                            required>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="form-actions">

                        <button type="submit"
                                class="save-btn">
                            Save Stock
                        </button>

                        <a href="products.php">
                            Cancel
                        </a>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </main>

</div>

</body>
</html>