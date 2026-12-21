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

$_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));

$categories = $db->query("
    SELECT category_id, category_name
    FROM categories
    WHERE category_status = 1
    ORDER BY category_name
")->fetchAll();

$error = '';

function validPrice(string $value): bool
{
    return preg_match('/^\d{1,5}(\.\d{1,2})?$/D', $value) === 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['admin_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $name = trim($_POST['product_name'] ?? '');
    $category = (int) ($_POST['category_id'] ?? 0);
    $type = $_POST['product_type'] ?? '';
    $material = trim($_POST['material_details'] ?? '');
    $description = trim($_POST['description'] ?? '');

    $selling = trim($_POST['selling_price'] ?? '');
    $rental = trim($_POST['daily_rental_price'] ?? '');
    $deposit = trim($_POST['security_deposit'] ?? '0');

    $retailStock = filter_var(
        $_POST['retail_stock'] ?? '0',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 65535]]
    );

    $rentalStock = filter_var(
        $_POST['rental_stock'] ?? '0',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 65535]]
    );

    $image = trim($_POST['image_path'] ?? '');
    $status = isset($_POST['availability_status']) ? 1 : 0;

    $categoryIds = array_map('intval', array_column($categories, 'category_id'));

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a valid product name.';
    } elseif (!in_array($category, $categoryIds, true)) {
        $error = 'Select a valid category.';
    } elseif (!in_array($type, ['retail', 'rental', 'both'], true)) {
        $error = 'Invalid product type.';
    } elseif (mb_strlen($material) > 255 || mb_strlen($description) > 1000) {
        $error = 'Product details are too long.';
    } elseif ($type !== 'rental' && !validPrice($selling)) {
        $error = 'Enter a valid selling price.';
    } elseif ($type !== 'retail' && !validPrice($rental)) {
        $error = 'Enter a valid rental price.';
    } elseif (!validPrice($deposit)) {
        $error = 'Invalid security deposit.';
    } elseif ($retailStock === false || $rentalStock === false) {
        $error = 'Invalid stock quantity.';
    } elseif ($image !== '' && (
        strlen($image) > 255 ||
        !preg_match('~^assets/css/images/products/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~iD', $image) ||
        !is_file(__DIR__ . '/../' . $image)
    )) {
        $error = 'Enter a valid existing product image path.';
    }

    if ($error === '') {

        try {
            $db->beginTransaction();

            $stmt = $db->prepare("
                INSERT INTO products (
                    category_id,
                    product_name,
                    product_type,
                    material_details,
                    description,
                    selling_price,
                    daily_rental_price,
                    security_deposit,
                    image_path,
                    availability_status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $category,
                $name,
                $type,
                $material,
                $description,
                $type === 'rental' ? null : $selling,
                $type === 'retail' ? null : $rental,
                $type === 'retail' ? 0 : $deposit,
                $image === '' ? 'assets/images/placeholder.jpg' : $image,
                $status
            ]);

            $productId = (int) $db->lastInsertId();

            $variant = $db->prepare("
                INSERT INTO product_variants (
                    product_id,
                    item_code,
                    size_label,
                    stock_quantity,
                    stock_category,
                    variant_status
                ) VALUES (?, ?, ?, ?, ?, 1)
            ");

            if ($type === 'retail' || $type === 'both') {
                $variant->execute([
                    $productId,
                    'MELI-' . $productId . '-RTL',
                    'One Size',
                    $retailStock,
                    'retail'
                ]);
            }

            if ($type === 'rental' || $type === 'both') {
                $variant->execute([
                    $productId,
                    'MELI-' . $productId . '-RNT',
                    'One Size',
                    $rentalStock,
                    'rental'
                ]);
            }

            logAdminAction(
                $db,
                (int) $_SESSION['user_id'],
                'products',
                $productId,
                'CREATE_PRODUCT',
                null,
                $name
            );

            $db->commit();

            header('Location: products.php');
            exit;

        } catch (Throwable $ex) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log($ex->getMessage());
            $error = 'Unable to add product. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Product | Meli Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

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
            background: #fff;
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
            <h1>Add Product</h1>
            <p>Create a new product for Meli's catalogue.</p>
        </div>

        <div class="admin-card">

            <h2>Product Information</h2>

            <?php if ($error !== ''): ?>
                <div class="error-message">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="product-form">

                <input type="hidden" name="csrf"
                       value="<?= e($_SESSION['admin_csrf']) ?>">

                <div class="form-field">
                    <label>Product Name</label>
                    <input type="text" name="product_name"
                           maxlength="100" required>
                </div>

                <div class="form-field">
                    <label>Category</label>
                    <select name="category_id" required>

                        <option value="">Select Category</option>

                        <?php foreach ($categories as $category): ?>

                            <option value="<?= e((string) $category['category_id']) ?>">
                                <?= e($category['category_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-field">
                    <label>Product Type</label>

                    <select name="product_type" id="product_type">
                        <option value="retail">Retail</option>
                        <option value="rental">Rental</option>
                        <option value="both">Both</option>
                    </select>
                </div>

                <div class="form-field">
                    <label>Material Details</label>
                    <input type="text" name="material_details"
                           maxlength="255">
                </div>

                <div class="form-field full-width">
                    <label>Description</label>
                    <textarea name="description" rows="4"
                              maxlength="1000"></textarea>
                </div>

                <div class="form-field" id="selling_field">
                    <label>Selling Price (RM)</label>
                    <input type="number" name="selling_price"
                           min="0" max="99999.99" step="0.01">
                </div>

                <div class="form-field" id="rental_field">
                    <label>Daily Rental Price (RM)</label>
                    <input type="number" name="daily_rental_price"
                           min="0" max="99999.99" step="0.01">
                </div>

                <div class="form-field" id="deposit_field">
                    <label>Security Deposit (RM)</label>
                    <input type="number" name="security_deposit"
                           min="0" max="99999.99" step="0.01" value="0">
                </div>

                <div class="form-field" id="retail_stock_field">
                    <label>Retail Stock</label>
                    <input type="number" name="retail_stock"
                           min="0" max="65535" value="0">
                </div>

                <div class="form-field" id="rental_stock_field">
                    <label>Rental Stock</label>
                    <input type="number" name="rental_stock"
                           min="0" max="65535" value="0">
                </div>

                <div class="form-field full-width">
                    <label>Product Image Path</label>
                    <input type="text" name="image_path"
                           placeholder="assets/css/images/products/example.jpg">
                </div>

                <div class="full-width">
                    <label>
                        <input type="checkbox"
                               name="availability_status" checked>
                        Active Product
                    </label>
                </div>

                <div class="form-actions full-width">

                    <button type="submit" class="save-button">
                        Save Product
                    </button>

                    <a href="products.php" class="cancel-button">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </main>

</div>

<script>
    const type = document.getElementById('product_type');

    function updateFields() {
        const retail = type.value !== 'rental';
        const rental = type.value !== 'retail';

        document.getElementById('selling_field').hidden = !retail;
        document.getElementById('retail_stock_field').hidden = !retail;

        document.getElementById('rental_field').hidden = !rental;
        document.getElementById('rental_stock_field').hidden = !rental;
        document.getElementById('deposit_field').hidden = !rental;

        document.querySelector('[name="selling_price"]').required = retail;
        document.querySelector('[name="daily_rental_price"]').required = rental;
    }

    type.addEventListener('change', updateFields);
    updateFields();
</script>

</body>
</html>
