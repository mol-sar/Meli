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
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid product ID.');
}
$stmt = $db->prepare('SELECT product_id, product_name, availability_status FROM products WHERE product_id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Invalid security token.');
    }
    try {
        $db->beginTransaction();
        $stmt = $db->prepare('UPDATE products SET availability_status = 0 WHERE product_id = ? AND availability_status = 1');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 1) {
            $audit = $db->prepare('INSERT INTO admin_audit_logs (admin_id, target_type, target_id, action_type, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([(int) $_SESSION['user_id'], 'products', $id, 'DELETE_PRODUCT', 'Active', 'Hidden']);
        }
        $db->commit();
        header('Location: products.php');
        exit;
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($ex->getMessage());
        $error = 'Unable to deactivate product. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Product | Meli Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-layout">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-header">
            <h1>Delete Product</h1>
            <p>Deactivate an existing product.</p>
        </div>
        <div class="admin-card">
            <h2>Confirm Deactivation</h2>
            <?php if ($error !== ''): ?>
                <p role="alert" style="color: #8b0000;"><?= e($error) ?></p>
            <?php endif; ?>
            <p>Are you sure you want to deactivate this product?</p>
            <p><strong>Product ID:</strong> <?= e((string) $product['product_id']) ?></p>
            <p><strong>Product Name:</strong> <?= e((string) $product['product_name']) ?></p>
            <?php if ((int) $product['availability_status'] === 1): ?>
                <p style="color: #8b0000;">This product will be hidden from the public catalogue. Existing order records will not be deleted.</p>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <button type="submit" style="background: #800000; color: white; padding: 12px 20px; border: none; border-radius: 5px; cursor: pointer;">Confirm Delete</button>
                    <a href="products.php" style="margin-left: 15px;">Cancel</a>
                </form>
            <?php else: ?>
                <p>This product is already hidden.</p>
                <a href="products.php">Back to Products</a>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
