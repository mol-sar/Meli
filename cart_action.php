
<?php
declare(strict_types=1);

require_once __DIR__ . '/app/CartService.php';

meli_start_session();

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !meli_verify_csrf($_POST['csrf_token'] ?? null)
) {
    http_response_code(403);
    exit('Invalid request token.');
}

$pdo = getDbConnection();
$userId = meli_current_user_id();

$cartId = meli_get_or_create_cart_id(
    $pdo,
    $userId,
    session_id()
);

$action = $_POST['action'] ?? '';

try {

    if ($action === 'add') {

        $variantId = (int) ($_POST['variant_id'] ?? 0);

        $orderType = ($_POST['order_type'] ?? 'buy') === 'rental'
            ? 'rental'
            : 'buy';

        $qty = (int) ($_POST['quantity'] ?? 1);

        $startDate = trim(
            $_POST['rental_start_date'] ?? ''
        ) ?: null;

        $endDate = trim(
            $_POST['rental_end_date'] ?? ''
        ) ?: null;

        if ($variantId <= 0 || $qty < 1 || $qty > 9999) {

            throw new RuntimeException(
                'Invalid quantity or invalid item selection.'
            );
        }

        $stmt = $pdo->prepare('
            SELECT
                pv.variant_id,
                pv.stock_quantity,
                pv.stock_category,
                pv.variant_status,
                p.availability_status,
                p.product_type

            FROM product_variants pv

            INNER JOIN products p
                ON p.product_id = pv.product_id

            WHERE pv.variant_id = :variant_id

            LIMIT 1
        ');

        $stmt->execute([
            'variant_id' => $variantId
        ]);

        $variant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$variant ||
            (int) $variant['variant_status'] !== 1 ||
            (int) $variant['availability_status'] !== 1
        ) {

            throw new RuntimeException(
                'This item is currently unavailable.'
            );
        }

        $expectedCategory = $orderType === 'rental'
            ? 'rental'
            : 'retail';

        if ($variant['stock_category'] !== $expectedCategory) {

            throw new RuntimeException(
                'Invalid option for this order type.'
            );
        }

        if ($orderType === 'rental') {

            if (
                $startDate === null ||
                $endDate === null ||
                $endDate < $startDate
            ) {

                throw new RuntimeException(
                    'Select valid start and end dates.'
                );
            }

        } else {

            $startDate = null;
            $endDate = null;
        }

        $existingStmt = $pdo->prepare('
            SELECT cart_item_id, quantity

            FROM cart_items

            WHERE cart_id = :cart_id

              AND variant_id = :variant_id

              AND order_type = :order_type

              AND (
                  (rental_start_date IS NULL AND :s_null1 IS NULL)
                  OR rental_start_date = :s_date
              )

              AND (
                  (rental_end_date IS NULL AND :e_null1 IS NULL)
                  OR rental_end_date = :e_date
              )

            LIMIT 1
        ');

        $existingStmt->execute([
            'cart_id' => $cartId,
            'variant_id' => $variantId,
            'order_type' => $orderType,
            's_null1' => $startDate,
            's_date' => $startDate,
            'e_null1' => $endDate,
            'e_date' => $endDate
        ]);

        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

        $newQty = $existing
            ? ((int) $existing['quantity'] + $qty)
            : $qty;

        if ($newQty > (int) $variant['stock_quantity']) {

            throw new RuntimeException(
                'Insufficient stock.'
            );
        }

        if ($existing) {

            $upd = $pdo->prepare('
                UPDATE cart_items

                SET quantity = :qty

                WHERE cart_item_id = :id
            ');

            $upd->execute([
                'qty' => $newQty,
                'id' => (int) $existing['cart_item_id']
            ]);

        } else {

            $ins = $pdo->prepare('
                INSERT INTO cart_items (
                    cart_id,
                    variant_id,
                    order_type,
                    quantity,
                    rental_start_date,
                    rental_end_date
                )

                VALUES (
                    :cart_id,
                    :variant_id,
                    :order_type,
                    :quantity,
                    :start_date,
                    :end_date
                )
            ');

            $ins->execute([
                'cart_id' => $cartId,
                'variant_id' => $variantId,
                'order_type' => $orderType,
                'quantity' => $qty,
                'start_date' => $startDate,
                'end_date' => $endDate
            ]);
        }

        $_SESSION['cart_flash'] = 'Item added to cart.';

    } elseif ($action === 'update') {

        $itemId = (int) ($_POST['cart_item_id'] ?? 0);

        $qty = (int) ($_POST['quantity'] ?? 0);

        if ($qty <= 0) {

            $del = $pdo->prepare('
                DELETE FROM cart_items

                WHERE cart_item_id = :id

                AND cart_id = :cart_id
            ');

            $del->execute([
                'id' => $itemId,
                'cart_id' => $cartId
            ]);

            $_SESSION['cart_flash'] =
                'Item removed from cart.';

        } else {

            $chk = $pdo->prepare('
                SELECT pv.stock_quantity

                FROM cart_items ci

                INNER JOIN product_variants pv
                    ON pv.variant_id = ci.variant_id

                WHERE ci.cart_item_id = :id

                AND ci.cart_id = :cart_id

                LIMIT 1
            ');

            $chk->execute([
                'id' => $itemId,
                'cart_id' => $cartId
            ]);

            $row = $chk->fetch(PDO::FETCH_ASSOC);

            if (!$row) {

                throw new RuntimeException(
                    'Item not found.'
                );
            }

            if ($qty > (int) $row['stock_quantity']) {

                throw new RuntimeException(
                    'Insufficient stock.'
                );
            }

            $upd = $pdo->prepare('
                UPDATE cart_items

                SET quantity = :qty

                WHERE cart_item_id = :id

                AND cart_id = :cart_id
            ');

            $upd->execute([
                'qty' => $qty,
                'id' => $itemId,
                'cart_id' => $cartId
            ]);

            $_SESSION['cart_flash'] = 'Cart updated.';
        }

    } elseif ($action === 'remove') {

        $itemId = (int) ($_POST['cart_item_id'] ?? 0);

        $del = $pdo->prepare('
            DELETE FROM cart_items

            WHERE cart_item_id = :id

            AND cart_id = :cart_id
        ');

        $del->execute([
            'id' => $itemId,
            'cart_id' => $cartId
        ]);

        $_SESSION['cart_flash'] =
            'Item removed from cart.';
    }

} catch (Throwable $e) {

    $_SESSION['cart_error'] = $e->getMessage();
}

// Relative redirect for localhost and hosting

header('Location: cart.php', true, 303);

exit;
