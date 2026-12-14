<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class ProductRepository
{
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? getDbConnection();
    }

    // Retrieve products with category names and stock totals
    public function getCatalogue(
        string $search = '',
        ?int $categoryId = null,
        string $type = 'all',
        string $sort = 'newest',
        int $limit = 12,
        int $offset = 0
    ): array {

        $conditions = [
            'p.availability_status = 1',
            'c.category_status = 1'
        ];

        $params = [];

        if ($search !== '') {
            $conditions[] = 'p.product_name LIKE :search';
            $params[':search'] = '%' . $search . '%';
        }

        if ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'p.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        if ($type === 'rental') {
            $conditions[] = "p.product_type IN ('rental', 'both')";
        } elseif ($type === 'retail') {
            $conditions[] = "p.product_type IN ('retail', 'both')";
        }

        $where = implode(' AND ', $conditions);

        // Allow only predefined sorting options
        $sortOptions = [
            'newest' => 'p.created_at DESC',
            'name_asc' => 'p.product_name ASC',
            'price_asc' => 'COALESCE(p.selling_price, p.daily_rental_price) ASC',
            'price_desc' => 'COALESCE(p.selling_price, p.daily_rental_price) DESC'
        ];

        $orderBy = $sortOptions[$sort] ?? $sortOptions['newest'];

        $sql = "
            SELECT
                p.*,
                c.category_name,
                COALESCE(v.rental_stock, 0) AS rental_stock,
                COALESCE(v.retail_stock, 0) AS retail_stock

            FROM products p

            INNER JOIN categories c
                ON c.category_id = p.category_id

            LEFT JOIN (
                SELECT
                    product_id,
                    SUM(
                        CASE WHEN stock_category = 'rental'
                        THEN stock_quantity ELSE 0 END
                    ) AS rental_stock,
                    SUM(
                        CASE WHEN stock_category = 'retail'
                        THEN stock_quantity ELSE 0 END
                    ) AS retail_stock
                FROM product_variants
                WHERE variant_status = 1
                GROUP BY product_id
            ) v ON v.product_id = p.product_id

            WHERE $where

            ORDER BY $orderBy
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Count products for pagination
    public function countCatalogue(
        string $search = '',
        ?int $categoryId = null,
        string $type = 'all'
    ): int {

        $conditions = [
            'p.availability_status = 1',
            'c.category_status = 1'
        ];

        $params = [];

        if ($search !== '') {
            $conditions[] = 'p.product_name LIKE :search';
            $params[':search'] = '%' . $search . '%';
        }

        if ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'p.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        if ($type === 'rental') {
            $conditions[] = "p.product_type IN ('rental', 'both')";
        } elseif ($type === 'retail') {
            $conditions[] = "p.product_type IN ('retail', 'both')";
        }

        $where = implode(' AND ', $conditions);

        $sql = "
            SELECT COUNT(*)
            FROM products p
            INNER JOIN categories c
                ON c.category_id = p.category_id
            WHERE $where
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    // Find one product by ID
    public function findById(int $productId): ?array
    {
        $sql = "
            SELECT
                p.*,
                c.category_name,
                COALESCE(v.rental_stock, 0) AS rental_stock,
                COALESCE(v.retail_stock, 0) AS retail_stock

            FROM products p

            INNER JOIN categories c
                ON c.category_id = p.category_id

            LEFT JOIN (
                SELECT
                    product_id,
                    SUM(
                        CASE WHEN stock_category = 'rental'
                        THEN stock_quantity ELSE 0 END
                    ) AS rental_stock,
                    SUM(
                        CASE WHEN stock_category = 'retail'
                        THEN stock_quantity ELSE 0 END
                    ) AS retail_stock
                FROM product_variants
                WHERE variant_status = 1
                GROUP BY product_id
            ) v ON v.product_id = p.product_id

            WHERE p.product_id = :id
              AND p.availability_status = 1
              AND c.category_status = 1

            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $productId]);

        $product = $stmt->fetch();

        return $product ?: null;
    }
}
