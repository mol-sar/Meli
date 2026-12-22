<?php
/**
 * Implemented by Melkha 102678
 */
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Meli</title>
    <link rel="stylesheet" href="assets/css/meli.css?v=2">
    <style>
        body {
            background-color: #f6f1e7;
            color: #2c1e1c;
            margin: 0;
        }

        .meli-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 12px 24px;
            background-color: #f6f1e7;
            border-bottom: 1px solid #e2d8c8;
        }

        .meli-brand img {
            height: 42px !important;
            width: auto !important;
            max-width: 180px !important;
            object-fit: contain;
            display: block;
        }

        .meli-about-wrap {
            max-width: 1080px;
            margin: 0 auto;
            padding: 52px 24px 72px;
        }

        .meli-about-eyebrow {
            font-size: 0.78rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #7c6f64;
            margin: 0 0 8px;
        }

        .meli-about-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(2rem, 3.2vw, 2.7rem);
            color: #5c0d11;
            margin: 0 0 14px;
            line-height: 1.15;
        }

        .meli-about-lead {
            color: #4e4038;
            font-size: 1.04rem;
            line-height: 1.7;
            max-width: 740px;
            margin: 0 0 40px;
        }

        .meli-about-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-bottom: 32px;
        }

        .meli-about-card {
            background-color: #ffffff;
            border: 1px solid #e2d8c8;
            padding: 28px;
        }

        .meli-about-card h2 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.28rem;
            color: #5c0d11;
            margin: 0 0 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid #efe8dc;
        }

        .meli-about-card p,
        .meli-about-card li {
            font-size: 0.95rem;
            color: #3a2b28;
            line-height: 1.65;
        }

        .meli-about-card ul {
            margin: 0;
            padding-left: 18px;
        }

        .meli-about-card li {
            margin-bottom: 8px;
        }

        .meli-about-card li:last-child {
            margin-bottom: 0;
        }

        .meli-about-cta {
            background-color: #ffffff;
            border: 1px solid #e2d8c8;
            padding: 32px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .meli-about-cta h2 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.35rem;
            color: #5c0d11;
            margin: 0 0 6px;
        }

        .meli-about-cta p {
            margin: 0;
            color: #5e5148;
            font-size: 0.95rem;
        }

        .meli-btn {
            background-color: #6b1014;
            color: #ffffff;
            border: 1px solid #6b1014;
            border-radius: 4px;
            padding: 11px 24px;
            font-size: 0.92rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.2s ease;
        }

        .meli-btn:hover {
            background-color: #4f0b0e;
        }

        @media (max-width: 760px) {
            .meli-about-grid {
                grid-template-columns: 1fr;
            }

            .meli-about-wrap {
                padding: 32px 16px 56px;
            }
        }
    </style>
</head>

<body>

    <?php include __DIR__ . '/partials/header.php'; ?>

    <main class="about-page">

        <section class="about-intro">

            <p class="section-label">
                SARAWAK HERITAGE PLATFORM
            </p>

            <h1>About Meli</h1>

            <p>
                Inspired by the Malay word <i>beli</i>, Meli is a
                dedicated single-seller platform bringing authentic
                Sarawakian traditional attire and handcrafted
                keepsakes closer to everyday celebrations, making
                it simple to rent ceremonial sets or purchase
                heritage crafts in one place.
            </p>

        </section>

        <section class="about-grid">

            <div class="about-card">

                <h2>What We Offer</h2>

                <ul>
                    <li>
                        <strong>Traditional Rentals:</strong>
                        Ceremonial sets such as Sape with flexible
                        rental dates and transparent daily pricing.
                    </li>

                    <li>
                        <strong>Handcrafted Retail Goods:</strong>
                        Curated Sarawak crafts including rattan
                        weaving, woven mats, beadwork, and
                        traditional keepsakes.
                    </li>

                    <li>
                        <strong>Secure Transactions:</strong>
                        All orders are processed through a secure
                        checkout with clear shipping and return policies.
                    </li>
                </ul>

            </div>

            <div class="about-card">

                <h2>Our Care &amp; Policies</h2>

                <ul>
                    <li>
                        <strong>2–3 Day Turnaround Buffer:</strong>
                        Every rental booking automatically includes
                        a maintenance window for cleaning and
                        inspection between customers.
                    </li>

                    <li>
                        <strong>Security Deposit:</strong>
                        Refundable deposits apply to rental items
                        to help preserve delicate textiles and beadwork.
                    </li>

                    <li>
                        <strong>7-Day Exchange Terms:</strong>
                        Retail crafts are packed carefully for
                        Sarawak courier delivery with straightforward
                        exchange support.
                    </li>
                </ul>

            </div>

        </section>

        <section class="about-cta">

            <div>
                <h2>Explore the Collection</h2>

                <p>
                    Browse available attire sets for rental and
                    authentic Sarawak crafts ready to ship.
                </p>
            </div>

            <a href="products.php" class="btn">
                Browse Catalogue
            </a>

        </section>

    </main>

    <footer class="meli-footer">
        <h2>meli.</h2>

        <p>Discover Sarawak's heritage.</p>

        <p>
            &copy; <?= date('Y') ?> Meli.
            All rights reserved.
        </p>
    </footer>

</body>
</html>