<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/app/ProductRepository.php';
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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
    SELECT variant_id AS id, stock_category, stock_quantity
    FROM product_variants
    WHERE product_id = ?
    AND variant_status = 1
    ORDER BY variant_id ASC
");

$stmt->execute([$productId]);
$variantRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stock quantities and first active variant per category
$retailStock = 0;
$rentalStock = 0;
$retailVariantId = 0;
$rentalVariantId = 0;

foreach ($variantRows as $row) {
    $qty = (int) $row['stock_quantity'];
    if ($row['stock_category'] === 'retail') {
        $retailStock += $qty;
        if ($retailVariantId === 0 && $qty > 0) {
            $retailVariantId = (int) $row['id'];
        }
    } elseif ($row['stock_category'] === 'rental') {
        $rentalStock += $qty;
        if ($rentalVariantId === 0 && $qty > 0) {
            $rentalVariantId = (int) $row['id'];
        }
    }
}

// Product information
$productType = $product['product_type'];
$canSell = in_array($productType, ['retail', 'both'], true);
$canRent = in_array($productType, ['rental', 'both'], true);

$pageTitle = htmlspecialchars($product['product_name']);
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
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

                            <?php if ($retailStock > 0 && $product['selling_price'] !== null): ?>
                                <form action="cart_action.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="order_type" value="buy">
                                    <input type="hidden" name="product_id" value="<?= $productId ?>">
                                    <input type="hidden" name="variant_id" value="<?= $retailVariantId ?>">
                                    <input type="number" name="quantity" value="1" min="1" max="<?= $retailStock ?>" required>
                                    <button type="submit" class="btn">Add to Cart</button>
                                </form>
                            <?php endif; ?>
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

                            <?php if ($rentalStock > 0 && $product['daily_rental_price'] !== null): ?>
                                <form action="cart_action.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="order_type" value="rental">
                                    <input type="hidden" name="product_id" value="<?= $productId ?>">
                                    <input type="hidden" name="variant_id" value="<?= $rentalVariantId ?>">
                                    <label for="rental_start_date">Start:</label>
                                    <input type="date" id="rental_start_date" name="rental_start_date" min="<?= $today ?>" value="<?= $today ?>" required>
                                    <label for="rental_end_date">End:</label>
                                    <input type="date" id="rental_end_date" name="rental_end_date" min="<?= $tomorrow ?>" value="<?= $tomorrow ?>" required>
                                    <input type="number" name="quantity" value="1" min="1" max="<?= $rentalStock ?>" required>
                                    <button type="submit" class="btn">Rent Item</button>
                                </form>
                            <?php endif; ?>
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