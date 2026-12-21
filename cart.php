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
    <link rel="stylesheet" href="assets/css/meli.css?v=2">
    <style>
        body {
            background-color: #f6f1e7;
            color: #2c1e1c;
        }
        .meli-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 12px 24px;
            background-color: #f6f1e7;
            border-bottom: 1px solid #e2d8c8;
        }

        .meli-brand {
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
        }

        .meli-brand img {
            height: 42px !important;
            width: auto !important;
            max-width: 180px !important;
            object-fit: contain;
            display: block;
        }

        .meli-nav {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .meli-cart-wrap {
            max-width: 1160px;
            margin: 0 auto;
            padding: 48px 24px 72px;
        }

        .meli-cart-eyebrow {
            font-size: 0.78rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #7c6f64;
            margin: 0 0 8px;
        }

        .meli-cart-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(2rem, 3vw, 2.6rem);
            color: #5c0d11;
            margin: 0 0 8px;
            line-height: 1.15;
        }

        .meli-cart-subtitle {
            color: #5e5148;
            font-size: 0.98rem;
            margin: 0 0 32px;
        }

        .meli-alert {
            padding: 12px 18px;
            border-radius: 4px;
            margin-bottom: 24px;
            font-size: 0.94rem;
            border: 1px solid transparent;
        }

        .meli-alert-ok {
            background-color: #f3f8f2;
            border-color: #b7d3b0;
            color: #275321;
        }

        .meli-alert-err {
            background-color: #fdf2f2;
            border-color: #e4b7b7;
            color: #7b1818;
        }

        .meli-cart-layout {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 28px;
            align-items: start;
        }

        .meli-cart-card,
        .meli-summary {
            background-color: #ffffff;
            border: 1px solid #e2d8c8;
            padding: 28px;
        }

        .meli-empty-state {
            background-color: #ffffff;
            border: 1px solid #e2d8c8;
            padding: 56px 24px;
            text-align: center;
        }

        .meli-empty-state p {
            color: #5e5148;
            font-size: 1.05rem;
            margin: 0 0 24px;
        }

        .meli-cart-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meli-cart-table th {
            text-align: left;
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #7c6f64;
            font-weight: 600;
            padding: 0 12px 14px 0;
            border-bottom: 1px solid #e2d8c8;
        }

        .meli-cart-table td {
            padding: 20px 12px 20px 0;
            border-bottom: 1px solid #efe8dc;
            vertical-align: middle;
            font-size: 0.94rem;
            color: #3a2b28;
        }

        .meli-cart-table tr:last-child td {
            border-bottom: none;
            padding-bottom: 4px;
        }

        .meli-item-info {
            display: flex;
            gap: 14px;
            align-items: center;
        }

        .meli-thumb {
            width: 72px;
            height: 72px;
            object-fit: cover;
            background-color: #e9e0d2;
            border: 1px solid #e2d8c8;
            flex-shrink: 0;
        }

        .meli-item-name {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1rem;
            color: #2c1e1c;
            display: block;
            margin-bottom: 4px;
        }

        .meli-meta {
            font-size: 0.82rem;
            color: #7c6f64;
            line-height: 1.45;
        }

        .meli-badge {
            display: inline-block;
            font-size: 0.7rem;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 2px 8px;
            border: 1px solid #d5c7b2;
            color: #5c0d11;
            background-color: #faf6f0;
            margin-right: 6px;
        }

        .meli-qty-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .meli-qty-input {
            width: 60px;
            padding: 7px 8px;
            border: 1px solid #cfc4b4;
            border-radius: 3px;
            background-color: #ffffff;
            color: #2c1e1c;
            font-size: 0.92rem;
            text-align: center;
        }

        .meli-btn {
            background-color: #6b1014;
            color: #ffffff;
            border: 1px solid #6b1014;
            border-radius: 4px;
            padding: 11px 22px;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            text-align: center;
            transition: background-color 0.2s ease, border-color 0.2s ease;
        }

        .meli-btn:hover {
            background-color: #4f0b0e;
            border-color: #4f0b0e;
        }

        .meli-btn-ghost {
            background-color: transparent;
            color: #5c0d11;
            border: 1px solid #cfc4b4;
            padding: 8px 14px;
            font-size: 0.84rem;
        }

        .meli-btn-ghost:hover {
            background-color: #f6f1e7;
            border-color: #5c0d11;
            color: #4f0b0e;
        }

        .meli-summary h2 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.3rem;
            color: #5c0d11;
            margin: 0 0 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2d8c8;
        }

        .meli-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.94rem;
            color: #4e4038;
            margin-bottom: 12px;
        }

        .meli-summary-total {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #e2d8c8;
            font-size: 1.08rem;
            font-weight: 700;
            color: #2c1e1c;
        }

        .meli-summary-actions {
            margin-top: 22px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .meli-summary-actions .meli-btn {
            width: 100%;
            box-sizing: border-box;
        }

        @media (max-width: 920px) {
            .meli-cart-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 680px) {
            .meli-cart-card {
                padding: 18px;
                overflow-x: auto;
            }

            .meli-cart-table {
                min-width: 620px;
            }
        }
    </style>
</head>
<body>
<?php if (file_exists(__DIR__ . '/partials/header.php')) { include __DIR__ . '/partials/header.php'; } ?>

<main class="meli-cart-wrap">
    <p class="meli-cart-eyebrow">Your Selection</p>
    <h1 class="meli-cart-title">Shopping Cart</h1>
    <p class="meli-cart-subtitle">Review your chosen Sarawak crafts and rental details before checkout.</p>

    <?php if ($flash): ?>
        <div class="meli-alert meli-alert-ok"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="meli-alert meli-alert-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($cart['items'])): ?>
        <section class="meli-empty-state">
            <p>Your cart is currently empty.</p>
            <a href="products.php" class="meli-btn">Browse Sarawak Crafts</a>
        </section>
    <?php else: ?>
        <div class="meli-cart-layout">
            <section class="meli-cart-card">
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
                                <div class="meli-item-info">
                                    <img
                                        src="<?= htmlspecialchars(ltrim((string) ($item['image_path'] ?? 'assets/images/meli-logo.png'), '/')) ?>"
                                        alt="<?= htmlspecialchars($item['product_name']) ?>"
                                        class="meli-thumb"
                                        onerror="this.onerror=null;this.src='assets/images/meli-logo.png';"
                                    >
                                    <div>
                                        <span class="meli-item-name"><?= htmlspecialchars($item['product_name']) ?></span>
                                        <span class="meli-meta">Max stock: <?= (int) $item['stock_quantity'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="meli-badge"><?= htmlspecialchars(strtoupper($item['order_type'])) ?></span>
                                <span class="meli-meta">Size: <?= htmlspecialchars($item['size_label']) ?></span>
                                <?php if ($item['order_type'] === 'rental' && !empty($item['rental_start_date'])): ?>
                                    <br><span class="meli-meta"><?= htmlspecialchars($item['rental_start_date']) ?> to <?= htmlspecialchars($item['rental_end_date']) ?> (<?= (int) $item['rental_days'] ?> day/s)</span>
                                    <?php if ((float) $item['line_deposit'] > 0): ?>
                                        <br><span class="meli-meta">Deposit: RM <?= number_format((float) $item['line_deposit'], 2) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                RM <?= number_format((float) $item['unit_price'], 2) ?>
                                <?= $item['order_type'] === 'rental' ? '<span class="meli-meta">/ day</span>' : '' ?>
                            </td>
                            <td>
                                <form method="POST" action="cart_action.php" class="meli-qty-form">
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
            </section>

            <aside class="meli-summary">
                <h2>Order Summary</h2>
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
                <div class="meli-summary-actions">
                    <a href="checkout.php" class="meli-btn">Proceed to Checkout</a>
                    <a href="products.php" class="meli-btn meli-btn-ghost">Continue Shopping</a>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</main>
</body>
</html>