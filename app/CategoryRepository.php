<?php
/**
 * Implemented by Melkha 102678
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class CategoryRepository
{
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? getDbConnection();
    }

   //fetch all categories with product count
    public function getAllWithProductCount(): array
    {
        $sql = "
            SELECT 
                c.category_id,
                c.category_name,
                c.category_type,
                c.description,
                c.category_status,
                c.created_at,
                c.updated_at,
                COUNT(p.product_id) AS product_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.category_id
            GROUP BY c.category_id
            ORDER BY c.category_status DESC, c.category_name ASC
        ";

        return $this->db->query($sql)->fetchAll();
    }

    //fetch active categories
    public function getActiveCategories(): array
    {
        $stmt = $this->db->prepare("
            SELECT category_id, category_name, category_type, description
            FROM categories
            WHERE category_status = 1
            ORDER BY category_name ASC
        ");
        $stmt->execute();

        return $stmt->fetchAll();
    }

    //find using id
    public function findById(int $categoryId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM categories WHERE category_id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $categoryId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    //create
    public function create(string $name, string $type, string $description, int $adminId): int
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                INSERT INTO categories (category_name, category_type, description, category_status)
                VALUES (:name, :type, :description, 1)
            ");
            $stmt->execute([
                ':name'        => trim($name),
                ':type'        => $type,
                ':description' => trim($description) !== '' ? trim($description) : null,
            ]);

            $newId = (int) $this->db->lastInsertId();

            $this->logAudit(
                $adminId,
                $newId,
                'CREATE_CATEGORY',
                null,
                sprintf('%s (%s)', trim($name), $type)
            );

            $this->db->commit();
            return $newId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    //update
    public function update(int $categoryId, string $name, string $type, string $description, int $status, int $adminId): bool
    {
        $existing = $this->findById($categoryId);
        if (!$existing) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                UPDATE categories
                SET category_name = :name,
                    category_type = :type,
                    description = :description,
                    category_status = :status
                WHERE category_id = :id
            ");
            $stmt->execute([
                ':name'        => trim($name),
                ':type'        => $type,
                ':description' => trim($description) !== '' ? trim($description) : null,
                ':status'      => $status ? 1 : 0,
                ':id'          => $categoryId,
            ]);

            $oldSummary = sprintf(
                '%s (%s) [status=%d]',
                $existing['category_name'],
                $existing['category_type'],
                $existing['category_status']
            );
            $newSummary = sprintf(
                '%s (%s) [status=%d]',
                trim($name),
                $type,
                $status ? 1 : 0
            );

            $this->logAudit($adminId, $categoryId, 'UPDATE_CATEGORY', $oldSummary, $newSummary);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    //delete
    public function delete(int $categoryId, int $adminId): bool
    {
        $existing = $this->findById($categoryId);
        if (!$existing) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("DELETE FROM categories WHERE category_id = :id");
            $stmt->execute([':id' => $categoryId]);

            $oldSummary = sprintf('%s (%s)', $existing['category_name'], $existing['category_type']);
            $this->logAudit($adminId, $categoryId, 'DELETE_CATEGORY', $oldSummary, null);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

   //logAudit
    private function logAudit(int $adminId, int $targetId, string $actionType, ?string $oldValue, ?string $newValue): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO admin_audit_logs (admin_id, target_type, target_id, action_type, old_value, new_value)
            VALUES (:admin_id, 'categories', :target_id, :action_type, :old_value, :new_value)
        ");
        $stmt->execute([
            ':admin_id'    => $adminId,
            ':target_id'   => $targetId,
            ':action_type' => $actionType,
            ':old_value'   => $oldValue,
            ':new_value'   => $newValue,
        ]);
    }
}
