<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/** Reads orders. Every query is limited to the logged-in member. */
class OrderRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    /** All orders of one member, newest first. */
    public function getForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.order_id, o.order_number, o.order_status, o.created_at,
                    o.subtotal_amount + o.total_deposit AS total,
                    SUM(i.quantity) AS item_count
             FROM orders o
             JOIN order_items i ON i.order_id = o.order_id
             WHERE o.user_id = ?
             GROUP BY o.order_id
             ORDER BY o.created_at DESC, o.order_id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** One order, or null if it does not exist OR belongs to someone else. */
    public function findForUser(int $orderId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, p.payment_method, p.payment_status, p.amount_paid,
                    p.transaction_reference
             FROM orders o
             LEFT JOIN payments p ON p.order_id = o.order_id
             WHERE o.order_id = ? AND o.user_id = ?'
        );
        $stmt->execute([$orderId, $userId]);
        return $stmt->fetch() ?: null;
    }

    /** Items of an order. Call only after findForUser() succeeded. */
    public function getItems(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT saved_product_name, saved_size, order_type,
                    saved_unit_price, quantity, line_total
             FROM order_items
             WHERE order_id = ?
             ORDER BY order_item_id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
