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
    exit('Invalid order ID.');
}

$stmt = $db->prepare("
    SELECT
        o.*,
        u.full_name,
        u.email,
        u.contact_number,
        p.payment_method,
        p.payment_status,
        p.amount_paid,
        p.transaction_reference,
        p.paid_at
    FROM orders o
    INNER JOIN users u
        ON o.user_id = u.user_id
    LEFT JOIN payments p
        ON o.order_id = p.order_id
    WHERE o.order_id = ?
");

$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

$stmt = $db->prepare("
    SELECT
        oi.*,
        rb.rental_start_date,
        rb.rental_end_date,
        rb.booking_status
    FROM order_items oi
    LEFT JOIN rental_bookings rb
        ON oi.order_item_id = rb.order_item_id
    WHERE oi.order_id = ?
");

$stmt->execute([$id]);
$items = $stmt->fetchAll();

$total = (float) $order['subtotal_amount']
       + (float) $order['total_deposit'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Order Details | Meli Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .detail-field {
            padding: 16px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 6px;
            overflow-wrap: anywhere;
        }

        .detail-field label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #756b60;
            margin-bottom: 10px;
        }

        .detail-field p {
            margin: 0;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .order-total {
            margin: 24px 0 0 auto;
            max-width: 350px;
            padding: 20px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 8px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }

        .grand-total {
            border-top: 1px solid var(--border);
            padding-top: 14px;
            color: var(--primary);
            font-size: 20px;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .detail-grid {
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
            <h1>Order Details</h1>
            <p>View customer order and payment information.</p>
        </div>

        <div class="admin-card">

            <h2>
                <?= e((string) $order['order_number']) ?>
            </h2>

            <p>
                <strong>Order Status:</strong>
                <?= e((string) $order['order_status']) ?>
            </p>

            <p>
                <strong>Order Date:</strong>
                <?= e((string) $order['created_at']) ?>
            </p>

        </div>

        <div class="admin-card">

            <h2>Customer Information</h2>

            <div class="detail-grid">

                <div class="detail-field">
                    <label>Customer Name</label>
                    <p><?= e((string) $order['full_name']) ?></p>
                </div>

                <div class="detail-field">
                    <label>Email</label>
                    <p><?= e((string) $order['email']) ?></p>
                </div>

                <div class="detail-field">
                    <label>Contact Number</label>
                    <p><?= e((string) $order['contact_number']) ?></p>
                </div>

                <div class="detail-field full-width">
                    <label>Shipping Address</label>
                    <p><?= e((string) $order['saved_shipping_address']) ?></p>
                </div>

            </div>

        </div>

        <div class="admin-card">

            <h2>Order Items (<?= count($items) ?>)</h2>

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Deposit / Unit</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($items as $item): ?>

                        <tr>

                            <td>
                                <?= e((string) $item['saved_product_name']) ?>

                                <?php if ($item['rental_start_date']): ?>

                                    <p style="font-size:12px;">
                                        Rental:
                                        <?= e((string) $item['rental_start_date']) ?>
                                        to
                                        <?= e((string) $item['rental_end_date']) ?>
                                    </p>

                                    <p style="font-size:12px;">
                                        Booking:
                                        <?= e((string) $item['booking_status']) ?>
                                    </p>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e(ucfirst((string) $item['order_type'])) ?>
                            </td>

                            <td>
                                <?= e((string) $item['saved_size']) ?>
                            </td>

                            <td>
                                <?= (int) $item['quantity'] ?>
                            </td>

                            <td>
                                RM <?= number_format((float) $item['saved_unit_price'], 2) ?>
                            </td>

                            <td>
                                RM <?= number_format((float) $item['saved_deposit'], 2) ?>
                            </td>

                            <td>
                                RM <?= number_format((float) $item['line_total'], 2) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="7">No order items found.</td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="order-total">

                <div class="total-row">
                    <span>Subtotal</span>
                    <strong>
                        RM <?= number_format((float) $order['subtotal_amount'], 2) ?>
                    </strong>
                </div>

                <div class="total-row">
                    <span>Security Deposit</span>
                    <strong>
                        RM <?= number_format((float) $order['total_deposit'], 2) ?>
                    </strong>
                </div>

                <div class="total-row grand-total">
                    <span>Total</span>
                    <span>RM <?= number_format($total, 2) ?></span>
                </div>

            </div>

        </div>

        <div class="admin-card">

            <h2>Payment Information</h2>

            <div class="detail-grid">

                <div class="detail-field">
                    <label>Payment Method</label>
                    <p><?= e((string) ($order['payment_method'] ?? '-')) ?></p>
                </div>

                <div class="detail-field">
                    <label>Payment Status</label>
                    <p><?= e((string) ($order['payment_status'] ?? 'Unpaid')) ?></p>
                </div>

                <div class="detail-field">
                    <label>Amount Paid</label>
                    <p>
                        RM <?= number_format((float) ($order['amount_paid'] ?? 0), 2) ?>
                    </p>
                </div>

                <div class="detail-field">
                    <label>Transaction Reference</label>
                    <p><?= e((string) ($order['transaction_reference'] ?? '-')) ?></p>
                </div>

                <div class="detail-field">
                    <label>Payment Date</label>
                    <p><?= e((string) ($order['paid_at'] ?? '-')) ?></p>
                </div>

            </div>

        </div>

        <div class="product-actions">

            <a href="orders.php" class="admin-btn">
                Back to Orders
            </a>

            <?php if (in_array(
                $order['order_status'],
                ['Pending Payment', 'Confirmed Processing'],
                true
            )): ?>

                <a href="order-status.php?id=<?= $id ?>"
                   class="btn-stock">
                    Update Status
                </a>

            <?php endif; ?>

        </div>

    </main>

</div>

</body>
</html>