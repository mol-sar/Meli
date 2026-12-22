<?php
/**
 * Implemented by Melkha 102678
 */
declare(strict_types=1);

require_once __DIR__ . '/../app/CategoryRepository.php';

$categoryRepo = new CategoryRepository();
$activeCategories = $categoryRepo->getActiveCategories();
$selectedCategoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
?>
<nav class="meli-category-nav" aria-label="Product Categories">
    <a href="catalog.php" class="cat-pill <?= $selectedCategoryId === 0 ? 'active' : '' ?>">
        All Sarawak Attire &amp; Crafts
    </a>
    <?php foreach ($activeCategories as $cat): ?>
        <?php $catId = (int) $cat['category_id']; ?>
        <a
            href="catalog.php?category_id=<?= $catId ?>"
            class="cat-pill <?= $selectedCategoryId === $catId ? 'active' : '' ?>"
            title="<?= htmlspecialchars((string) ($cat['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
        >
            <?= htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
        </a>
    <?php endforeach; ?>
</nav>