
<?php
require_once __DIR__ . '/app/ProductRepository.php';
require_once __DIR__ . '/config/db.php';

$productRepository = new ProductRepository();
$db = getDbConnection();

// Get product ID from URL
$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($productId <= 0) {
    header('Location: products.php');
    exit;
}

// Retrieve product information
$product = $productRepository->findById($productId);

// Redirect if product does not exist or is inactive
if (!$product || (int) $product['availability_status'] !== 1) {
    header('Location: products.php');
    exit;
}

// Retrieve active product variants and stock
$stmt = $db->prepare("
    SELECT stock_category, SUM(stock_quantity) AS total_stock
    FROM product_variants
    WHERE product_id = ?
    AND variant_status = 1
    GROUP BY stock_category
");

$stmt->execute([$productId]);
$stockRows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Stock quantities
$retailStock = (int) ($stockRows['retail'] ?? 0);
$rentalStock = (int) ($stockRows['rental'] ?? 0);

// Product information
$productType = $product['product_type'];
$canSell = in_array($productType, ['retail', 'both'], true);
$canRent = in_array($productType, ['rental', 'both'], true);

$pageTitle = htmlspecialchars($product['product_name']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | Meli</title>
    <link rel="stylesheet" href="assets/css/meli.css">
</head>

<body>

<?php include __DIR__ . '/partials/header.php'; ?>

<main class="product-details-page">

    <div class="product-details-container">

        <a href="products.php" class="back-to-catalogue">
            ← Back to Catalogue
        </a>

        <div class="product-details-layout">

            <!-- Product Image -->
            <div class="product-details-image">
                <img
                    src="<?= htmlspecialchars($product['image_path'] ?? 'assets/images/meli-logo.png') ?>"
                    alt="<?= $pageTitle ?>"
                    onerror="this.onerror=null;this.src='assets/images/meli-logo.png';"
                >
            </div>

            <!-- Product Information -->
            <div class="product-details-info">

                <p class="product-category">
                    <?= htmlspecialchars($product['category_name'] ?? 'Meli Collection') ?>
                </p>

                <h1><?= $pageTitle ?></h1>

                <p class="product-description">
                    <?= nl2br(htmlspecialchars($product['description'] ?? 'No description available.')) ?>
                </p>

                <?php if (!empty($product['material_details'])): ?>
                    <div class="product-material">
                        <strong>Materials:</strong>
                        <?= htmlspecialchars($product['material_details']) ?>
                    </div>
                <?php endif; ?>

                <div class="product-availability">

                    <?php if ($canSell): ?>
                        <div class="product-option">
                            <h3>Purchase</h3>

                            <?php if ($product['selling_price'] !== null): ?>
                                <p class="detail-price">
                                    RM <?= number_format((float) $product['selling_price'], 2) ?>
                                </p>
                            <?php else: ?>
                                <p>Price to be confirmed</p>
                            <?php endif; ?>

                            <p>
                                <?= $retailStock > 0
                                    ? $retailStock . ' available for purchase'
                                    : 'Currently unavailable' ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if ($canRent): ?>
                        <div class="product-option">
                            <h3>Rental</h3>

                            <?php if ($product['daily_rental_price'] !== null): ?>
                                <p class="detail-price">
                                    RM <?= number_format((float) $product['daily_rental_price'], 2) ?> / day
                                </p>
                            <?php else: ?>
                                <p>Rental price to be confirmed</p>
                            <?php endif; ?>

                            <p>
                                <?= $rentalStock > 0
                                    ? $rentalStock . ' available for rental'
                                    : 'Currently unavailable for rental' ?>
                            </p>
                        </div>
                    <?php endif; ?>

                </div>

                <a href="products.php" class="btn">
                    Continue Exploring
                </a>

            </div>

        </div>

    </div>

</main>

</body>
</html>
