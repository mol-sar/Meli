<?php
require_once __DIR__ . '/app/ProductRepository.php';

$productRepository = new ProductRepository();

// Get filter values from URL
$search = trim($_GET['search'] ?? '');
$categoryId = !empty($_GET['category']) ? (int) $_GET['category'] : null;
$type = $_GET['type'] ?? 'all';
$sort = $_GET['sort'] ?? 'newest';

// Pagination
$limit = 12;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Get products
$products = $productRepository->getCatalogue(
    search: $search,
    categoryId: $categoryId,
    type: $type,
    sort: $sort,
    limit: $limit,
    offset: $offset
);

$totalProducts = $productRepository->countCatalogue(
    search: $search,
    categoryId: $categoryId,
    type: $type
);

$totalPages = max(1, (int) ceil($totalProducts / $limit));

// Get categories
require_once __DIR__ . '/app/CategoryRepository.php';
$categoryRepository = new CategoryRepository();
$categories = $categoryRepository->getActiveCategories();

// Helper for preserving filters in pagination
function catalogueUrl(array $changes = []): string {
    $params = array_merge($_GET, $changes);
    return 'products.php?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Collection | Meli</title>
    <link rel="stylesheet" href="assets/css/meli.css">
</head>

<body>

<?php include __DIR__ . '/partials/header.php'; ?>

<main class="catalogue-page">

    <section class="catalogue-intro">
        <p class="catalogue-label">THE MELI COLLECTION</p>
        <h1>Discover Our Collection</h1>
        <p>
            Explore the beauty of Sarawak through traditional crafts,
            handmade treasures and cultural artistry.
        </p>
    </section>

    <section class="catalogue-container">

        <div class="catalogue-heading">
            <div>
                <p class="catalogue-label">MADE WITH HERITAGE</p>
                <h2>Our Products</h2>
            </div>

            <p class="catalogue-count">
                <?= $totalProducts ?> products
            </p>
        </div>

        <form method="GET" action="products.php" class="catalogue-filters">

            <div class="filter-search">
                <input
                    type="text"
                    name="search"
                    placeholder="Search products..."
                    value="<?= htmlspecialchars($search) ?>"
                >
            </div>

            <select name="category">
                <option value="">All Categories</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= $category['category_id'] ?>"
                        <?= $categoryId === (int) $category['category_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="type">
                <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>All Types</option>
                <option value="retail" <?= $type === 'retail' ? 'selected' : '' ?>>Retail</option>
                <option value="rental" <?= $type === 'rental' ? 'selected' : '' ?>>Rental</option>
            </select>

            <select name="sort">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A–Z</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>

            <button type="submit" class="btn">Apply</button>

            <a href="products.php" class="filter-reset">Reset</a>

        </form>

        <div class="product-grid">

            <?php if (!empty($products)): ?>

                <?php foreach ($products as $product): ?>

                    <article class="product-card">

                        <a href="product-details.php?id=<?= (int) $product['product_id'] ?>"
                           class="product-image-link">

                            <div class="product-image">
                                <img
                                    src="<?= htmlspecialchars($product['image_path'] ?? 'assets/images/meli-logo.png') ?>"
                                    alt="<?= htmlspecialchars($product['product_name']) ?>"
                                    onerror="this.onerror=null;this.src='assets/images/meli-logo.png';"
                                >
                            </div>

                        </a>

                        <div class="product-info">

                            <p class="product-category">
                                <?= htmlspecialchars($product['category_name']) ?>
                            </p>

                            <h3>
                                <?= htmlspecialchars($product['product_name']) ?>
                            </h3>

                            <div class="product-price">

                            <?php if ($product['selling_price'] !== null): ?>
                                <p>
                                    RM <?= number_format((float) $product['selling_price'], 2) ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($product['daily_rental_price'] !== null): ?>
                                <p>
                                    RM <?= number_format((float) $product['daily_rental_price'], 2) ?> / day
                                </p>
                            <?php endif; ?>

                        </div>

                            <a
                                href="product-details.php?id=<?= (int) $product['product_id'] ?>"
                                class="product-view-link"
                            >
                                View Product →
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="catalogue-empty">
                    <h3>No products found</h3>
                    <p>Try changing your search or filters.</p>
                    <a href="products.php" class="btn">View All Products</a>
                </div>

            <?php endif; ?>

        </div>

        <?php if ($totalPages > 1): ?>

            <nav class="catalogue-pagination">

                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars(catalogueUrl(['page' => $page - 1])) ?>">
                        ← Previous
                    </a>
                <?php endif; ?>

                <span>Page <?= $page ?> of <?= $totalPages ?></span>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= htmlspecialchars(catalogueUrl(['page' => $page + 1])) ?>">
                        Next →
                    </a>
                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </section>

</main>

<script src="assets\css/js/meli.js"></script> 

</body>
</html>
