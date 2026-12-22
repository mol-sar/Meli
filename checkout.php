<?php
declare(strict_types=1);

require_once __DIR__ . '/app/CartService.php';
meli_start_session();

$userId = meli_current_user_id();
if ($userId === null) {
    header('Location: login.php?redirect=' . urlencode('checkout.php'));
    exit;
}

$pdo = getDbConnection();
$cartId = meli_get_or_create_cart_id($pdo, $userId, session_id());
$cart = meli_fetch_cart_items($pdo, $cartId);

if (empty($cart['items'])) {
    $_SESSION['cart_error'] = 'Add at least one item before checking out.';
    header('Location: cart.php');
    exit;
}

$userStmt = $pdo->prepare('
    SELECT full_name, email, contact_number, delivery_address, postcode, city, state, account_status
    FROM users
    WHERE user_id = :user_id
    LIMIT 1
');
$userStmt->execute(['user_id' => $userId]);
$member = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$member || (int) $member['account_status'] !== 1) {
    $_SESSION['checkout_error'] = 'Your account is inactive or could not be verified.';
    header('Location: cart.php');
    exit;
}

$csrf = meli_csrf_token();
$error = $_SESSION['checkout_error'] ?? null;
unset($_SESSION['checkout_error']);

$methods = ['FPX Online Banking', 'DuitNow QR', 'Card', 'E-Wallet'];
$hasStockIssue = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Meli</title>
    <link rel="stylesheet" href="/meli/assets/css/meli.css">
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

        .meli-checkout-wrap {
            max-width: 980px;
            margin: 40px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 24px;
            color: #2b2229;
        }
        .meli-card {
            background: #ffffff;
            border: 1px solid #f8c8dc;
            border-radius: 12px;
            padding: 24px;
        }
        .meli-alert-err {
            grid-column: 1 / -1;
            background: #fff1f4;
            border: 1px solid #2c1e1c;
            color: #2c1e1c;
            padding: 12px 16px;
            border-radius: 8px;
        }
        .meli-muted {
            color: #2c1e1c;
            font-size: 0.94rem;
            margin-top: 4px;
        }
        .meli-address-box {
            background: #fffafc;
            border: 1px solid #f3dce6;
            border-radius: 8px;
            padding: 14px;
            margin: 12px 0 20px;
            line-height: 1.5;
        }
        .meli-radio {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            border: 1px solid #f3dce6;
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            background: #fff;
        }
        .meli-radio input {
            accent-color: #2D0000;
        }
        .meli-btn {
            width: 100%;
            padding: 12px 18px;
            border-radius: 8px;
            border: none;
            background:  #2D0000;
            color: #ffffff;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
        }
        .meli-btn:disabled {
            background: #d8b4c6;
            cursor: not-allowed;
        }
        .meli-line {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 0;
            border-bottom: 1px solid #f8eaf0;
        }
        .meli-line-total {
            border-bottom: none;
            padding-top: 14px;
            font-size: 1.15rem;
        }
        .meli-warn {
            color: #9b1c4d;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .meli-back {
            display: inline-block;
            margin-top: 14px;
            color: #2D0000;
            text-decoration: none;
            font-weight: 600;
        }
        @media (max-width: 820px) {
            .meli-checkout-wrap {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<?php if (file_exists(__DIR__ . '/partials/header.php')) { include __DIR__ . '/partials/header.php'; } ?>

<main class="meli-checkout-wrap">
    <?php if ($error): ?>
        <div class="meli-alert-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <section class="meli-card">
        <h1>Checkout &amp; Payment</h1>

        <h2 style="margin-top:20px;font-size:1.1rem;">Delivery Address</h2>
        <div class="meli-address-box">
            <strong><?= htmlspecialchars($member['full_name']) ?></strong><br>
            <?= htmlspecialchars($member['delivery_address']) ?><br>
            <?= htmlspecialchars($member['postcode'] . ' ' . $member['city'] . ', ' . $member['state']) ?><br>
            <small><?= htmlspecialchars($member['email']) ?> · <?= htmlspecialchars($member['contact_number']) ?></small>
        </div>

        <form method="POST" action="checkout_process.php" id="checkoutForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

            <h2 style="font-size:1.1rem;">Payment Method</h2>
            <?php foreach ($methods as $idx => $method): ?>
                <label class="meli-radio">
                    <input
                        type="radio"
                        name="payment_method"
                        value="<?= htmlspecialchars($method) ?>"
                        <?= $idx === 0 ? 'checked' : '' ?>
                        required
                    >
                    <span><?= htmlspecialchars($method) ?></span>
                </label>
            <?php endforeach; ?>

            <div style="margin-top:18px;">
                <button
                    type="submit"
                    class="meli-btn"
                    <?= $hasStockIssue ? 'disabled' : '' ?>
                >
                    Confirm Payment (RM <?= number_format($cart['grand_total'], 2) ?>)
                </button>
            </div>
        </form>
    </section>

    <aside class="meli-card">
        <h2 style="font-size:1.2rem;margin-top:0;">Order Summary</h2>

        <?php foreach ($cart['items'] as $item): ?>
            <?php
            $qty = (int) $item['quantity'];
            $stock = (int) $item['stock_quantity'];
            $active = (int) $item['variant_status'] === 1 && (int) $item['availability_status'] === 1;
            $insufficient = !$active || $qty > $stock;
            if ($insufficient) {
                $hasStockIssue = true;
            }
            ?>
            <div class="meli-line">
                <div>
                    <div>
                        <?= htmlspecialchars($item['product_name']) ?>
                        (<?= htmlspecialchars(strtoupper($item['order_type'])) ?>, ×<?= $qty ?>)
                    </div>
                    <?php if ($item['order_type'] === 'rental' && !empty($item['rental_start_date'])): ?>
                        <small class="meli-muted">
                            <?= htmlspecialchars($item['rental_start_date']) ?> to <?= htmlspecialchars($item['rental_end_date']) ?>
                            (<?= (int) $item['rental_days'] ?> day/s)
                        </small>
                    <?php endif; ?>
                    <?php if ($insufficient): ?>
                        <div class="meli-warn">
                            <?= !$active ? 'Unavailable item' : 'Only ' . $stock . ' left in stock' ?>
                        </div>
                    <?php endif; ?>
                </div>
                <strong>RM <?= number_format((float) $item['line_total'], 2) ?></strong>
            </div>
        <?php endforeach; ?>

        <div class="meli-line">
            <span>Subtotal</span>
            <span>RM <?= number_format($cart['subtotal'], 2) ?></span>
        </div>
        <div class="meli-line">
            <span>Security Deposit</span>
            <span>RM <?= number_format($cart['total_deposit'], 2) ?></span>
        </div>
        <div class="meli-line meli-line-total">
            <strong>Total Due</strong>
            <strong>RM <?= number_format($cart['grand_total'], 2) ?></strong>
        </div>

        <a href="cart.php" class="meli-back">← Back to Cart</a>
    </aside>
</main>
</body>
</html>