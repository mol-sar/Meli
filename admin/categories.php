<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../app/CategoryRepository.php';
// Ensure only admins can access this page
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admin privileges required.');
}

$currentAdminId = (int) ($_SESSION['user_id'] ?? 1);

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
// Handle category creation, update, or deletio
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meli Admin — Category Management</title>
    <link rel="stylesheet" href="../assets/css/meli.css">
<style>
    .meli-admin-topbar {
        background-color: #6D0808;
        color: #F7F4E8;
        border-bottom: 3px solid #2D0000;
        padding: 0.9rem 2rem;
    }
    .meli-admin-topbar .meli-brand img {
    filter: brightness(0) invert(1);
    opacity: 0.96;
    height: 44px;
    width: auto;
}
    .meli-admin-topbar .meli-brand,
    .meli-admin-topbar .meli-brand span,
    .meli-admin-topbar .meli-header-tag {
        color: #F7F4E8;
        opacity: 1;
    }
</style>
    
</head>
<body>
<header class="meli-header meli-admin-topbar">
    <a class="meli-brand" href="categories.php">
        <img src="../assets/images/meli-logo.png" alt="Meli">
        <span>Meli Admin</span>
    </a>
    <div class="meli-header-tag">Category Management</div>
</header>

<main class="meli-container">
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><?= e($flashSuccess) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <div><?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="meli-card">
        <h2><?= $editCategory ? 'Edit Category #' . (int) $editCategory['category_id'] : 'Add New Category' ?></h2>
        <form method="POST" action="categories.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
            <?php if ($editCategory): ?>
                <input type="hidden" name="category_id" value="<?= (int) $editCategory['category_id'] ?>">
            <?php endif; ?>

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

            <label for="category_type">Category Type *</label>
            <?php $selectedType = $editCategory['category_type'] ?? ($_POST['category_type'] ?? 'hybrid'); ?>
            <select id="category_type" name="category_type">
                <?php foreach ($allowedTypes as $t): ?>
                    <option value="<?= e($t) ?>" <?= $selectedType === $t ? 'selected' : '' ?>>
                        <?= ucfirst($t) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                maxlength="500"
                placeholder="Brief summary of attire or crafts in this category..."
            ><?= e($editCategory['description'] ?? ($_POST['description'] ?? '')) ?></textarea>

            <?php if ($editCategory): ?>
                <div class="checkbox-row">
                    <input
                        type="checkbox"
                        id="category_status"
                        name="category_status"
                        value="1"
                        <?= ((int) $editCategory['category_status'] === 1) ? 'checked' : '' ?>
                    >
                    <label for="category_status" style="margin:0;">Active (visible on storefront)</label>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn">
                <?= $editCategory ? 'Save Changes' : 'Create Category' ?>
            </button>
            <?php if ($editCategory): ?>
                <a href="categories.php" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="meli-card">
        <h2>All Categories (<?= count($categories) ?>)</h2>
        <table>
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
                                <div style="font-size:0.82rem; color:var(--meli-text-muted); margin-top:0.2rem;">
                                    <?= e($cat['description']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-type"><?= e($cat['category_type']) ?></span></td>
                        <td><?= (int) $cat['product_count'] ?></td>
                        <td>
                            <?php if ((int) $cat['category_status'] === 1): ?>
                                <span class="badge badge-active">Active</span>
                            <?php else: ?>
                                <span class="badge badge-inactive">Hidden</span>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <a class="action-link" href="categories.php?edit=<?= (int) $cat['category_id'] ?>">Edit</a>
                            <form method="POST" action="categories.php" style="display:inline; margin-left:0.6rem;" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                                <button type="submit" style="background:none; border:none; padding:0; color:#9E1B1B; font-weight:700; cursor:pointer; font-family:inherit; font-size:0.9rem;">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
