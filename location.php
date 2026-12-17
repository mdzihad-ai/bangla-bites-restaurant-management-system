<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

// Page configuration
$pageTitle = 'Location';
$activePage = 'Location';

// Retrieve restaurant operating hours.
$hours = [];

try {
    $hoursStmt = db()->query(
        "SELECT day_name, open_time, close_time, is_closed
         FROM operating_hours
         ORDER BY FIELD(
            day_name,
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
         )"
    );

    $hours = $hoursStmt->fetchAll();

} catch (Throwable $e) {
    error_log('BANGLA BITES operating hours query error: ' . $e->getMessage());
}

// Retrieve restaurant details from administrator-managed settings.
$address = setting(
    'address',
    'J86W+Q34, Desa Karangsentul, Karangsentul, Kec. Padamara, Kabupaten Purbalingga, Jawa Tengah 53372'
);

$phone = setting('phone', '+62813-1789-216');
$email = setting('email', 'banglabites.bd@gmail.com');

// Use the configured map URL when available; otherwise use a Google Maps search.
$mapEmbedUrl = trim(setting('map_embed_url', ''));

$defaultMapEmbedUrl =
    'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3956.694302186658!2d109.34520309999999!3d-7.388112499999998!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e65584ea2cfee29%3A0x638be645726da7d4!2sJ86W%2BQ34%2C%20Desa_karangsentul%2C%20Karangsentul%2C%20Kec.%20Padamara%2C%20Kabupaten%20Purbalingga%2C%20Jawa%20Tengah!5e0!3m2!1sen!2sid!4v1797089474065!5m2!1sen!2sid';

// Accept only a Google Maps embed URL; reject arbitrary iframe markup or other domains.
if (
    $mapEmbedUrl === '' ||
    filter_var($mapEmbedUrl, FILTER_VALIDATE_URL) === false ||
    !in_array(
        strtolower((string) parse_url($mapEmbedUrl, PHP_URL_HOST)),
        ['www.google.com', 'google.com'],
        true
    ) ||
    !str_starts_with($mapEmbedUrl, 'https://')
) {
    $mapEmbedUrl = $defaultMapEmbedUrl;
}

// Prepare a safe telephone link.
$telephoneLink = preg_replace('/[^0-9+]/', '', $phone) ?? '';

require __DIR__ . '/includes/header.php';
?>

<!-- ============================================
     1. PAGE HERO SECTION
============================================ -->

<section class="page-hero">
    <div class="container">

        <div class="eyebrow">
            A Warm Bengali Welcome Awaits
        </div>

        <h1>Find BANGLA BITES</h1>

        <p class="lead mb-0">
            Experience cherished flavours, timeless traditions, and the warmth
            of Bengali hospitality.
        </p>

    </div>
</section>

<!-- ============================================
     2. LOCATION SECTION
============================================ -->

<section class="section-pad" aria-labelledby="location-heading">
    <div class="container">

        <div class="row g-5">

            <!-- Google Maps Section -->
            <div class="col-lg-7">

                <h2 class="visually-hidden" id="location-heading">
                    Our restaurant location
                </h2>

                <div class="map-frame">
                    <iframe
                        src="<?= e($mapEmbedUrl) ?>"
                        title="BANGLA BITES restaurant location on Google Maps"
                        width="100%"
                        height="460"
                        style="border: 0;"
                        allowfullscreen
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                    ></iframe>
                </div>

                <p class="mt-3 mb-0">
                    <a
                        href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($address) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <i class="fa-solid fa-map-location-dot me-2" aria-hidden="true"></i>
                        Get directions on Google Maps
                    </a>
                </p>

            </div>

            <!-- Restaurant Details -->
            <div class="col-lg-5">

                <div class="section-kicker">
                    Visit Us
                </div>

                <h2 class="section-title">
                    Restaurant Details
                </h2>

                <div class="mb-3">
                    <strong>
                        <i class="fa-solid fa-location-dot text-warning me-2" aria-hidden="true"></i>
                        Address
                    </strong>

                    <p class="mb-0 mt-1">
                        <?= e($address) ?>
                    </p>
                </div>

                <div class="mb-3">
                    <strong>
                        <i class="fa-solid fa-phone text-warning me-2" aria-hidden="true"></i>
                        Phone
                    </strong>

                    <p class="mb-0 mt-1">
                        <?php if ($telephoneLink !== ''): ?>
                            <a href="tel:<?= e($telephoneLink) ?>">
                                <?= e($phone) ?>
                            </a>
                        <?php else: ?>
                            <?= e($phone) ?>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="mb-3">
                    <strong>
                        <i class="fa-solid fa-envelope text-warning me-2" aria-hidden="true"></i>
                        Email
                    </strong>

                    <p class="mb-0 mt-1">
                        <?php if (filter_var($email, FILTER_VALIDATE_EMAIL)): ?>
                            <a href="mailto:<?= e($email) ?>">
                                <?= e($email) ?>
                            </a>
                        <?php else: ?>
                            <?= e($email) ?>
                        <?php endif; ?>
                    </p>
                </div>

                <!-- ============================================
                     3. OPENING HOURS
                ============================================ -->

                <h3 class="h5 mt-4">
                    Opening Hours
                </h3>

                <?php if ($hours !== []): ?>

                    <?php foreach ($hours as $hour): ?>
                        <?php
                        $dayName = (string) ($hour['day_name'] ?? '');
                        $isClosed = (int) ($hour['is_closed'] ?? 0) === 1;

                        $openTime = isset($hour['open_time'])
                            ? substr((string) $hour['open_time'], 0, 5)
                            : '';

                        $closeTime = isset($hour['close_time'])
                            ? substr((string) $hour['close_time'], 0, 5)
                            : '';
                        ?>

                        <div class="d-flex justify-content-between align-items-center gap-3 border-bottom py-2">
                            <span><?= e($dayName) ?></span>

                            <span class="<?= $isClosed ? 'text-danger' : 'text-muted' ?>">
                                <?php if ($isClosed): ?>
                                    Closed
                                <?php else: ?>
                                    <?= e($openTime) ?> – <?= e($closeTime) ?>
                                <?php endif; ?>
                            </span>
                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="text-muted mb-0">
                        Opening hours are currently unavailable. Please contact us for details.
                    </p>

                <?php endif; ?>

            </div>

        </div>

    </div>
</section>

<?php
// Include footer
require __DIR__ . '/includes/footer.php';
?>