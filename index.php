<?php
require_once __DIR__ . '/app/ProductRepository.php';

$productRepository = new ProductRepository();

$featuredProducts = $productRepository->getCatalogue(
    search: '',
    categoryId: null,
    type: 'all',
    sort: 'newest',
    limit: 4,
    offset: 0
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meli | Discover Sarawak's Heritage</title>

    <link rel="stylesheet" href="assets/css/meli.css">
</head>
<body>

    <?php include 'partials/header.php'; ?>
        <main>

            <section class="hero-banner">
                <div class="hero-content">
                    <p class="hero-label">CELEBRATING SARAWAK'S HERITAGE</p>

                    <h1>Tradition, woven into everyday life.</h1>

                    <p>
                        Discover the beauty of Sarawak's traditional crafts,
                        textiles and handmade treasures.
                    </p>

                    <a href="products.php" class="btn">Explore Collection</a>
                </div>
            </section>


        <!-- Categories Section -->
        <section class="home-section">
            <div class="section-heading">
                <p class="section-label">EXPLORE MELI</p>
                <h2>Our Collections</h2>
                <p>Explore the artistry and craftsmanship of Sarawak.</p>
            </div>

            <div class="category-grid">

                <a href="products.php" class="category-card">
                    <div class="category-image-placeholder"></div>
                    <h3>Traditional Textiles</h3>
                    <span>Explore Collection →</span>
                </a>

                <a href="products.php" class="category-card">
                    <div class="category-image-placeholder"></div>
                    <h3>Traditional Beadwork</h3>
                    <span>Explore Collection →</span>
                </a>

                <a href="products.php" class="category-card">
                    <div class="category-image-placeholder"></div>
                    <h3>Rattan & Woven Crafts</h3>
                    <span>Explore Collection →</span>
                </a>

                <a href="products.php" class="category-card">
                    <div class="category-image-placeholder"></div>
                    <h3>Wood Carvings</h3>
                    <span>Explore Collection →</span>
                </a>

            </div>
        </section>


       
        <!-- Featured Products Section -->
        <section class="featured-section">
            <div class="section-heading">
                <p class="section-label">HANDPICKED FOR YOU</p>
                <h2>Featured Pieces</h2>
                <p>A selection of traditional crafts and cultural treasures.</p>
            </div>

            <div class="featured-grid">

                <?php foreach ($featuredProducts as $product): ?>

                    <div class="featured-card">

                        <div class="product-image-placeholder">
                            <span>Product Image</span>
                        </div>

                        <div class="featured-info">

                            <p class="product-category">
                                <?= htmlspecialchars($product['category_name']) ?>
                            </p>

                            <h3>
                                <?= htmlspecialchars($product['product_name']) ?>
                            </h3>

                            <p class="product-price">
                                RM <?= number_format(
                                    (float)($product['selling_price'] ?? $product['daily_rental_price'] ?? 0),
                                    2
                                ) ?>
                            </p>

                            <a href="products.php" class="product-link">
                                View Product →
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

                <?php if (empty($featuredProducts)): ?>
                    <p>No featured products available yet.</p>
                <?php endif; ?>

            </div>

            <div class="view-all">
                <a href="products.php" class="btn">View All Products</a>
            </div>
        </section>



        <!-- About Section -->
        <section class="home-about">
            <div>
                <p class="section-label">OUR STORY</p>
                <h2>Discover the heritage behind every piece.</h2>
                <p>
                    Meli brings together traditional attire and
                    handcrafted treasures that celebrate the
                    culture, creativity and craftsmanship of Sarawak.
                </p>
                <a href="about.php" class="btn">Learn More</a>
            </div>
        </section>

    </main>


    <!-- Footer -->
    <footer class="meli-footer">
        <h2>meli.</h2>
        <p>Discover Sarawak's heritage.</p>
        <p>&copy; <?php echo date('Y'); ?> Meli. All rights reserved.</p>
    </footer>

</body>
</html>
