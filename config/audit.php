<?php
declare(strict_types=1);

function logAdminAction(
    PDO $db,
    int $adminId,
    string $targetType,
    int $targetId,
    string $actionType,
    ?string $oldValue = null,
    ?string $newValue = null
): void {

    $sql = "
        INSERT INTO admin_audit_logs (
            admin_id,
            target_type,
            target_id,
            action_type,
            old_value,
            new_value
        ) VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        $adminId,
        $targetType,
        $targetId,
        $actionType,
        $oldValue,
        $newValue
    ]);
}