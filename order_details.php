
<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/app/OrderRepository.php';

function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$repo = new OrderRepository();

$orderId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$orderId || $orderId < 1) {
    http_response_code(400);
    exit('Invalid order ID.');
}

$order = $repo->findForUser(
    $orderId,
    (int) $_SESSION['user_id']
);

if ($order === null) {
    http_response_code(404);
    exit('Order not found.');
}

$items = $repo->getItems($orderId);

$success = $_SESSION['checkout_success'] ?? '';

unset($_SESSION['checkout_success']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?= e($order['order_number']) ?> | Meli</title>
    <link rel="stylesheet" href="assets/css/meli.css">
    <style>@media print { .no-print { display: none; } }</style>
</head>
<body>
<header class="meli-header"><h1>Receipt <?= e($order['order_number']) ?></h1></header>

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Receipt <?= e($order['order_number']) ?> | Meli
    </title>

    <link rel="stylesheet" href="assets/css/meli.css">

    <style>

        .success-message {
            background: #e7f1e5;
            color: #315c32;
            border: 1px solid #b9d1b5;
            padding: 16px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        @media print {
            .no-print {
                display: none;
            }
        }

    </style>

</head>

<body>

<header class="meli-header">

    <h1>
        Receipt <?= e($order['order_number']) ?>
    </h1>

</header>

<main class="meli-container"
      style="grid-template-columns: 1fr;">

    <section class="meli-card"
             style="overflow-x: auto;">

        <?php if ($success !== ''): ?>

            <div class="success-message no-print">
                <?= e($success) ?>
            </div>

        <?php endif; ?>

        <p>
            Date:
            <?= e(date(
                'd M Y, h:i A',
                strtotime($order['created_at'])
            )) ?>

            <br>

            Order status:
            <strong>
                <?= e($order['order_status']) ?>
            </strong>

            <br>

            Deliver to:
            <?= e($order['saved_shipping_address']) ?>
        </p>

        <table>

            <thead>

                <tr>
                    <th>Product</th>
                    <th>Size</th>
                    <th>Type</th>
                    <th>Unit price (RM)</th>
                    <th>Qty</th>
                    <th>Line total (RM)</th>
                </tr>

            </thead>

            <tbody>

            <?php foreach ($items as $i): ?>

                <tr>

                    <td>
                        <?= e($i['saved_product_name']) ?>
                    </td>

                    <td>
                        <?= e($i['saved_size']) ?>
                    </td>

                    <td>
                        <?= e($i['order_type']) ?>
                    </td>

                    <td>
                        <?= number_format(
                            (float) $i['saved_unit_price'],
                            2
                        ) ?>
                    </td>

                    <td>
                        <?= (int) $i['quantity'] ?>
                    </td>

                    <td>
                        <?= number_format(
                            (float) $i['line_total'],
                            2
                        ) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

        <p>

            Subtotal: RM
            <?= number_format(
                (float) $order['subtotal_amount'],
                2
            ) ?>

            <br>

            Deposit: RM
            <?= number_format(
                (float) $order['total_deposit'],
                2
            ) ?>

            <br>

            <strong>

                Total: RM

                <?= number_format(
                    (float) $order['subtotal_amount'] +
                    (float) $order['total_deposit'],
                    2
                ) ?>

            </strong>

            <br>

            Payment:
            <?= e($order['payment_method'] ?? 'None') ?>

            (<?= e($order['payment_status'] ?? 'Not paid') ?>)

            <br>

            Reference:
            <?= e($order['transaction_reference'] ?? '-') ?>

        </p>

        <div class="no-print">
<<<<<<< HEAD
            <button type="button" class="btn" onclick="window.print()">Print receipt</button>
            <a class="btn btn-secondary" href="orders.php">Back to my orders</a>
            <a href="index.php" class="btn btn-secondary">Back to Homepage</a>
=======

            <button type="button"
                    class="btn"
                    onclick="window.print()">

                Print receipt

            </button>

            <a class="btn btn-secondary"
               href="orders.php">

                Back to my orders

            </a>

            <a href="index.php"
               class="btn btn-secondary">

                Back to Homepage

            </a>

>>>>>>> 5879853cdda31a813f3f26ac7c91e6816159aa53
        </div>

    </section>

</main>

</body>

</html>
