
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

$orders = (new OrderRepository())->getForUser(
    (int) $_SESSION['user_id']
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My orders | Meli</title>
    <link rel="stylesheet" href="/assets/css/meli.css">
</head>
<body>
<header class="meli-header"><h1>My orders</h1></header>

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My orders | Meli</title>

    <link rel="stylesheet" href="assets/css/meli.css">

</head>

<body>

<header class="meli-header">

    <h1>My orders</h1>

</header>

<main class="meli-container"
      style="grid-template-columns: 1fr;">

    <section class="meli-card"
             style="overflow-x: auto;">

        <?php if (!$orders): ?>

            <p>You have no orders yet.</p>

        <?php else: ?>

            <table>

                <thead>

                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total (RM)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($orders as $o): ?>

                    <tr>

                        <td>
                            <?= e($o['order_number']) ?>
                        </td>

                        <td>
                            <?= e(date(
                                'd M Y',
                                strtotime($o['created_at'])
                            )) ?>
                        </td>

                        <td>
                            <?= (int) $o['item_count'] ?>
                        </td>

                        <td>
                            <?= number_format(
                                (float) $o['total'],
                                2
                            ) ?>
                        </td>

                        <td>

                            <span class="badge badge-type">

                                <?= e($o['order_status']) ?>

                            </span>

                        </td>

                        <td>

                            <a class="action-link"
                               href="order_details.php?id=<?= (int) $o['order_id'] ?>">

                                View

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

        <div style="margin-top: 20px;">

            <a href="index.php"
               class="btn btn-secondary">

                Back to Homepage

            </a>

        </div>

    </section>

</main>

</body>

</html>
