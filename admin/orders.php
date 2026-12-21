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

$statuses = [
    'Cart',
    'Pending Payment',
    'Confirmed Processing',
    'Completed',
    'Cancelled',
    'Failed'
];

$search = trim((string) ($_GET['search'] ?? ''));
$status = (string) ($_GET['status'] ?? '');

$sql = "
    SELECT
        o.*,
        u.full_name,
        u.email,
        p.payment_status,
        p.payment_method
    FROM orders o
    INNER JOIN users u
        ON o.user_id = u.user_id
    LEFT JOIN payments p
        ON o.order_id = p.order_id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            o.order_number LIKE ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $keyword = '%' . $search . '%';
    $params = [$keyword, $keyword, $keyword];
}

if (in_array($status, $statuses, true)) {
    $sql .= " AND o.order_status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY o.order_id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$stats = $db->query("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(order_status = 'Pending Payment'), 0)
            AS pending_orders,
        COALESCE(SUM(order_status = 'Confirmed Processing'), 0)
            AS processing_orders,
        COALESCE(SUM(order_status = 'Completed'), 0)
            AS completed_orders
    FROM orders
")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Order Management | Meli Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .order-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .order-stat {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 22px;
        }

        .order-stat h3 {
            font-size: 14px;
            margin: 0 0 12px;
        }

        .order-stat strong {
            font-size: 30px;
            color: var(--primary);
        }

        .order-search {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .order-search input,
        .order-search select {
            padding: 11px;
            border: 1px solid var(--border);
            border-radius: 5px;
            background: white;
        }

        .order-search input {
            flex: 1;
            min-width: 180px;
        }

        .order-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 15px;
            font-size: 12px;
            background: #e8e3d2;
            color: #503c30;
        }

        .order-badge.paid,
        .order-badge.completed {
            background: #dce8d6;
            color: #36522d;
        }

        .order-badge.failed {
            background: #f4dada;
            color: #800000;
        }

        .order-badge.processing {
            background: #f2e4cb;
            color: #805537;
        }

        @media (max-width: 900px) {
            .order-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 500px) {
            .order-stats {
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
            <h1>Order Management</h1>
            <p>Manage customer orders and track their status.</p>
        </div>

        <div class="order-stats">

            <div class="order-stat">
                <h3>Total Orders</h3>
                <strong><?= (int) $stats['total_orders'] ?></strong>
            </div>

            <div class="order-stat">
                <h3>Pending Payment</h3>
                <strong><?= (int) $stats['pending_orders'] ?></strong>
            </div>

            <div class="order-stat">
                <h3>Processing</h3>
                <strong><?= (int) $stats['processing_orders'] ?></strong>
            </div>

            <div class="order-stat">
                <h3>Completed</h3>
                <strong><?= (int) $stats['completed_orders'] ?></strong>
            </div>

        </div>

        <div class="admin-card">

            <h2>All Orders (<?= count($orders) ?>)</h2>

            <form method="GET" class="order-search">

                <input type="search"
                       name="search"
                       placeholder="Search order number or customer..."
                       value="<?= e($search) ?>">

                <select name="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($statuses as $option): ?>

                        <option value="<?= e($option) ?>"
                            <?= $status === $option ? 'selected' : '' ?>>

                            <?= e($option) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit" class="admin-btn">
                    Filter
                </button>

                <a href="orders.php" class="admin-btn">
                    Reset
                </a>

            </form>

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Order Number</th>
                            <th>Customer</th>
                            <th>Total Amount</th>
                            <th>Payment</th>
                            <th>Order Status</th>
                            <th>Order Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($orders as $order): ?>

                        <?php
                        $orderClass = match ($order['order_status']) {
                            'Completed' => 'completed',
                            'Confirmed Processing' => 'processing',
                            'Cancelled', 'Failed' => 'failed',
                            default => ''
                        };
                        ?>

                        <tr>

                            <td>
                                <?= e((string) $order['order_number']) ?>
                            </td>

                            <td>
                                <?= e((string) $order['full_name']) ?>
                            </td>

                            <td>
                                RM <?= number_format(
                                    (float) $order['subtotal_amount']
                                    + (float) $order['total_deposit'],
                                    2
                                ) ?>
                            </td>

                            <td>
                                <span class="order-badge <?= $order['payment_status'] === 'Paid' ? 'paid' : '' ?>">
                                    <?= e((string) ($order['payment_status'] ?? 'Unpaid')) ?>
                                </span>
                            </td>

                            <td>
                                <span class="order-badge <?= e($orderClass) ?>">
                                    <?= e((string) $order['order_status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= e(date(
                                    'd M Y',
                                    strtotime($order['created_at'])
                                )) ?>
                            </td>

                            <td>

                                <div class="product-actions">

                                    <a href="order-view.php?id=<?= (int) $order['order_id'] ?>"
                                       class="btn-edit">
                                        View
                                    </a>

                                    <?php if (in_array(
                                        $order['order_status'],
                                        ['Pending Payment', 'Confirmed Processing'],
                                        true
                                    )): ?>

                                        <a href="order-status.php?id=<?= (int) $order['order_id'] ?>"
                                           class="btn-stock">
                                            Update Status
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($orders)): ?>

                        <tr>
                            <td colspan="7">No orders found.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>

</body>
</html>