<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

// Page configuration
$pageTitle = 'Welcome';
$activePage = 'Home';

// Initialize homepage content.
$popular = [];
$reviews = [];

/*
|--------------------------------------------------------------------------
| Retrieve popular food items
|--------------------------------------------------------------------------
*/

try {
    $popularStmt = db()->query(
        "SELECT
            f.id,
            f.name,
            f.description,
            f.price,
            f.image,
            c.name AS category_name
         FROM foods AS f
         INNER JOIN categories AS c ON c.id = f.category_id
         WHERE f.is_popular = 1
           AND f.is_available = 1
         ORDER BY f.id DESC
         LIMIT 4"
    );

    $popular = $popularStmt->fetchAll();

} catch (Throwable $e) {
    error_log('BANGLA BITES homepage food query error: ' . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| Retrieve approved customer reviews
|--------------------------------------------------------------------------
*/

try {
    $reviewsStmt = db()->query(
        "SELECT
            r.id,
            r.rating,
            r.comment,
            r.created_at,
            c.name AS customer_name
         FROM reviews AS r
         INNER JOIN customers AS c ON c.id = r.customer_id
         WHERE r.status = 'approved'
         ORDER BY r.created_at DESC
         LIMIT 3"
    );

    $reviews = $reviewsStmt->fetchAll();

} catch (Throwable $e) {
    error_log('BANGLA BITES homepage review query error: ' . $e->getMessage());
}

// Include header
require __DIR__ . '/includes/header.php';
?>

<!-- ============================================
     1. HERO SECTION
============================================ -->

<section class="hero">
    <div class="container">
        <div class="hero-content">

            <div class="eyebrow mb-3">
                Authentic Bangladeshi Cuisine
            </div>

            <h1>
                Authentic flavors. Unforgettable moments.
            </h1>

            <p class="my-4">
                Experience the magic of rich spices, beloved recipes, and
                heartfelt Bangladeshi hospitality at BANGLA BITES.
            </p>

            <a href="menu.php" class="btn btn-gold btn-lg px-4 me-2">
                Explore Our Menu
                <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i>
            </a>

            <a href="about.php" class="btn btn-outline-light btn-lg px-4">
                Our Story
            </a>

        </div>
    </div>
</section>

<!-- ============================================
     2. POPULAR FOOD SECTION
============================================ -->

<section class="section-pad" aria-labelledby="popular-heading">
    <div class="container">

        <div class="row align-items-end mb-4">
            <div class="col">
                <div class="section-kicker">
                    Authentic Flavors, Timeless Traditions
                </div>

                <h2 class="section-title" id="popular-heading">
                    Our Most-Loved Dishes
                </h2>

                <p class="text-muted-custom mb-0">
                    Guest favorites, crafted with the authentic flavors of home.
                </p>
            </div>

            <div class="col-auto">
                <a href="menu.php" class="btn btn-outline-green">
                    View Full Menu
                </a>
            </div>
        </div>

        <div class="row g-4">

            <?php if ($popular !== []): ?>

                <?php foreach ($popular as $food): ?>
                    <div class="col-sm-6 col-lg-3">
                        <article class="food-card h-100">

                            <img
                                src="<?= e(food_image($food['image'] ?? null)) ?>"
                                alt="<?= e($food['name']) ?>"
                                loading="lazy"
                                decoding="async"
                            >

                            <div class="card-body">
                                <span class="section-kicker">
                                    <?= e($food['category_name']) ?>
                                </span>

                                <h3 class="h5 mt-2">
                                    <?= e($food['name']) ?>
                                </h3>

                                <?php if (!empty($food['description'])): ?>
                                    <p class="small text-muted">
                                        <?= e(mb_strimwidth(
                                            (string) $food['description'],
                                            0,
                                            85,
                                            '…',
                                            'UTF-8'
                                        )) ?>
                                    </p>
                                <?php endif; ?>

                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="food-price">
                                        <?= money($food['price']) ?>
                                    </span>

                                    <a
                                        class="btn btn-sm btn-outline-green"
                                        href="menu.php"
                                        aria-label="Explore <?= e($food['name']) ?> on the menu"
                                    >
                                        Explore
                                    </a>
                                </div>
                            </div>

                        </article>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="empty-state">
                        Our popular dishes will appear here once they are
                        configured and made available in the admin panel.
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>
</section>

<!-- ============================================
     3. ABOUT / OUR STORY SECTION
============================================ -->

<section class="soft-section section-pad" aria-labelledby="story-heading">
    <div class="container">

        <div class="row align-items-center g-5">

            <div class="col-lg-6">
                <img
                    class="img-fluid rounded-4 shadow"
                    src="https://www.visit-bangladesh.net/wp-content/uploads/2026/10/Bangladeshi-Cuisine.webp"
                    alt="A selection of traditional Bangladeshi dishes"
                    loading="lazy"
                    decoding="async"
                >
            </div>

            <div class="col-lg-6">
                <div class="section-kicker">
                    Our Story
                </div>

                <h2 class="section-title" id="story-heading">
                    A Taste of Bengal, Served with Heart.
                </h2>

                <p class="text-muted-custom">
                    A journey into the heart and soul of Bangladesh begins
                    with its food. Our country is celebrated for fragrant
                    spices, rich culinary traditions, freshwater fish,
                    festive biriyani, comforting home-style dishes, vibrant
                    street food, and traditional sweets.
                </p>

                <p class="text-muted-custom">
                    At BANGLA BITES, we celebrate the culinary stories passed
                    down through generations — from the warmth of a family
                    kitchen to the joy of festive gatherings. Every dish is
                    inspired by our heritage and served with the warmth of
                    Bangladeshi hospitality.
                </p>

                <p class="text-muted-custom">
                    In our culture, a table is more than a place to eat. It is
                    where families gather, friendships grow, stories are
                    shared, and every guest is welcomed.
                </p>

                <a href="about.php" class="btn btn-gold px-4">
                    Discover Our Story
                </a>
            </div>

        </div>
    </div>
</section>

<!-- ============================================
     4. WHY CHOOSE US SECTION
============================================ -->

<section class="section-pad" aria-labelledby="why-heading">
    <div class="container">

        <div class="text-center mb-5">
            <div class="section-kicker">
                Why Choose Us
            </div>

            <h2 class="section-title" id="why-heading">
                More Than a Meal. A Taste of Heritage.
            </h2>
        </div>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="feature-box h-100">
                    <div class="feature-icon" aria-hidden="true">
                        <i class="fa-solid fa-bowl-food"></i>
                    </div>

                    <h3 class="h5 mt-3">
                        Authentic Recipes
                    </h3>

                    <p class="text-muted mb-0">
                        Inspired by the rich culinary heritage and traditional
                        flavors of Bangladesh.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-box h-100">
                    <div class="feature-icon" aria-hidden="true">
                        <i class="fa-solid fa-leaf"></i>
                    </div>

                    <h3 class="h5 mt-3">
                        Freshly Prepared
                    </h3>

                    <p class="text-muted mb-0">
                        Prepared with care, crafted with passion, and made
                        with quality ingredients.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-box h-100">
                    <div class="feature-icon" aria-hidden="true">
                        <i class="fa-solid fa-heart"></i>
                    </div>

                    <h3 class="h5 mt-3">
                        Warm Hospitality
                    </h3>

                    <p class="text-muted mb-0">
                        A warm and welcoming dining experience for guests
                        from every culture.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ============================================
     5. CUSTOMER REVIEWS SECTION
============================================ -->

<section class="soft-section section-pad" aria-labelledby="reviews-heading">
    <div class="container">

        <div class="text-center mb-4">
            <div class="section-kicker">
                Kind Words
            </div>

            <h2 class="section-title" id="reviews-heading">
                What Our Guests Say
            </h2>
        </div>

        <div class="row g-4">

            <?php if ($reviews !== []): ?>

                <?php foreach ($reviews as $review): ?>
                    <?php
                    $rating = max(0, min(5, (int) ($review['rating'] ?? 0)));
                    $comment = (string) ($review['comment'] ?? '');
                    ?>

                    <div class="col-md-4">
                        <article class="feature-box h-100">

                            <div
                                class="rating mb-2"
                                role="img"
                                aria-label="<?= $rating ?> out of 5 stars"
                            >
                                <?= str_repeat('★', $rating) ?><?= str_repeat('☆', 5 - $rating) ?>
                            </div>

                            <blockquote class="mb-3">
                                “<?= e($comment) ?>”
                            </blockquote>

                            <strong>
                                <?= e($review['customer_name']) ?>
                            </strong>

                        </article>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12 text-center text-muted">
                    Customer reviews will appear here after they are approved.
                </div>

            <?php endif; ?>

        </div>
    </div>
</section>

<?php
// Include footer
require __DIR__ . '/includes/footer.php';
?>
