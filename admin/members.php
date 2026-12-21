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

$search = trim((string) ($_GET['search'] ?? ''));

/* Member Statistics */

$stats = $db->query("
    SELECT
        COUNT(*) AS total_members,
        COALESCE(SUM(account_status = 1), 0)
            AS active_members,
        COALESCE(SUM(account_status = 0), 0)
            AS inactive_members
    FROM users
    WHERE role = 'member'
")->fetch();

/* Search Members */

$sql = "
    SELECT
        user_id,
        full_name,
        email,
        contact_number,
        city,
        state,
        account_status,
        created_at
    FROM users
    WHERE role = 'member'
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            full_name LIKE ?
            OR email LIKE ?
            OR contact_number LIKE ?
        )
    ";

    $keyword = '%' . $search . '%';

    $params = [
        $keyword,
        $keyword,
        $keyword
    ];
}

$sql .= " ORDER BY user_id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$members = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Member Management | Meli Admin</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">

    <style>

        .member-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }

        .member-stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 24px;
        }

        .member-stat-card h3 {
            font-size: 15px;
            margin: 0 0 12px;
        }

        .member-stat-card strong {
            font-size: 32px;
            color: var(--primary);
        }

        .member-search {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 24px;
        }

        .member-search input {
            width: 350px;
            max-width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 5px;
            font-size: 14px;
        }

        .btn-view,
        .btn-activate,
        .btn-deactivate {
            display: inline-block;
            padding: 8px 12px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .btn-view {
            background: #805537;
        }

        .btn-activate {
            background: #77816c;
        }

        .btn-deactivate {
            background: var(--primary);
        }

        .btn-view:hover,
        .btn-activate:hover,
        .btn-deactivate:hover {
            opacity: 0.8;
        }

        .member-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .reset-link {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
        }

        @media (max-width: 768px) {

            .member-stats {
                grid-template-columns: 1fr;
            }

            .member-search input {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-header">

            <h1>Member Management</h1>

            <p>
                Manage registered members
                and account status.
            </p>

        </div>

        <!-- Member Statistics -->

        <div class="member-stats">

            <div class="member-stat-card">

                <h3>Total Members</h3>

                <strong>
                    <?= (int) $stats['total_members'] ?>
                </strong>

            </div>

            <div class="member-stat-card">

                <h3>Active Members</h3>

                <strong>
                    <?= (int) $stats['active_members'] ?>
                </strong>

            </div>

            <div class="member-stat-card">

                <h3>Inactive Members</h3>

                <strong>
                    <?= (int) $stats['inactive_members'] ?>
                </strong>

            </div>

        </div>

        <!-- Member List -->

        <div class="admin-card">

            <h2>
                Registered Members (<?= count($members) ?>)
            </h2>

            <!-- Search Form -->

            <form method="GET"
                  class="member-search">

                <input
                    type="search"
                    name="search"
                    placeholder="Search name, email or contact..."
                    value="<?= e($search) ?>">

                <button type="submit"
                        class="admin-btn">
                    Search
                </button>

                <?php if ($search !== ''): ?>

                    <a href="members.php"
                       class="reset-link">
                        Reset
                    </a>

                <?php endif; ?>

            </form>

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Contact Number</th>
                            <th>Location</th>
                            <th>Registered Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($members as $member): ?>

                        <tr>

                            <td>
                                <?= (int) $member['user_id'] ?>
                            </td>

                            <td>
                                <?= e($member['full_name']) ?>
                            </td>

                            <td>
                                <?= e($member['email']) ?>
                            </td>

                            <td>
                                <?= e($member['contact_number']) ?>
                            </td>

                            <td>
                                <?= e($member['city']) ?>,
                                <?= e($member['state']) ?>
                            </td>

                            <td>
                                <?= e(date(
                                    'd M Y',
                                    strtotime($member['created_at'])
                                )) ?>
                            </td>

                            <td>

                                <?php if ((int) $member['account_status'] === 1): ?>

                                    <span class="status-active">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="status-inactive">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <div class="member-actions">

                                    <a class="btn-view"
                                       href="member-view.php?id=<?= (int) $member['user_id'] ?>">
                                        View
                                    </a>

                                    <?php if ((int) $member['account_status'] === 1): ?>

                                        <a class="btn-deactivate"
                                           href="member-status.php?id=<?= (int) $member['user_id'] ?>">
                                            Deactivate
                                        </a>

                                    <?php else: ?>

                                        <a class="btn-activate"
                                           href="member-status.php?id=<?= (int) $member['user_id'] ?>">
                                            Activate
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($members)): ?>

                        <tr>

                            <td colspan="8"
                                style="text-align: center;">
                                No members found.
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