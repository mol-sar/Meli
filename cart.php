<?php
declare(strict_types=1);

require_once __DIR__ . '/app/CartService.php';
meli_start_session();

$pdo = getDbConnection();
$userId = meli_current_user_id();
$cartId = meli_get_or_create_cart_id($pdo, $userId, session_id());
$cart = meli_fetch_cart_items($pdo, $cartId);
$csrf = meli_csrf_token();

$flash = $_SESSION['cart_flash'] ?? null;
$error = $_SESSION['cart_error'] ?? null;
unset($_SESSION['cart_flash'], $_SESSION['cart_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | Meli</title>
    <link rel="stylesheet" href="/meli/assets/css/meli.css">
    <style>
        
.cart-container,
.cart-card {
    background: transparent;
    border: none;
    box-shadow: none;
    padding: 40px 20px;
}


.cart-container h1,
.cart-container h2 {
    color: #5c0d11;
}


.btn-browse,
.cart-btn,
.btn-primary {
    background-color: #6b1014;
    color: #ffffff;
    border: none;
    border-radius: 6px;
    padding: 12px 28px;
    font-weight: 500;
    text-decoration: none;
    display: inline-block;
    transition: background-color 0.2s ease;
}

.btn-browse:hover,
.cart-btn:hover,
.btn-primary:hover {
    background-color: #4f0b0e;
}
        
    </style>
</head>
<body>
<?php if (file_exists(__DIR__ . '/partials/header.php')) { include __DIR__ . '/partials/header.php'; } ?>

<main class="meli-cart-wrap">
    <h1>Your Shopping Cart</h1>

    <?php if ($flash): ?>
        <div class="meli-alert meli-alert-ok"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="meli-alert meli-alert-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($cart['items'])): ?>
        <p>Your cart is currently empty.</p>
        <a href="/meli/products.php" class="meli-btn">Browse Sarawak Crafts</a>
    <?php else: ?>
        <table class="meli-cart-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Type &amp; Variant</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Line Total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($cart['items'] as $item): ?>
                <?php $maxStock = max(1, min(9999, (int) $item['stock_quantity'])); ?>
                <tr>
                    <td>
                        <div style="display:flex;gap:12px;align-items:center;">
                            <img
                                src="/meli/<?= htmlspecialchars(ltrim((string) ($item['image_path'] ?? 'assets/images/meli-logo.png'), '/')) ?>"
                                alt="<?= htmlspecialchars($item['product_name']) ?>"
                                class="meli-thumb"
                                onerror="this.onerror=null;this.src='/meli/assets/images/meli-logo.png';"
                            >
                            <div>
                                <strong><?= htmlspecialchars($item['product_name']) ?></strong><br>
                                <small>Max stock: <?= (int) $item['stock_quantity'] ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?= htmlspecialchars(strtoupper($item['order_type'])) ?> · Size: <?= htmlspecialchars($item['size_label']) ?>
                        <?php if ($item['order_type'] === 'rental' && !empty($item['rental_start_date'])): ?>
                            <br><small><?= htmlspecialchars($item['rental_start_date']) ?> to <?= htmlspecialchars($item['rental_end_date']) ?> (<?= (int) $item['rental_days'] ?> day/s)</small>
                            <?php if ((float) $item['line_deposit'] > 0): ?>
                                <br><small>Deposit: RM <?= number_format((float) $item['line_deposit'], 2) ?></small>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        RM <?= number_format((float) $item['unit_price'], 2) ?>
                        <?= $item['order_type'] === 'rental' ? ' / day' : '' ?>
                    </td>
                    <td>
                        <form method="POST" action="/meli/cart_action.php" style="display:flex;gap:6px;align-items:center;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                            <input
                                type="number"
                                name="quantity"
                                class="meli-qty-input"
                                min="1"
                                max="<?= $maxStock ?>"
                                value="<?= (int) $item['quantity'] ?>"
                                required
                            >
                            <button type="submit" class="meli-btn meli-btn-ghost">Update</button>
                        </form>
                    </td>
                    <td><strong>RM <?= number_format((float) $item['line_total'], 2) ?></strong></td>
                    <td>
                        <form method="POST" action="/meli/cart_action.php">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                            <button type="submit" class="meli-btn meli-btn-ghost">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <aside class="meli-summary">
            <div class="meli-summary-row">
                <span>Subtotal</span>
                <span>RM <?= number_format($cart['subtotal'], 2) ?></span>
            </div>
            <div class="meli-summary-row">
                <span>Security Deposit</span>
                <span>RM <?= number_format($cart['total_deposit'], 2) ?></span>
            </div>
            <div class="meli-summary-row meli-summary-total">
                <span>Total Due</span>
                <span>RM <?= number_format($cart['grand_total'], 2) ?></span>
            </div>
            <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;">
                <a href="/meli/products.php" class="meli-btn meli-btn-ghost">Continue Shopping</a>
                <a href="/meli/checkout.php" class="meli-btn">Proceed to Checkout</a>
            </div>
        </aside>
    <?php endif; ?>
</main>
</body>
</html>