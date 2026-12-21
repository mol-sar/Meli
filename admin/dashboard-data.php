<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json; charset=utf-8');

// Admin only (same check as the other admin pages)
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied. Admin privileges required.']);
    exit;
}

const LOW_STOCK_THRESHOLD = 5;

function buildFilters(array $input): array
{
    // Only paid orders count as sales
    $where  = ["pay.payment_status = 'Paid'"];
    $params = [];

    $isDate = static function (string $value): bool {
        $d = DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    };

    $start = trim((string) ($input['start'] ?? ''));
    if ($start !== '' && $isDate($start)) {
        $where[]  = 'pay.paid_at >= ?';
        $params[] = $start . ' 00:00:00';
    }

    $end = trim((string) ($input['end'] ?? ''));
    if ($end !== '' && $isDate($end)) {
        // < next day, so the whole end date is included
        $where[]  = 'pay.paid_at < ?';
        $params[] = (new DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    }

    $categoryId = (int) ($input['category'] ?? 0);
    if ($categoryId > 0) {
        $where[]  = 'p.category_id = ?';
        $params[] = $categoryId;
    }

    $status = trim((string) ($input['status'] ?? ''));
    if ($status !== '') {
        $where[]  = 'o.order_status = ?';
        $params[] = $status;
    }

    return [implode(' AND ', $where), $params];
}

// One shared JOIN chain: orders -> payments -> order_items -> variants -> products -> categories
const SALES_FROM = '
    FROM orders o
    INNER JOIN payments pay ON pay.order_id = o.order_id
    INNER JOIN order_items oi ON oi.order_id = o.order_id
    INNER JOIN product_variants pv ON pv.variant_id = oi.variant_id
    INNER JOIN products p ON p.product_id = pv.product_id
    LEFT JOIN categories c ON c.category_id = p.category_id
';

try {
    $db = getDbConnection();
    [$where, $params] = buildFilters($_GET);

    // --- Summary cards: total sales + transactions (filtered) ---
    $stmt = $db->prepare('
        SELECT
            COALESCE(SUM(oi.line_total), 0) AS total_sales,
            COUNT(DISTINCT o.order_id)      AS transactions
        ' . SALES_FROM . '
        WHERE ' . $where
    );
    $stmt->execute($params);
    $summary = $stmt->fetch();

    // --- Members and products (not affected by the sales filters) ---
    $members = (int) $db->query("SELECT COUNT(*) FROM users WHERE role <> 'admin'")->fetchColumn();
    $products = (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn();

    // --- Chart 1: sales over time ---
    $stmt = $db->prepare('
        SELECT DATE(pay.paid_at) AS day, SUM(oi.line_total) AS total
        ' . SALES_FROM . '
        WHERE ' . $where . '
        GROUP BY DATE(pay.paid_at)
        ORDER BY day ASC
    ');
    $stmt->execute($params);
    $salesOverTime = $stmt->fetchAll();

    // --- Chart 2: sales by category ---
    $stmt = $db->prepare("
        SELECT COALESCE(c.category_name, 'Uncategorised') AS category,
               SUM(oi.line_total) AS total
        " . SALES_FROM . '
        WHERE ' . $where . '
        GROUP BY c.category_id, c.category_name
        ORDER BY total DESC
    ');
    $stmt->execute($params);
    $salesByCategory = $stmt->fetchAll();

    // --- Chart 3: orders by status ---
    $stmt = $db->prepare('
        SELECT o.order_status AS status, COUNT(DISTINCT o.order_id) AS total
        ' . SALES_FROM . '
        WHERE ' . $where . '
        GROUP BY o.order_status
        ORDER BY total DESC
    ');
    $stmt->execute($params);
    $ordersByStatus = $stmt->fetchAll();

    // --- Chart 4: top-selling products (by units sold) ---
    $stmt = $db->prepare('
        SELECT oi.saved_product_name AS product, SUM(oi.quantity) AS units
        ' . SALES_FROM . '
        WHERE ' . $where . '
        GROUP BY oi.saved_product_name
        ORDER BY units DESC
        LIMIT 5
    ');
    $stmt->execute($params);
    $topProducts = $stmt->fetchAll();

    // --- Low-stock table (honours the category filter only) ---
    $lowWhere  = 'pv.variant_status = 1 AND pv.stock_quantity <= ?';
    $lowParams = [LOW_STOCK_THRESHOLD];
    $categoryId = (int) ($_GET['category'] ?? 0);
    if ($categoryId > 0) {
        $lowWhere   .= ' AND p.category_id = ?';
        $lowParams[] = $categoryId;
    }

    $stmt = $db->prepare('
        SELECT p.product_id, p.product_name, c.category_name,
               pv.size_label, pv.stock_category, pv.stock_quantity
        FROM product_variants pv
        INNER JOIN products p ON p.product_id = pv.product_id
        LEFT JOIN categories c ON c.category_id = p.category_id
        WHERE ' . $lowWhere . '
        ORDER BY pv.stock_quantity ASC, p.product_name ASC
        LIMIT 15
    ');
    $stmt->execute($lowParams);
    $lowStock = $stmt->fetchAll();

    // --- Dropdown options for the filters ---
    $categoryOptions = $db->query('
        SELECT category_id, category_name FROM categories ORDER BY category_name ASC
    ')->fetchAll();

    $statusOptions = $db->query('
        SELECT DISTINCT order_status FROM orders ORDER BY order_status ASC
    ')->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'summary' => [
            'totalSales'   => (float) $summary['total_sales'],
            'transactions' => (int) $summary['transactions'],
            'members'      => $members,
            'products'     => $products,
        ],
        'salesOverTime'   => $salesOverTime,
        'salesByCategory' => $salesByCategory,
        'ordersByStatus'  => $ordersByStatus,
        'topProducts'     => $topProducts,
        'lowStock'        => $lowStock,
        'lowStockLimit'   => LOW_STOCK_THRESHOLD,
        'filters'         => [
            'categories' => $categoryOptions,
            'statuses'   => $statusOptions,
        ],
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log('Dashboard data error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not load dashboard data.']);
}
