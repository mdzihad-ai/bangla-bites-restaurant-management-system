<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

// Page configuration
$pageTitle = 'Contact Us';
$activePage = 'Contact';

/*
|--------------------------------------------------------------------------
| Restore previously submitted values after a validation error
|--------------------------------------------------------------------------
*/

$oldInput = $_SESSION['contact_old'] ?? [];
unset($_SESSION['contact_old']);

$oldValue = static function (string $key) use ($oldInput): string {
    $value = $oldInput[$key] ?? '';
    return is_string($value) ? $value : '';
};

/*
|--------------------------------------------------------------------------
| Handle contact form submission
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Read only scalar input values to avoid TypeErrors from array submissions.
    $name = is_string($_POST['name'] ?? null)
        ? trim($_POST['name'])
        : '';

    $emailInput = is_string($_POST['email'] ?? null)
        ? trim($_POST['email'])
        : '';

    $phone = is_string($_POST['phone'] ?? null)
        ? trim($_POST['phone'])
        : '';

    $subject = is_string($_POST['subject'] ?? null)
        ? trim($_POST['subject'])
        : '';

    $message = is_string($_POST['message'] ?? null)
        ? trim($_POST['message'])
        : '';

    // Keep submitted values if validation fails.
    $_SESSION['contact_old'] = [
        'name' => $name,
        'email' => $emailInput,
        'phone' => $phone,
        'subject' => $subject,
        'message' => $message,
    ];

    $errors = [];

    // Validate required fields and database-compatible lengths.
    if ($name === '' || mb_strlen($name) > 120) {
        $errors[] = 'Please enter your name (maximum 120 characters).';
    }

    $email = filter_var($emailInput, FILTER_VALIDATE_EMAIL);

    if ($email === false || strlen($emailInput) > 254) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (mb_strlen($phone) > 30) {
        $errors[] = 'Phone number must not exceed 30 characters.';
    }

    if (mb_strlen($subject) > 180) {
        $errors[] = 'Subject must not exceed 180 characters.';
    }

    if (mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
        $errors[] = 'Your message must contain between 10 and 5,000 characters.';
    }

    if ($errors !== []) {
        flash('danger', implode(' ', $errors));
        redirect('contact.php');
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO contact_messages
                (name, email, phone, subject, message)
             VALUES (?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $name,
            $email,
            $phone !== '' ? $phone : null,
            $subject !== '' ? $subject : null,
            $message,
        ]);

        // Clear preserved form values only after a successful insert.
        unset($_SESSION['contact_old']);

        flash(
            'success',
            'Your message has been sent successfully. Thank you for contacting Bangla Bites.'
        );

    } catch (Throwable $e) {
        error_log('BANGLA BITES contact form error: ' . $e->getMessage());

        flash(
            'danger',
            'We could not send your message right now. Please try again later.'
        );
    }

    redirect('contact.php');
}

// Prepare contact details from administrator-managed settings.
$address = setting(
    'address',
    'J86W+Q34, Desa Karangsentul, Karangsentul, Kec. Padamara, Kabupaten Purbalingga, Jawa Tengah 53372'
);

$phoneNumber = setting('phone', '+62813-1789-216');
$contactEmail = setting('email', 'banglabites.bd@gmail.com');
$instagram = setting('instagram', '@banglabite_bd');
$facebook = setting('facebook', '@banglabites.bd');

// Keep only telephone-safe characters in the tel: destination.
$telephoneLink = preg_replace('/[^0-9+]/', '', $phoneNumber) ?? '';

require __DIR__ . '/includes/header.php';
?>

<!-- Page Hero Section -->
<section class="page-hero">
    <div class="container">
        <div class="eyebrow"> We would love to hear from you </div>

        <h1>Contact Us</h1>

        <p class="lead mb-0">
            Questions, feedback, or a special request? Send us a message.
            Our team will be happy to hear from you.
        </p>
    </div>
</section>

<!-- Contact Section -->
<section class="section-pad">
    <div class="container">
        <div class="row g-5">

            <!-- Contact Form -->
            <div class="col-lg-7">
                <div class="feature-box">
                    <h2>Send a message</h2>

                    <p class="text-muted-custom">
                        Complete the form below and we will get back to you.
                    </p>

                    <form method="post" action="contact.php" class="mt-4">
                        <?= csrf_field() ?>

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label" for="contactName">
                                    Name *
                                </label>

                                <input
                                    class="form-control"
                                    type="text"
                                    id="contactName"
                                    name="name"
                                    value="<?= e($oldValue('name')) ?>"
                                    maxlength="120"
                                    autocomplete="name"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="contactEmail">
                                    Email *
                                </label>

                                <input
                                    class="form-control"
                                    type="email"
                                    id="contactEmail"
                                    name="email"
                                    value="<?= e($oldValue('email')) ?>"
                                    maxlength="254"
                                    autocomplete="email"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="contactPhone">
                                    Phone
                                </label>

                                <input
                                    class="form-control"
                                    type="tel"
                                    id="contactPhone"
                                    name="phone"
                                    value="<?= e($oldValue('phone')) ?>"
                                    maxlength="30"
                                    autocomplete="tel"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="contactSubject">
                                    Subject
                                </label>

                                <input
                                    class="form-control"
                                    type="text"
                                    id="contactSubject"
                                    name="subject"
                                    value="<?= e($oldValue('subject')) ?>"
                                    maxlength="180"
                                >
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="contactMessage">
                                    Message *
                                </label>

                                <textarea
                                    class="form-control"
                                    id="contactMessage"
                                    name="message"
                                    rows="5"
                                    minlength="10"
                                    maxlength="5000"
                                    required
                                ><?= e($oldValue('message')) ?></textarea>

                                <small class="text-muted">
                                    Please write between 10 and 5,000 characters.
                                </small>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-gold px-4">
                                    <i class="fa-solid fa-paper-plane me-2"></i>
                                    Send Message
                                </button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

            <!-- Restaurant Contact Information -->
            <div class="col-lg-5">
                <div class="feature-box h-100">
                    <h2>Get in touch</h2>

                    <p class="text-muted-custom">
                        You can also contact Bangla Bites directly using the details below.
                    </p>

                    <div class="d-flex align-items-start gap-3 mb-3">
                        <i class="fa-solid fa-location-dot text-warning mt-1"
                           aria-hidden="true"></i>
                        <div>
                            <strong>Address</strong>
                            <p class="mb-0">
                                <?= e($address) ?>
                            </p>
                            <?php if ($address !== ''): ?>
                                <a
                                    href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($address) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    View on Google Maps
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3 mb-3">
                        <i class="fa-solid fa-phone text-warning mt-1"
                           aria-hidden="true"></i>
                        <div>
                            <strong>Phone</strong>
                            <p class="mb-0">
                                <?php if ($telephoneLink !== ''): ?>
                                    <a href="tel:<?= e($telephoneLink) ?>">
                                        <?= e($phoneNumber) ?>
                                    </a>
                                <?php else: ?>
                                    <?= e($phoneNumber) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3 mb-3">
                        <i class="fa-solid fa-envelope text-warning mt-1"
                           aria-hidden="true"></i>
                        <div>
                            <strong>Email</strong>
                            <p class="mb-0">
                                <?php if (filter_var($contactEmail, FILTER_VALIDATE_EMAIL)): ?>
                                    <a href="mailto:<?= e($contactEmail) ?>">
                                        <?= e($contactEmail) ?>
                                    </a>
                                <?php else: ?>
                                    <?= e($contactEmail) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3 mb-3">
                        <i class="fa-brands fa-instagram text-warning mt-1"
                           aria-hidden="true"></i>
                        <div>
                            <strong>Instagram</strong>
                            <p class="mb-0"><?= e($instagram) ?></p>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3">
                        <i class="fa-brands fa-facebook text-warning mt-1"
                           aria-hidden="true"></i>
                        <div>
                            <strong>Facebook</strong>
                            <p class="mb-0"><?= e($facebook) ?></p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
