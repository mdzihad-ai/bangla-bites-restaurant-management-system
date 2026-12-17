<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

// Your remaining PHP code starts here

$pageTitle = 'Customer Reviews';
$activePage = 'Reviews';

// Initialize form values.
$rating = '';
$comment = '';

// Handle review submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();
    require_customer();

    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    // Validate rating.
    if ($rating < 1 || $rating > 5) {

        flash('danger', 'Please select a rating between 1 and 5 stars.');

    // Validate comment length.
    } elseif (
        mb_strlen($comment) < 8 ||
        mb_strlen($comment) > 2000
    ) {

        flash(
            'danger',
            'Your review must contain between 8 and 2,000 characters.'
        );

    } else {

        try {

            // Insert review with pending approval status.
            $stmt = db()->prepare(
                "INSERT INTO reviews (
                    customer_id,
                    rating,
                    comment,
                    status
                ) VALUES (?, ?, ?, 'pending')"
            );

            $stmt->execute([
                customer()['id'],
                $rating,
                $comment
            ]);

            flash(
                'success',
                'Thank you! Your review has been submitted and is awaiting approval.'
            );

            redirect('reviews.php');

        } catch (PDOException $e) {

            error_log(
                'Review submission error: ' . $e->getMessage()
            );

            flash(
                'danger',
                'We could not submit your review. Please try again later.'
            );
        }
    }
}

// Retrieve approved reviews.
$stmt = db()->query(
    "SELECT
        r.id,
        r.rating,
        r.comment,
        r.created_at,
        c.name AS customer_name
     FROM reviews r
     INNER JOIN customers c
        ON c.id = r.customer_id
     WHERE r.status = 'approved'
     ORDER BY r.created_at DESC"
);

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retrieve review statistics.
$stats = db()->query(
    "SELECT
        COUNT(*) AS total_reviews,
        AVG(rating) AS average_rating
     FROM reviews
     WHERE status = 'approved'"
)->fetch(PDO::FETCH_ASSOC);

$totalReviews = (int) ($stats['total_reviews'] ?? 0);

$averageRating = $stats['average_rating'] !== null
    ? (float) $stats['average_rating']
    : 0;

require __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero">
    <div class="container">

        <div class="eyebrow">
            Community voices
        </div>

        <h1>Guest Reviews</h1>

        <p class="lead mb-0">
            Discover what our guests say about their BANGLA BITES experience.
        </p>

    </div>
</section>

<section class="section-pad">
    <div class="container">

        <!-- Review Statistics -->
        <div class="text-center mb-5">

            <div class="rating fs-2 mb-2">

                <?php if ($totalReviews > 0): ?>

                    <?= number_format($averageRating, 1) ?> / 5

                <?php else: ?>

                    No ratings yet

                <?php endif; ?>

            </div>

            <?php if ($totalReviews > 0): ?>

                <div class="rating mb-2">
                    <?= str_repeat(
                        '★',
                        (int) round($averageRating)
                    ) ?>
                    <?= str_repeat(
                        '☆',
                        5 - (int) round($averageRating)
                    ) ?>
                </div>

            <?php endif; ?>

            <p class="text-muted mb-0">
                Based on <?= $totalReviews ?>
                approved customer review<?= $totalReviews !== 1 ? 's' : '' ?>.
            </p>

        </div>

        <!-- Approved Customer Reviews -->
        <div class="row g-4">

            <?php foreach ($reviews as $review): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="feature-box h-100">

                        <!-- Rating -->
                        <div
                            class="rating mb-3"
                            aria-label="<?= (int) $review['rating'] ?> out of 5 stars"
                        >

                            <?= str_repeat(
                                '★',
                                (int) $review['rating']
                            ) ?>

                            <?= str_repeat(
                                '☆',
                                5 - (int) $review['rating']
                            ) ?>

                        </div>

                        <!-- Review Content -->
                        <blockquote class="mb-3">

                            <p class="mb-0">
                                “<?= e($review['comment']) ?>”
                            </p>

                        </blockquote>

                        <!-- Customer Information -->
                        <div class="mt-auto">

                            <strong>
                                <?= e($review['customer_name']) ?>
                            </strong>

                            <div class="small text-muted mt-1">

                                <?= date(
                                    'd M Y',
                                    strtotime($review['created_at'])
                                ) ?>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

            <?php if (!$reviews): ?>

                <div class="col-12">

                    <div class="empty-state text-center">

                        <h3>No Reviews Yet</h3>

                        <p class="text-muted mb-0">
                            Be the first to share your BANGLA BITES experience.
                            Your feedback helps us improve.
                        </p>

                    </div>

                </div>

            <?php endif; ?>

        </div>

        <!-- Review Submission -->
        <div class="row justify-content-center mt-5">

            <div class="col-lg-7">

                <div class="feature-box">

                    <div class="eyebrow">
                        Share your experience
                    </div>

                    <h3 class="mb-3">
                        Write a Review
                    </h3>

                    <?php if (customer()): ?>

                        <form
                            method="post"
                            action="reviews.php"
                        >

                            <?= csrf_field() ?>

                            <!-- Rating -->
                            <div class="mb-3">

                                <label
                                    for="rating"
                                    class="form-label"
                                >
                                    Your Rating
                                </label>

                                <select
                                    class="form-select"
                                    id="rating"
                                    name="rating"
                                    required
                                >

                                    <option value="">
                                        Choose a rating
                                    </option>

                                    <?php for ($i = 5; $i >= 1; $i--): ?>

                                        <option
                                            value="<?= $i ?>"
                                            <?= (int) $rating === $i
                                                ? 'selected'
                                                : '' ?>
                                        >
                                            <?= $i ?>
                                            Star<?= $i > 1 ? 's' : '' ?>
                                        </option>

                                    <?php endfor; ?>

                                </select>

                            </div>

                            <!-- Comment -->
                            <div class="mb-3">

                                <label
                                    for="comment"
                                    class="form-label"
                                >
                                    Your Experience
                                </label>

                                <textarea
                                    class="form-control"
                                    id="comment"
                                    name="comment"
                                    rows="5"
                                    minlength="8"
                                    maxlength="2000"
                                    placeholder="Tell us about your dining experience..."
                                    required
                                ><?= e($comment) ?></textarea>

                                <small class="text-muted">
                                    Write between 8 and 2,000 characters.
                                </small>

                            </div>

                            <!-- Submit -->
                            <button
                                type="submit"
                                class="btn btn-gold"
                            >
                                Submit Review
                            </button>

                            <p class="small text-muted mt-3 mb-0">
                                Your review will appear publicly after administrator approval.
                            </p>

                        </form>

                    <?php else: ?>

                        <p class="text-muted">
                            Please log in to share your experience with BANGLA BITES.
                        </p>

                        <a
                            href="login.php"
                            class="btn btn-gold"
                        >
                            Login to Write a Review
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
