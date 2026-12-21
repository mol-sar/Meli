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
    "SELECT
        user_id,
        full_name,
        email,
        contact_number,
        delivery_address,
        postcode,
        city,
        state,
        account_status,
        created_at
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
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Member Details | Meli Admin</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">

    <style>

        .member-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .member-field {
            padding: 16px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 6px;
            overflow-wrap: anywhere;
        }

        .member-field label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #756b60;
            margin-bottom: 10px;
        }

        .member-field p {
            margin: 0;
            font-size: 16px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .member-section {
            margin: 25px 0 18px;
            color: var(--primary);
        }

        .member-footer {
            margin-top: 25px;
        }

        @media (max-width: 768px) {
            .member-grid {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-header">

            <h1>Member Details</h1>

            <p>View registered member information.</p>

        </div>

        <div class="admin-card">

            <h2><?= e((string) $member['full_name']) ?></h2>

            <p>
                Member ID:
                <?= (int) $member['user_id'] ?>
            </p>

            <?php if ((int) $member['account_status'] === 1): ?>

                <span class="status-active">Active</span>

            <?php else: ?>

                <span class="status-inactive">Inactive</span>

            <?php endif; ?>

            <h3 class="member-section">
                Personal Information
            </h3>

            <div class="member-grid">

                <div class="member-field">

                    <label>Full Name</label>

                    <p><?= e((string) $member['full_name']) ?></p>

                </div>

                <div class="member-field">

                    <label>Email Address</label>

                    <p><?= e((string) $member['email']) ?></p>

                </div>

                <div class="member-field">

                    <label>Contact Number</label>

                    <p><?= e((string) $member['contact_number']) ?></p>

                </div>

                <div class="member-field">

                    <label>Registration Date</label>

                    <p>
                        <?= e(date(
                            'd M Y, h:i A',
                            strtotime($member['created_at'])
                        )) ?>
                    </p>

                </div>

            </div>

            <h3 class="member-section">
                Delivery Information
            </h3>

            <div class="member-grid">

                <div class="member-field full-width">

                    <label>Delivery Address</label>

                    <p>
                        <?= e((string) $member['delivery_address']) ?>
                    </p>

                </div>

                <div class="member-field">

                    <label>Postcode</label>

                    <p><?= e((string) $member['postcode']) ?></p>

                </div>

                <div class="member-field">

                    <label>City</label>

                    <p><?= e((string) $member['city']) ?></p>

                </div>

                <div class="member-field">

                    <label>State</label>

                    <p><?= e((string) $member['state']) ?></p>

                </div>

            </div>

            <div class="member-footer">

                <a href="members.php" class="admin-btn">
                    &larr; Back to Member Management
                </a>

            </div>

        </div>

    </main>

</div>

</body>

</html>
