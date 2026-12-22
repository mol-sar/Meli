
<?php
/**
 * Implemented by Melkha 102678
 */
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../app/CategoryRepository.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admin privileges required.');
}

$currentAdminId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$repo = new CategoryRepository();
$allowedTypes = ['attire', 'craft', 'accessory', 'hybrid'];
$errors = [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'delete') {
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            try {
                if ($categoryId > 0 && $repo->delete($categoryId, $currentAdminId)) {
                    $_SESSION['flash_success'] = "Category #{$categoryId} deleted and logged.";
                    header('Location: categories.php');
                    exit;
                } else {
                    $errors[] = 'Selected category could not be found.';
                }
            } catch (PDOException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                    $errors[] = 'Cannot delete this category because products are still assigned to it.';
                } else {
                    error_log('Category delete error: ' . $e->getMessage());
                    $errors[] = 'Database error while deleting category.';
                }
            }
        } else {
            $name        = trim((string) ($_POST['category_name'] ?? ''));
            $type        = (string) ($_POST['category_type'] ?? 'hybrid');
            $description = trim((string) ($_POST['description'] ?? ''));
            $status      = isset($_POST['category_status']) ? 1 : 0;

            if ($name === '' || mb_strlen($name) > 100) {
                $errors[] = 'Category name is required and must be 100 characters or fewer.';
            }
            if (!in_array($type, $allowedTypes, true)) {
                $errors[] = 'Invalid category type selected.';
            }
            if (mb_strlen($description) > 500) {
                $errors[] = 'Description must be 500 characters or fewer.';
            }

            if (empty($errors)) {
                try {
                    if ($action === 'create') {
                        $repo->create($name, $type, $description, $currentAdminId);
                        $_SESSION['flash_success'] = "Category \"{$name}\" created and logged.";
                        header('Location: categories.php');
                        exit;
                    } elseif ($action === 'update') {
                        $categoryId = (int) ($_POST['category_id'] ?? 0);
                        if ($categoryId > 0 && $repo->update($categoryId, $name, $type, $description, $status, $currentAdminId)) {
                            $_SESSION['flash_success'] = "Category \"{$name}\" updated and logged.";
                            header('Location: categories.php');
                            exit;
                        } else {
                            $errors[] = 'Selected category could not be found.';
                        }
                    }
                } catch (PDOException $e) {
                    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                        $errors[] = "A category named \"{$name}\" already exists.";
                    } else {
                        error_log('Category save error: ' . $e->getMessage());
                        $errors[] = 'Database error while saving category.';
                    }
                }
            }
        }
    }
}

$editCategory = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $editCategory = $repo->findById($editId);
    }
}

$categories = $repo->getAllWithProductCount();

function e(?string $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Category Management | Meli Admin</title>

    <link rel="stylesheet"
          href="../assets/css/admin.css">

    <style>

        .category-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .category-field {
            padding: 16px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 6px;
        }

        .category-field label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #756b60;
            margin-bottom: 10px;
        }

        .category-field input[type="text"],
        .category-field select,
        .category-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 5px;
            font-size: 15px;
            font-family: inherit;
            background: #ffffff;
        }

        .category-field textarea {
            min-height: 90px;
            resize: vertical;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .category-actions-bar {
            margin-top: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .checkbox-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .checkbox-row label {
            margin: 0;
            font-size: 14px;
            color: inherit;
        }

        .cat-alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .cat-alert-success {
            background: #eef4ec;
            border: 1px solid #b9d2b2;
            color: #2c5224;
        }

        .cat-alert-error {
            background: #fbeaea;
            border: 1px solid #e3b4b4;
            color: #8a1c1c;
        }

        .cat-btn-edit,
        .cat-btn-delete,
        .cat-btn-cancel {
            display: inline-block;
            padding: 8px 12px;
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-family: inherit;
            white-space: nowrap;
        }

        .cat-btn-edit,
        .cat-btn-cancel {
            background: #805537;
        }

        .cat-btn-delete {
            background: var(--primary);
        }

        .cat-btn-edit:hover,
        .cat-btn-delete:hover,
        .cat-btn-cancel:hover {
            opacity: 0.85;
        }

        .category-actions {
            display: flex;
            flex-wrap: nowrap;
            gap: 6px;
            align-items: center;
        }

        .admin-table thead th {
            background-color: #3d0407;
            color: #F7F4E8;
        }

        @media (max-width: 768px) {
            .category-grid {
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

            <h1>Category Management</h1>

            <p>Create, update, and manage product categories.</p>

        </div>

        <?php if ($flashSuccess): ?>
            <div class="cat-alert cat-alert-success">
                <?= e($flashSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="cat-alert cat-alert-error">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Add / Edit Category Form -->

        <div class="admin-card" style="margin-bottom: 24px;">

            <h2>
                <?= $editCategory ? 'Edit Category #' . (int) $editCategory['category_id'] : 'Add New Category' ?>
            </h2>

            <form method="POST" action="categories.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
                <?php if ($editCategory): ?>
                    <input type="hidden" name="category_id" value="<?= (int) $editCategory['category_id'] ?>">
                <?php endif; ?>

                <div class="category-grid">

                    <div class="category-field">
                        <label for="category_name">Category Name *</label>
                        <input
                            type="text"
                            id="category_name"
                            name="category_name"
                            maxlength="100"
                            required
                            placeholder="e.g., Iban Ngepan & Attire"
                            value="<?= e($editCategory['category_name'] ?? ($_POST['category_name'] ?? '')) ?>"
                        >
                    </div>

                    <div class="category-field">
                        <label for="category_type">Category Type *</label>
                        <?php $selectedType = $editCategory['category_type'] ?? ($_POST['category_type'] ?? 'hybrid'); ?>
                        <select id="category_type" name="category_type">
                            <?php foreach ($allowedTypes as $t): ?>
                                <option value="<?= e($t) ?>" <?= $selectedType === $t ? 'selected' : '' ?>>
                                    <?= ucfirst($t) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="category-field full-width">
                        <label for="description">Description</label>
                        <textarea
                            id="description"
                            name="description"
                            maxlength="500"
                            placeholder="Brief summary of attire or crafts in this category..."
                        ><?= e($editCategory['description'] ?? ($_POST['description'] ?? '')) ?></textarea>
                    </div>

                    <?php if ($editCategory): ?>
                        <div class="category-field full-width">
                            <div class="checkbox-row">
                                <input
                                    type="checkbox"
                                    id="category_status"
                                    name="category_status"
                                    value="1"
                                    <?= ((int) $editCategory['category_status'] === 1) ? 'checked' : '' ?>
                                >
                                <label for="category_status">Active (visible on storefront)</label>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

                <div class="category-actions-bar">
                    <button type="submit" class="admin-btn">
                        <?= $editCategory ? 'Save Changes' : 'Create Category' ?>
                    </button>

                    <?php if ($editCategory): ?>
                        <a href="categories.php" class="cat-btn-cancel">Cancel</a>
                    <?php endif; ?>
                </div>

            </form>

        </div>

        <!-- Category List -->

        <div class="admin-card">

            <h2>All Categories (<?= count($categories) ?>)</h2>

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Products</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($categories as $cat): ?>

                        <tr>

                            <td><?= (int) $cat['category_id'] ?></td>

                            <td>
                                <strong><?= e($cat['category_name']) ?></strong>
                                <?php if (!empty($cat['description'])): ?>
                                    <div style="font-size: 13px; color: #756b60; margin-top: 4px;">
                                        <?= e($cat['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td><?= e(ucfirst($cat['category_type'])) ?></td>

                            <td><?= (int) $cat['product_count'] ?></td>

                            <td>
                                <?php if ((int) $cat['category_status'] === 1): ?>
                                    <span class="status-active">Active</span>
                                <?php else: ?>
                                    <span class="status-inactive">Hidden</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="category-actions">
                                    <a class="cat-btn-edit"
                                       href="categories.php?edit=<?= (int) $cat['category_id'] ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="categories.php"
                                          style="display: inline; margin: 0;"
                                          onsubmit="return confirm('Delete this category?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                                        <button type="submit" class="cat-btn-delete">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">
                                No categories found.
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