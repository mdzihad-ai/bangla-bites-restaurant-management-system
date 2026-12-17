
<?php
require_once __DIR__ . '/../includes/functions.php';

require_admin();

function admin_header(string $title, string $active = ''): void
{
    ?>
    <!doctype html>
    <html lang="en">

    <head>
        <meta charset="utf-8">

        <meta
            name="viewport"
            content="width=device-width, initial-scale=1"
        >

        <title>
            <?= e($title) ?> | BANGLA BITES Admin
        </title>

        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >

        <link
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
            rel="stylesheet"
        >

        <link
            href="../assets/css/style.css"
            rel="stylesheet"
        >
    </head>

    <body class="admin-shell">

        <div class="container-fluid">
            <div class="row">

                <aside class="col-lg-2 admin-sidebar p-3">

                    <a
                        class="navbar-brand brand mb-4"
                        href="index.php"
                    >
                        BANGLA <span>BITES</span>
                    </a>

                    <div class="small text-uppercase text-white-50 mb-2">
                        Management
                    </div>

                    <?php
                    $links = [
                        'Dashboard' => 'index.php',
                        'Foods' => 'foods.php',
                        'Categories' => 'categories.php',
                        'Orders' => 'orders.php',
                        'Customers' => 'customers.php',
                        'Reviews' => 'reviews.php',
                        'Messages' => 'messages.php',
                        'Settings' => 'settings.php'
                    ];

                    foreach ($links as $label => $url):
                    ?>
                        <a
                            class="<?= $active === $label ? 'active' : '' ?>"
                            href="<?= $url ?>"
                        >
                            <i class="fa-solid fa-angle-right me-2"></i>
                            <?= e($label) ?>
                        </a>
                    <?php endforeach; ?>

                    <hr class="border-light opacity-25">

                    <a href="../index.php">
                        <i class="fa-solid fa-globe me-2"></i>
                        View website
                    </a>

                    <a href="logout.php">
                        <i class="fa-solid fa-right-from-bracket me-2"></i>
                        Logout
                    </a>

                </aside>

                <main class="col-lg-10 admin-main">

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div>
                            <div class="small text-uppercase text-muted">
                                BANGLA BITES / Admin
                            </div>

                            <h2 class="mb-0">
                                <?= e($title) ?>
                            </h2>
                        </div>

                        <span class="badge badge-soft p-2">
                            <?= e(admin()['name']) ?>
                        </span>

                    </div>

                    <?php
                    show_flash();
}

function admin_footer(): void
{
    ?>
                </main>

            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

        <script src="../assets/js/app.js"></script>

    </body>
    </html>
    <?php
}
?>
