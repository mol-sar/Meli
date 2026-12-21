<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function meli_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function meli_csrf_token(): string
{
    meli_start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function meli_verify_csrf(?string $token): bool
{
    meli_start_session();
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function meli_current_user_id(): ?int
{
    meli_start_session();
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0
        ? (int) $_SESSION['user_id']
        : null;
}

function meli_get_or_create_cart_id(PDO $pdo, ?int $userId, string $sessionId): int
{
    if ($userId !== null) {
        $stmt = $pdo->prepare('SELECT cart_id FROM carts WHERE user_id = :user_id LIMIT 1');
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return (int) $row['cart_id'];
        }
    }

    $stmt = $pdo->prepare('SELECT cart_id FROM carts WHERE session_id = :session_id LIMIT 1');
    $stmt->execute(['session_id' => $sessionId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $cartId = (int) $row['cart_id'];
        if ($userId !== null) {
            $upd = $pdo->prepare('UPDATE carts SET user_id = :user_id WHERE cart_id = :cart_id AND user_id IS NULL');
            $upd->execute(['user_id' => $userId, 'cart_id' => $cartId]);
        }
        return $cartId;
    }

    $ins = $pdo->prepare(
        'INSERT INTO carts (user_id, session_id) VALUES (:user_id, :session_id)'
    );
    $ins->execute([
        'user_id' => $userId,
        'session_id' => $sessionId,
    ]);

    return (int) $pdo->lastInsertId();
}

function meli_fetch_cart_items(PDO $pdo, int $cartId): array
{
    $sql = '
        SELECT
            ci.cart_item_id,
            ci.variant_id,
            ci.order_type,
            ci.quantity,
            ci.rental_start_date,
            ci.rental_end_date,
            pv.item_code,
            pv.size_label,
            pv.stock_quantity,
            pv.stock_category,
            pv.variant_status,
            p.product_id,
            p.product_name,
            p.product_type,
            p.selling_price,
            p.daily_rental_price,
            p.security_deposit,
            p.image_path,
            p.availability_status
        FROM cart_items ci
        INNER JOIN product_variants pv ON pv.variant_id = ci.variant_id
        INNER JOIN products p ON p.product_id = pv.product_id
        WHERE ci.cart_id = :cart_id
        ORDER BY ci.cart_item_id ASC
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['cart_id' => $cartId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $items = [];
    $subtotal = 0.0;
    $totalDeposit = 0.0;

    foreach ($rows as $row) {
        $qty = (int) $row['quantity'];
        $isRental = $row['order_type'] === 'rental';

        $days = 1;
        if ($isRental && !empty($row['rental_start_date']) && !empty($row['rental_end_date'])) {
            $start = new DateTimeImmutable($row['rental_start_date']);
            $end = new DateTimeImmutable($row['rental_end_date']);
            if ($end >= $start) {
                $days = max(1, (int) $start->diff($end)->days + 1);
            }
        }

        $unitPrice = $isRental
            ? (float) ($row['daily_rental_price'] ?? 0)
            : (float) ($row['selling_price'] ?? 0);
        $depositPerUnit = $isRental ? (float) ($row['security_deposit'] ?? 0) : 0.0;

        $lineRentalOrBuy = $isRental ? ($unitPrice * $days * $qty) : ($unitPrice * $qty);
        $lineDeposit = $depositPerUnit * $qty;

        $row['rental_days'] = $days;
        $row['unit_price'] = $unitPrice;
        $row['deposit_per_unit'] = $depositPerUnit;
        $row['line_total'] = round($lineRentalOrBuy, 2);
        $row['line_deposit'] = round($lineDeposit, 2);

        $subtotal += $row['line_total'];
        $totalDeposit += $row['line_deposit'];
        $items[] = $row;
    }

    return [
        'items' => $items,
        'subtotal' => round($subtotal, 2),
        'total_deposit' => round($totalDeposit, 2),
        'grand_total' => round($subtotal + $totalDeposit, 2),
    ];
}