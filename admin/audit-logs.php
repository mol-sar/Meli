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

// Retrieve audit logs and administrator names.
$sql = "
    SELECT
        a.*,
        u.full_name AS admin_name
    FROM admin_audit_logs a
    LEFT JOIN users u
        ON a.admin_id = u.user_id
    ORDER BY a.audit_id DESC
";

$logs = $db->query($sql)->fetchAll();

// Calculate summary statistics.
$totalLogs = count($logs);
$productLogs = 0;
$categoryLogs = 0;

foreach ($logs as $log) {

    if ($log['target_type'] === 'products') {
        $productLogs++;
    }

    if ($log['target_type'] === 'categories') {
        $categoryLogs++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Audit Logs | Meli Admin</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">

    <style>

        .audit-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .audit-stat {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 22px;
        }

        .audit-stat h3 {
            margin: 0 0 12px;
            font-size: 15px;
            color: var(--text);
        }

        .audit-stat strong {
            font-size: 32px;
            color: var(--primary);
        }

        .audit-action {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: bold;
            background: #e8e3d2;
            color: var(--primary-dark);
            white-space: nowrap;
        }

        .action-create {
            background: #e0e8da;
            color: #36522d;
        }

        .action-update {
            background: #f2e4cb;
            color: #805537;
        }

        .action-delete {
            background: #f4dada;
            color: #800000;
        }

        .action-stock {
            background: #dce5d6;
            color: #46583c;
        }

        .audit-value {
            min-width: 140px;
            max-width: 250px;
            overflow-wrap: anywhere;
            font-size: 13px;
        }

        .audit-date {
            white-space: nowrap;
            font-size: 12px;
        }

        .audit-note {
            color: #70695e;
            font-size: 13px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {

            .audit-summary {
                grid-template-columns: 1fr;
                gap: 12px;
            }

        }

    </style>

</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-header">

            <h1>Audit Logs</h1>

            <p>
                Monitor administrative activities
                and system changes.
            </p>

        </div>

        <!-- Summary Cards -->

        <div class="audit-summary">

            <div class="audit-stat">

                <h3>Total Logs</h3>

                <strong><?= $totalLogs ?></strong>

            </div>

            <div class="audit-stat">

                <h3>Product Logs</h3>

                <strong><?= $productLogs ?></strong>

            </div>

            <div class="audit-stat">

                <h3>Category Logs</h3>

                <strong><?= $categoryLogs ?></strong>

            </div>

        </div>

        <!-- Audit Log Table -->

        <div class="admin-card">

            <h2>
                Recent Admin Activities
                (<?= $totalLogs ?>)
            </h2>

            <p class="audit-note">
                Audit records are read-only and displayed
                from newest to oldest.
            </p>

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>Audit ID</th>
                            <th>Administrator</th>
                            <th>Target Type</th>
                            <th>Target ID</th>
                            <th>Action</th>
                            <th>Old Value</th>
                            <th>New Value</th>
                            <th>Date &amp; Time</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($logs as $log): ?>

                        <?php

                        $action = (string) $log['action_type'];
                        $actionClass = '';

                        if ($action === 'UPDATE_STOCK') {

                            $actionClass = 'action-stock';

                        } elseif (strpos($action, 'CREATE') === 0) {

                            $actionClass = 'action-create';

                        } elseif (strpos($action, 'UPDATE') === 0) {

                            $actionClass = 'action-update';

                        } elseif (strpos($action, 'DELETE') === 0) {

                            $actionClass = 'action-delete';

                        }

                        ?>

                        <tr>

                            <td>
                                <?= (int) $log['audit_id'] ?>
                            </td>

                            <td>

                                <?= e((string) (
                                    $log['admin_name']
                                    ?? 'Unknown Admin'
                                )) ?>

                            </td>

                            <td>

                                <?= e(ucfirst(
                                    (string) $log['target_type']
                                )) ?>

                            </td>

                            <td>
                                <?= (int) $log['target_id'] ?>
                            </td>

                            <td>

                                <span class="audit-action <?= e($actionClass) ?>">

                                    <?= e($action) ?>

                                </span>

                            </td>

                            <td class="audit-value">

                                <?= e((string) (
                                    $log['old_value'] ?? '-'
                                )) ?>

                            </td>

                            <td class="audit-value">

                                <?= e((string) (
                                    $log['new_value'] ?? '-'
                                )) ?>

                            </td>

                            <td class="audit-date">

                                <?= e((string) $log['created_at']) ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($logs)): ?>

                        <tr>

                            <td colspan="8">
                                No audit records found.
                            </td>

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