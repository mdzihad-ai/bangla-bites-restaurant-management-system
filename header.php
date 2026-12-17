
<?php

// ============================================
// 1. PAGE CONFIGURATION
// ============================================

$pageTitle = $pageTitle ?? 'Authentic Bangladeshi Restaurant in Indonesia';

$activePage = $activePage ?? '';

$siteName = setting('restaurant_name', 'BANGLA BITES');

$isLoggedIn = (bool) customer();

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta
        name="description"
        content="Discover authentic Bangladeshi cuisine at Bangla Bites in Indonesia."
    >

    <title>
        <?= e($pageTitle) ?> | <?= e($siteName) ?>
    </title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap"
        rel="stylesheet"
    >

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Font Awesome -->
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        rel="stylesheet"
    >

    <!-- Custom CSS -->
    <link
        href="assets/css/style.css"
        rel="stylesheet"
    >

</head>

<body>

    <!-- ========================================
         2. NAVIGATION BAR
    ========================================= -->

    <nav class="navbar navbar-expand-lg navbar-dark site-nav sticky-top">

        <div class="container">

            <!-- Brand Logo -->
            <a class="navbar-brand brand" href="index.php">

                <span class="brand-mark">BB</span>

                BANGLA
                <span>BITES</span>

            </a>

            <!-- Mobile Navigation Toggle -->
            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav"
                aria-controls="mainNav"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >

                <span class="navbar-toggler-icon"></span>

            </button>

            <!-- Navigation Links -->
            <div class="collapse navbar-collapse" id="mainNav">

                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                    <!-- Main Navigation Menu -->
                    <?php

                    foreach (
                        [
                            'Home' => 'index.php',
                            'About' => 'about.php',
                            'Menu' => 'menu.php',
                            'Reviews' => 'reviews.php',
                            'Contact' => 'contact.php',
                            'Location' => 'location.php'
                        ] as $label => $url
                    ):

                    ?>

                        <li class="nav-item">

                            <a
                                class="nav-link <?= $activePage === $label ? 'active' : '' ?>"
                                href="<?= e($url) ?>"
                            >
                                <?= e($label) ?>
                            </a>

                        </li>

                    <?php endforeach; ?>

                    <!-- Shopping Cart -->
                    <li class="nav-item">

                        <a class="nav-link cart-link" href="cart.php">

                            <i class="fa-solid fa-bag-shopping"></i>

                            Cart

                            <span class="cart-count">
                                <?= array_sum($_SESSION['cart'] ?? []) ?>
                            </span>

                        </a>

                    </li>

                    <!-- Customer Authentication -->
                    <?php if ($isLoggedIn): ?>

                        <!-- My Orders -->
                        <li class="nav-item ms-lg-2">

                            <a
                                class="btn btn-gold btn-sm px-3"
                                href="order-history.php"
                            >

                                <i class="fa-solid fa-receipt me-1"></i>

                                My Orders

                            </a>

                        </li>

                        <!-- Customer Logout -->
                        <li class="nav-item ms-lg-2">

                            <a
                                class="nav-link text-warning"
                                href="logout.php"
                                onclick="return confirm('Are you sure you want to log out?');"
                            >

                                <i class="fa-solid fa-right-from-bracket me-1"></i>

                                Logout

                            </a>

                        </li>

                    <?php else: ?>

                        <!-- Customer Login -->
                        <li class="nav-item ms-lg-2">

                            <a
                                class="btn btn-gold btn-sm px-3"
                                href="login.php"
                            >

                                <i class="fa-solid fa-user me-1"></i>

                                Login

                            </a>

                        </li>

                    <?php endif; ?>

                </ul>

            </div>

        </div>

    </nav>

    <!-- ========================================
         3. MAIN CONTENT
    ========================================= -->

    <main>

        <div class="container pt-3">

            <?php show_flash(); ?>

        </div>
