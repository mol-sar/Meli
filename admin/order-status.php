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
    http_response_code(400);
    exit('Invalid order ID.');
}

$_SESSION['order_csrf'] ??= bin2hex(random_bytes(32));

function allowedOrderStatuses(
    array $order,
    ?array $payment,
    array $items
): array {

    $current = (string) $order['order_status'];
    $paymentStatus = $payment['payment_status'] ?? '';

    $total = (float) $order['subtotal_amount']
           + (float) $order['total_deposit'];

    $paid = $paymentStatus === 'Paid'
        && round((float) ($payment['amount_paid'] ?? 0), 2)
           >= round($total, 2);

    $allowed = [];

    if ($current === 'Pending Payment') {

        if ($paid && !empty($items)) {
            $allowed[] = 'Confirmed Processing';
        }

        // Avoid cancelling orders with allocated items
        // until stock-release logic is integrated.
        if (empty($items) && in_array(
            $paymentStatus,
            ['', 'Pending', 'Failed'],
            true
        )) {
            $allowed[] = 'Cancelled';

            if ($paymentStatus === 'Failed') {
                $allowed[] = 'Failed';
            }
        }

    } elseif ($current === 'Confirmed Processing') {

        $allRentalsReturned = true;

        foreach ($items as $item) {
            if (
                $item['order_type'] === 'rental'
                && ($item['booking_status'] ?? '') !== 'Returned'
            ) {
                $allRentalsReturned = false;
                break;
            }
        }

        if ($paid && !empty($items) && $allRentalsReturned) {
            $allowed[] = 'Completed';
        }
    }

    return $allowed;
}

function getOrderState(
    PDO $db,
    int $id,
    bool $lock = false
): array {

    $suffix = $lock ? ' FOR UPDATE' : '';

    $stmt = $db->prepare(
        "SELECT * FROM orders WHERE order_id = ?" . $suffix
    );

    $stmt->execute([$id]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    $stmt = $db->prepare(
        "SELECT payment_status, amount_paid
         FROM payments
         WHERE order_id = ?" . $suffix
    );

    $stmt->execute([$id]);
    $payment = $stmt->fetch() ?: null;

    $stmt = $db->prepare(
        "SELECT oi.order_type, rb.booking_status
         FROM order_items oi
         LEFT JOIN rental_bookings rb
         ON oi.order_item_id = rb.order_item_id
         WHERE oi.order_id = ?" . $suffix
    );

    $stmt->execute([$id]);
    $items = $stmt->fetchAll();

    return [$order, $payment, $items];
}

try {
    [$order, $payment, $items] = getOrderState($db, $id);

} catch (Throwable $ex) {
    error_log($ex->getMessage());
    http_response_code(404);
    exit('Unable to retrieve order.');
}

$allowed = allowedOrderStatuses($order, $payment, $items);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['order_csrf'], $token)) {

        http_response_code(403);
        exit('Invalid security token.');
    }

    $newStatus = $_POST['order_status'] ?? '';
    $expectedStatus = $_POST['expected_status'] ?? '';

    try {

        $db->beginTransaction();

        // Lock the order before checking its current status.
        [$current, $currentPayment, $currentItems] =
            getOrderState($db, $id, true);

        $oldStatus = (string) $current['order_status'];

        if ($oldStatus !== $expectedStatus) {
            throw new RuntimeException(
                'Order status has already changed. Please refresh.'
            );
        }

        $validStatuses = allowedOrderStatuses(
            $current,
            $currentPayment,
            $currentItems
        );

        if (!is_string($newStatus) ||
            !in_array($newStatus, $validStatuses, true)) {

            throw new RuntimeException(
                'Invalid order status transition.'
            );
        }

        $stmt = $db->prepare("
            UPDATE orders
            SET order_status = ?
            WHERE order_id = ?
        ");

        $stmt->execute([$newStatus, $id]);

        // Record the previous and updated order statuses.
        logAdminAction(
            $db,
            (int) $_SESSION['user_id'],
            'orders',
            $id,
            'UPDATE_ORDER_STATUS',
            $oldStatus,
            $newStatus
        );

        $db->commit();

        header('Location: order-view.php?id=' . $id);
        exit;

    } catch (Throwable $ex) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        error_log($ex->getMessage());

        $error = 'Unable to update order status. '
               . 'Check the payment, booking and current status.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Update Order Status | Meli Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .status-select {
            display: block;
            width: 100%;
            max-width: 400px;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 5px;
            margin: 10px 0 24px;
            background: white;
        }

        .error-message {
            background: #fbe5e5;
            color: #800000;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .notice-message {
            background: #f2e4cb;
            color: #805537;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
    </style>

</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-header">

            <h1>Update Order Status</h1>

            <p>Manage valid order status transitions.</p>

        </div>

        <div class="admin-card">

            <h2><?= e((string) $order['order_number']) ?></h2>

            <p>
                <strong>Order ID:</strong>
                <?= (int) $order['order_id'] ?>
            </p>

            <p>
                <strong>Current Status:</strong>
                <?= e((string) $order['order_status']) ?>
            </p>

            <p>
                <strong>Payment Status:</strong>
                <?= e((string) ($payment['payment_status'] ?? 'Unpaid')) ?>
            </p>

            <?php if ($error !== ''): ?>

                <div class="error-message" role="alert">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <?php if (empty($allowed)): ?>

                <div class="notice-message">

                    No valid status transitions are available
                    for this order.

                    Please check its payment and rental booking status.

                </div>

                <a href="order-view.php?id=<?= $id ?>"
                   class="admin-btn">

                    Back to Order Details

                </a>

            <?php else: ?>

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION['order_csrf']) ?>">

                    <input type="hidden"
                           name="expected_status"
                           value="<?= e((string) $order['order_status']) ?>">

                    <label for="order_status">
                        <strong>New Order Status</strong>
                    </label>

                    <select name="order_status"
                            id="order_status"
                            class="status-select"
                            required>

                        <option value="">
                            Select New Status
                        </option>

                        <?php foreach ($allowed as $option): ?>

                            <option value="<?= e($option) ?>">
                                <?= e($option) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <p>
                        Changes will be recorded automatically
                        in the administrator audit logs.
                    </p>

                    <div class="product-actions">

                        <button type="submit" class="admin-btn">
                            Save Status
                        </button>

                        <a href="order-view.php?id=<?= $id ?>"
                           class="btn-edit">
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