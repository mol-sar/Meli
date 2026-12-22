
<?php
declare(strict_types=1);

require_once __DIR__ . '/app/CartService.php';
require_once __DIR__ . '/app/mailer.php';

meli_start_session();

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !meli_verify_csrf($_POST['csrf_token'] ?? null)
) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$userId = meli_current_user_id();

if ($userId === null) {
    header(
        'Location: login.php?redirect=' .
        urlencode('checkout.php')
    );
    exit;
}

$allowedMethods = [
    'FPX Online Banking',
    'DuitNow QR',
    'Card',
    'E-Wallet'
];

$paymentMethod = $_POST['payment_method'] ?? '';

if (!in_array($paymentMethod, $allowedMethods, true)) {

    $_SESSION['checkout_error'] =
        'Please select a valid payment method.';

    header('Location: checkout.php');
    exit;
}

$pdo = getDbConnection();

try {

    $cartId = meli_get_or_create_cart_id(
        $pdo,
        $userId,
        session_id()
    );

    $pdo->beginTransaction();

    // Fetch user shipping details from database

    $userStmt = $pdo->prepare('
        SELECT
            full_name,
            delivery_address,
            postcode,
            city,
            state,
            account_status
        FROM users
        WHERE user_id = :user_id
        LIMIT 1
    ');

    $userStmt->execute([
        'user_id' => $userId
    ]);

    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || (int) $user['account_status'] !== 1) {

        throw new RuntimeException(
            'Account is inactive or not found.'
        );
    }

    $shippingAddress = sprintf(
        '%s, %s, %s %s, %s',
        $user['full_name'],
        $user['delivery_address'],
        $user['postcode'],
        $user['city'],
        $user['state']
    );

    // Lock cart rows and variants to prevent overselling

    $cartStmt = $pdo->prepare('
        SELECT
            ci.cart_item_id,
            ci.variant_id,
            ci.order_type,
            ci.quantity,
            ci.rental_start_date,
            ci.rental_end_date,
            pv.size_label,
            pv.stock_quantity,
            pv.variant_status,
            p.product_name,
            p.selling_price,
            p.daily_rental_price,
            p.security_deposit,
            p.availability_status
        FROM cart_items ci

        INNER JOIN product_variants pv
            ON pv.variant_id = ci.variant_id

        INNER JOIN products p
            ON p.product_id = pv.product_id

        WHERE ci.cart_id = :cart_id

        FOR UPDATE
    ');

    $cartStmt->execute([
        'cart_id' => $cartId
    ]);

    $cartRows = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cartRows)) {

        throw new RuntimeException(
            'Your cart is empty.'
        );
    }

    $subtotal = 0.0;
    $totalDeposit = 0.0;
    $preparedItems = [];

    // Validate every cart item

    foreach ($cartRows as $row) {

        $qty = (int) $row['quantity'];

        if (
            $qty < 1 ||
            (int) $row['variant_status'] !== 1 ||
            (int) $row['availability_status'] !== 1
        ) {
            throw new RuntimeException(
                "Item '{$row['product_name']}' is no longer available."
            );
        }

        if ((int) $row['stock_quantity'] < $qty) {

            throw new RuntimeException(
                "Insufficient stock for '{$row['product_name']}'."
            );
        }

        $isRental = $row['order_type'] === 'rental';

        $days = 1;

        // Validate rental dates

        if ($isRental) {

            if (
                empty($row['rental_start_date']) ||
                empty($row['rental_end_date']) ||
                $row['rental_end_date'] < $row['rental_start_date']
            ) {
                throw new RuntimeException(
                    "Invalid rental dates for '{$row['product_name']}'."
                );
            }

            $start = new DateTimeImmutable(
                $row['rental_start_date']
            );

            $end = new DateTimeImmutable(
                $row['rental_end_date']
            );

            $days = max(
                1,
                (int) $start->diff($end)->days + 1
            );
        }

        // Calculate selling or rental price

        $unitPrice = $isRental
            ? (float) ($row['daily_rental_price'] ?? 0)
            : (float) ($row['selling_price'] ?? 0);

        if ($unitPrice <= 0 || $unitPrice > 99999.99) {

            throw new RuntimeException(
                "Invalid price for '{$row['product_name']}'."
            );
        }

        $deposit = $isRental
            ? (float) ($row['security_deposit'] ?? 0)
            : 0.0;

        $lineTotal = round(
            $isRental
                ? $unitPrice * $days * $qty
                : $unitPrice * $qty,
            2
        );

        $lineDeposit = round(
            $deposit * $qty,
            2
        );

        $subtotal += $lineTotal;
        $totalDeposit += $lineDeposit;

        $preparedItems[] = [
            'variant_id' => (int) $row['variant_id'],
            'order_type' => $row['order_type'],

            'product_name' => mb_substr(
                (string) $row['product_name'],
                0,
                100
            ),

            'size_label' => mb_substr(
                (string) $row['size_label'],
                0,
                20
            ),

            'unit_price' => $unitPrice,
            'deposit' => $deposit,
            'quantity' => $qty,
            'line_total' => $lineTotal,

            'rental_start_date' =>
                $row['rental_start_date'],

            'rental_end_date' =>
                $row['rental_end_date'],
        ];
    }

    // Generate order number

    $orderNumber =
        'MELI-' .
        date('Ymd') .
        '-' .
        random_int(1000, 9999);

    $orderStatus = 'Confirmed Processing';

    // Insert order

    $orderIns = $pdo->prepare('
        INSERT INTO orders (
            user_id,
            order_number,
            order_status,
            subtotal_amount,
            total_deposit,
            saved_shipping_address
        )
        VALUES (
            :user_id,
            :order_number,
            :order_status,
            :subtotal_amount,
            :total_deposit,
            :shipping_address
        )
    ');

    $orderIns->execute([
        'user_id' => $userId,
        'order_number' => $orderNumber,
        'order_status' => $orderStatus,
        'subtotal_amount' => round($subtotal, 2),
        'total_deposit' => round($totalDeposit, 2),
        'shipping_address' => $shippingAddress
    ]);

    $orderId = (int) $pdo->lastInsertId();

    // Prepare order item insertion

    $itemIns = $pdo->prepare('
        INSERT INTO order_items (
            order_id,
            variant_id,
            order_type,
            saved_product_name,
            saved_size,
            saved_unit_price,
            saved_deposit,
            quantity,
            line_total
        )
        VALUES (
            :order_id,
            :variant_id,
            :order_type,
            :saved_product_name,
            :saved_size,
            :saved_unit_price,
            :saved_deposit,
            :quantity,
            :line_total
        )
    ');

    // Deduct stock safely

    $stockDec = $pdo->prepare('
        UPDATE product_variants
        SET stock_quantity = stock_quantity - :qty_deduct

        WHERE variant_id = :variant_id
        AND stock_quantity >= :qty_check
    ');

    // Prepare rental booking insertion

    $rentalIns = $pdo->prepare('
        INSERT INTO rental_bookings (
            order_item_id,
            rental_start_date,
            rental_end_date,
            buffer_end_date,
            booking_status
        )
        VALUES (
            :order_item_id,
            :start_date,
            :end_date,
            :buffer_end_date,
            \'Reserved\'
        )
    ');

    foreach ($preparedItems as $item) {

        // Save order item

        $itemIns->execute([
            'order_id' => $orderId,
            'variant_id' => $item['variant_id'],
            'order_type' => $item['order_type'],
            'saved_product_name' => $item['product_name'],
            'saved_size' => $item['size_label'],
            'saved_unit_price' => $item['unit_price'],
            'saved_deposit' => $item['deposit'],
            'quantity' => $item['quantity'],
            'line_total' => $item['line_total']
        ]);

        $orderItemId = (int) $pdo->lastInsertId();

        // Update available stock

        $stockDec->execute([
            'qty_deduct' => $item['quantity'],
            'qty_check' => $item['quantity'],
            'variant_id' => $item['variant_id']
        ]);

        if ($stockDec->rowCount() !== 1) {

            throw new RuntimeException(
                'Stock changed during checkout. Please try again.'
            );
        }

        // Create rental booking

        if ($item['order_type'] === 'rental') {

            $bufferEnd = (
                new DateTimeImmutable(
                    $item['rental_end_date']
                )
            )->modify('+3 days')->format('Y-m-d');

            $rentalIns->execute([
                'order_item_id' => $orderItemId,
                'start_date' => $item['rental_start_date'],
                'end_date' => $item['rental_end_date'],
                'buffer_end_date' => $bufferEnd
            ]);
        }
    }

    // Calculate dummy payment

    $amountPaid = round(
        $subtotal + $totalDeposit,
        2
    );

    $txRef = 'SIM-' . strtoupper(
        bin2hex(random_bytes(5))
    );

    // Save payment record

    $payIns = $pdo->prepare('
        INSERT INTO payments (
            order_id,
            payment_method,
            amount_paid,
            payment_status,
            transaction_reference,
            paid_at
        )
        VALUES (
            :order_id,
            :payment_method,
            :amount_paid,
            \'Paid\',
            :tx_ref,
            NOW()
        )
    ');

    $payIns->execute([
        'order_id' => $orderId,
        'payment_method' => $paymentMethod,
        'amount_paid' => $amountPaid,
        'tx_ref' => $txRef
    ]);

    // Clear shopping cart

    $clearCart = $pdo->prepare('
        DELETE FROM cart_items
        WHERE cart_id = :cart_id
    ');

    $clearCart->execute([
        'cart_id' => $cartId
    ]);

    // Commit completed checkout

    $pdo->commit();

} catch (Throwable $e) {

    // Rollback if checkout fails

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Checkout failed: ' . $e->getMessage()
    );

    $_SESSION['checkout_error'] =
        ($e instanceof RuntimeException &&
         !($e instanceof PDOException))
            ? $e->getMessage()
            : 'Unable to complete checkout. Please try again.';

    // FIX: Relative path for localhost and hosting

    header('Location: checkout.php', true, 303);

    exit;
}

// Send confirmation email after successful checkout.
// Email failure must not mark a confirmed order as failed.

try {

    $userEmail = $_SESSION['email'] ?? '';

    $userName =
        $_SESSION['full_name'] ??
        $_SESSION['name'] ??
        $user['full_name'] ??
        'Customer';

    if (filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {

        sendOrderConfirmationEmail(
            $userEmail,
            $userName,
            $orderNumber,
            (float) $amountPaid,
            $preparedItems
        );
    }

} catch (Throwable $emailError) {

    error_log(
        'Order confirmation email failed: ' .
        $emailError->getMessage()
    );
}

// Checkout success notification

$_SESSION['checkout_success'] =
    "Success! Your order {$orderNumber} is confirmed.";

// FIX: Redirect without hardcoded /meli/ folder

header(
    'Location: order_details.php?id=' . $orderId,
    true,
    303
);

exit;
