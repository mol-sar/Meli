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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid member ID.');
}

$stmt = $db->prepare(
    "SELECT user_id, full_name, email, account_status
     FROM users
     WHERE user_id = ?
     AND role = 'member'"
);

$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    http_response_code(404);
    exit('Member not found.');
}

$_SESSION['member_csrf'] ??= bin2hex(random_bytes(32));

$currentStatus = (int) $member['account_status'];
$newStatus = $currentStatus === 1 ? 0 : 1;

$action = $currentStatus === 1
    ? 'Deactivate'
    : 'Activate';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['member_csrf'],
        (string) ($_POST['csrf_token'] ?? '')
    )) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    try {

        $expectedStatus = filter_var(
            $_POST['expected_status'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!in_array($expectedStatus, [0, 1], true)) {
            throw new RuntimeException('Invalid status.');
        }

        $db->beginTransaction();

        $stmt = $db->prepare(
            "SELECT account_status
             FROM users
             WHERE user_id = ?
             AND role = 'member'
             FOR UPDATE"
        );

        $stmt->execute([$id]);
        $lockedMember = $stmt->fetch();

        if (!$lockedMember) {
            throw new RuntimeException('Member not found.');
        }

        $oldStatus = (int) $lockedMember['account_status'];

        if ($oldStatus !== $expectedStatus) {
            throw new RuntimeException(
                'Member status has already changed.'
            );
        }

        $newStatus = $oldStatus === 1 ? 0 : 1;

        $stmt = $db->prepare(
            "UPDATE users
             SET account_status = ?
             WHERE user_id = ?
             AND role = 'member'"
        );

        $stmt->execute([$newStatus, $id]);

        $actionType = $newStatus === 1
            ? 'ACTIVATE_MEMBER'
            : 'DEACTIVATE_MEMBER';

        $oldValue = $oldStatus === 1
            ? 'Active'
            : 'Inactive';

        $newValue = $newStatus === 1
            ? 'Active'
            : 'Inactive';

        $audit = $db->prepare(
            "INSERT INTO admin_audit_logs
            (
                admin_id,
                target_type,
                target_id,
                action_type,
                old_value,
                new_value
            )
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $audit->execute([
            (int) $_SESSION['user_id'],
            'users',
            $id,
            $actionType,
            $oldValue,
            $newValue
        ]);

        $db->commit();

        header('Location: members.php');
        exit;

    } catch (Throwable $ex) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        error_log($ex->getMessage());

        $error = 'Unable to update member status. Refresh and try again.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Member Status | Meli Admin</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">

</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-header">

            <h1><?= e($action) ?> Member</h1>

            <p>Manage member account status.</p>

        </div>

        <div class="admin-card">

            <h2>Confirm <?= e($action) ?> Account</h2>

            <?php if ($error !== ''): ?>

                <p style="color: #800000;">
                    <?= e($error) ?>
                </p>

            <?php endif; ?>

            <p>
                Are you sure you want to
                <?= e(strtolower($action)) ?>
                this member account?
            </p>

            <p>
                <strong>Member ID:</strong>
                <?= (int) $member['user_id'] ?>
            </p>

            <p>
                <strong>Full Name:</strong>
                <?= e((string) $member['full_name']) ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?= e((string) $member['email']) ?>
            </p>

            <p>
                <strong>Current Status:</strong>

                <?php if ($currentStatus === 1): ?>

                    <span class="status-active">
                        Active
                    </span>

                <?php else: ?>

                    <span class="status-inactive">
                        Inactive
                    </span>

                <?php endif; ?>

            </p>

            <p style="color: #780b0b;">

                <?php if ($currentStatus === 1): ?>

                    This account will be marked inactive.
                    Existing member information and order
                    records will not be deleted.

                <?php else: ?>

                    This member account will be
                    marked active again.

                <?php endif; ?>

            </p>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($_SESSION['member_csrf']) ?>">

                <input type="hidden"
                       name="expected_status"
                       value="<?= $currentStatus ?>">

                <button type="submit"
                        class="admin-btn">

                    Confirm <?= e($action) ?>

                </button>

                <a href="members.php"
                   style="margin-left: 15px;">

                    Cancel

                </a>

            </form>

        </div>

    </main>

</div>

</body>

</html>
