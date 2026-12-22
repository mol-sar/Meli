
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>About Us | Meli</title>

    <link rel="stylesheet" href="assets/css/meli.css">

    <style>
        .about-page {
            max-width: 1050px;
            margin: 50px auto;
            padding: 0 25px;
            color: #382b25;
        }

        .about-intro {
            margin-bottom: 40px;
        }

        .about-intro .section-label {
            letter-spacing: 2px;
            font-size: 13px;
            color: #8a786b;
        }

        .about-intro h1 {
            color: #6D0808;
            font-size: 46px;
            margin: 10px 0;
        }

        .about-intro p:not(.section-label) {
            font-size: 17px;
            line-height: 1.7;
            max-width: 750px;
        }

        .about-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-bottom: 30px;
        }

        .about-card {
            background: white;
            border: 1px solid #e0dcd3;
            padding: 28px;
        }

        .about-card h2,
        .about-cta h2 {
            color: #6D0808;
            font-size: 24px;
            border-bottom: 1px solid #eee;
            padding-bottom: 12px;
        }

        .about-card ul {
            padding-left: 20px;
            line-height: 1.7;
        }

        .about-card li {
            margin-bottom: 12px;
        }

        .about-cta {
            background: white;
            border: 1px solid #e0dcd3;
            padding: 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .about-cta h2 {
            border: none;
            margin: 0 0 10px;
        }

        .about-cta p {
            color: #6b5a5a;
        }

        @media (max-width: 700px) {
            .about-grid {
                grid-template-columns: 1fr;
            }

            .about-cta {
                flex-direction: column;
                align-items: flex-start;
            }

            .about-intro h1 {
                font-size: 36px;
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