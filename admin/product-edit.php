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

$_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid product ID.');
}

$stmt = $db->prepare("
    SELECT * FROM products
    WHERE product_id = ?
");

$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

$categories = $db->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
")->fetchAll();

$error = '';
$type = $product['product_type'];

function validEditPrice(string $value): bool
{
    return preg_match('/^\d{1,5}(\.\d{1,2})?$/D', $value) === 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['admin_csrf'],
        (string) ($_POST['csrf'] ?? '')
    )) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $name = trim($_POST['product_name'] ?? '');
    $category = (int) ($_POST['category_id'] ?? 0);
    $material = trim($_POST['material_details'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $selling = trim($_POST['selling_price'] ?? '');
    $rental = trim($_POST['daily_rental_price'] ?? '');
    $deposit = trim($_POST['security_deposit'] ?? '0');

    $status = isset($_POST['availability_status']) ? 1 : 0;

    $categoryIds = array_map(
        'intval',
        array_column($categories, 'category_id')
    );

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a valid product name.';
    } elseif (!in_array($category, $categoryIds, true)) {
        $error = 'Select a valid category.';
    } elseif (mb_strlen($material) > 255 ||
              mb_strlen($description) > 1000) {
        $error = 'Product details are too long.';
    } elseif ($type !== 'rental' && !validEditPrice($selling)) {
        $error = 'Invalid selling price.';
    } elseif ($type !== 'retail' && !validEditPrice($rental)) {
        $error = 'Invalid rental price.';
    } elseif ($type !== 'retail' && !validEditPrice($deposit)) {
        $error = 'Invalid security deposit.';
    }

    if ($error === '') {

        try {
            $db->beginTransaction();

            // Lock the current row so the audit reflects the actual previous values.
            $beforeStmt = $db->prepare("SELECT * FROM products WHERE product_id = ? FOR UPDATE");
            $beforeStmt->execute([$id]);
            $before = $beforeStmt->fetch();
            if (!$before || $before['product_type'] !== $type) {
                throw new RuntimeException('Product changed or no longer exists.');
            }

            $update = $db->prepare("
                UPDATE products
                SET
                    product_name = ?,
                    category_id = ?,
                    material_details = ?,
                    description = ?,
                    selling_price = ?,
                    daily_rental_price = ?,
                    security_deposit = ?,
                    availability_status = ?
                WHERE product_id = ?
            ");

            $update->execute([
                $name,
                $category,
                $material,
                $description,
                $type === 'rental'
                    ? $before['selling_price'] : $selling,
                $type === 'retail'
                    ? $before['daily_rental_price'] : $rental,
                $type === 'retail'
                    ? $before['security_deposit'] : $deposit,
                $status,
                $id
            ]);

            // Read the saved values, including database-normalized prices.
            $afterStmt = $db->prepare("SELECT * FROM products WHERE product_id = ?");
            $afterStmt->execute([$id]);
            $after = $afterStmt->fetch();
            if (!$after) {
                throw new RuntimeException('Updated product not found.');
            }

            $audit = $db->prepare("
                INSERT INTO admin_audit_logs (
                    admin_id, target_type, target_id, action_type,
                    old_value, new_value
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");

            $fields = [
                'product_name', 'category_id', 'material_details',
                'description', 'selling_price', 'daily_rental_price',
                'security_deposit', 'availability_status'
            ];

            foreach ($fields as $field) {
                $old = $before[$field];
                $new = $after[$field];
                if ($old === $new) {
                    continue;
                }

                // Split long values into numbered parts to fit VARCHAR(255).
                $oldText = $old === null ? null : (string) $old;
                $newText = $new === null ? null : (string) $new;
                $length = max(mb_strlen($oldText ?? ''), mb_strlen($newText ?? ''));
                $parts = max(1, (int) ceil($length / 180));
                for ($part = 0; $part < $parts; $part++) {
                    $prefix = $field . ($parts > 1 ? ' [' . ($part + 1) . '/' . $parts . ']' : '') . ': ';
                    $audit->execute([
                        (int) $_SESSION['user_id'],
                        'products',
                        $id,
                        'UPDATE_PRODUCT',
                        $oldText === null ? null : $prefix . mb_substr($oldText, $part * 180, 180),
                        $newText === null ? null : $prefix . mb_substr($newText, $part * 180, 180)
                    ]);
                }
            }

            $db->commit();

            header('Location: products.php');
            exit;

        } catch (Throwable $ex) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log($ex->getMessage());

            $error = 'Unable to update product. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Product | Meli Admin</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">

    <style>
        .product-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .form-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-field label {
            font-weight: 600;
        }

        .form-field input,
        .form-field select,
        .form-field textarea {
            padding: 12px;
            border: 1px solid #ccc6b9;
            border-radius: 6px;
            background: white;
            font: inherit;
            width: 100%;
            box-sizing: border-box;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .save-button {
            background: #780d0d;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .cancel-button {
            color: #780d0d;
            text-decoration: none;
            padding: 12px;
        }

        .error-message {
            background: #fbe5e5;
            color: #9c2020;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        @media (max-width: 700px) {
            .product-form {
                grid-template-columns: 1fr;
            }
        }
    </style>

</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-header">
            <h1>Edit Product</h1>
            <p>Update existing product information.</p>
        </div>

        <div class="admin-card">

            <h2>
                Product #<?= e((string) $id) ?>
            </h2>

            <?php if ($error !== ''): ?>

                <div class="error-message">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" class="product-form">

                <input type="hidden"
                       name="csrf"
                       value="<?= e($_SESSION['admin_csrf']) ?>">

                <div class="form-field">

                    <label>Product Name</label>

                    <input type="text"
                           name="product_name"
                           maxlength="100"
                           value="<?= e((string) $product['product_name']) ?>"
                           required>

                </div>

                <div class="form-field">

                    <label>Category</label>

                    <select name="category_id" required>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= e((string) $category['category_id']) ?>"
                                <?= $category['category_id'] == $product['category_id']
                                    ? 'selected' : '' ?>>

                                <?= e((string) $category['category_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-field">

                    <label>Product Type</label>

                    <input type="text"
                           value="<?= e(ucfirst($type)) ?>"
                           readonly>

                </div>

                <div class="form-field">

                    <label>Material Details</label>

                    <input type="text"
                           name="material_details"
                           maxlength="255"
                           value="<?= e((string) ($product['material_details'] ?? '')) ?>">

                </div>

                <div class="form-field full-width">

                    <label>Description</label>

                    <textarea name="description"
                              rows="4"
                              maxlength="1000"><?= e((string) ($product['description'] ?? '')) ?></textarea>

                </div>

                <?php if ($type !== 'rental'): ?>

                    <div class="form-field">

                        <label>Selling Price (RM)</label>

                        <input type="number"
                               name="selling_price"
                               min="0"
                               max="99999.99"
                               step="0.01"
                               value="<?= e((string) $product['selling_price']) ?>"
                               required>

                    </div>

                <?php endif; ?>

                <?php if ($type !== 'retail'): ?>

                    <div class="form-field">

                        <label>Daily Rental Price (RM)</label>

                        <input type="number"
                               name="daily_rental_price"
                               min="0"
                               max="99999.99"
                               step="0.01"
                               value="<?= e((string) $product['daily_rental_price']) ?>"
                               required>

                    </div>

                    <div class="form-field">

                        <label>Security Deposit (RM)</label>

                        <input type="number"
                               name="security_deposit"
                               min="0"
                               max="99999.99"
                               step="0.01"
                               value="<?= e((string) ($product['security_deposit'] ?? 0)) ?>"
                               required>

                    </div>

                <?php endif; ?>

                <div class="full-width">

                    <label>

                        <input type="checkbox"
                               name="availability_status"
                               <?= $product['availability_status'] == 1
                                   ? 'checked' : '' ?>>

                        Active Product

                    </label>

                </div>

                <div class="form-actions full-width">

                    <button type="submit" class="save-button">
                        Save Changes
                    </button>

                    <a href="products.php" class="cancel-button">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </main>

</div>

</body>
</html>
