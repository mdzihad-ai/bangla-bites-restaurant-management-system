<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

// Page configuration
$pageTitle = 'Customer Login';

// Only allow known internal destinations to prevent open redirects.
$allowedRedirects = [
    'index.php',
    'checkout.php',
];

$getRedirect = $_GET['redirect'] ?? 'index.php';
$postRedirect = $_POST['redirect'] ?? $getRedirect;

$redirectTo = is_string($postRedirect)
    && in_array($postRedirect, $allowedRedirects, true)
        ? $postRedirect
        : 'index.php';

// If the customer is already authenticated, send them to the requested page.
if (customer()) {
    redirect($redirectTo);
}

// Preserve the email address after an unsuccessful login attempt.
$submittedEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Read scalar input values safely.
    $emailInput = is_string($_POST['email'] ?? null)
        ? trim($_POST['email'])
        : '';

    $password = is_string($_POST['password'] ?? null)
        ? $_POST['password']
        : '';

    $submittedEmail = $emailInput;

    $email = filter_var($emailInput, FILTER_VALIDATE_EMAIL);

    $authenticatedCustomer = false;

    if ($email !== false && strlen($emailInput) <= 254 && $password !== '') {
        try {
            // Retrieve only the customer fields needed for authentication.
            $stmt = db()->prepare(
                'SELECT id, name, email, password_hash, is_active
                 FROM customers
                 WHERE email = ?
                 LIMIT 1'
            );

            $stmt->execute([$email]);
            $customerData = $stmt->fetch();

            if (
                $customerData &&
                (int) $customerData['is_active'] === 1 &&
                password_verify($password, (string) $customerData['password_hash'])
            ) {
                $authenticatedCustomer = true;

                // Prevent session fixation after successful authentication.
                session_regenerate_id(true);

                // Rotate the CSRF token after authentication.
                unset($_SESSION['csrf_token']);

                // Store only the customer information required by the application.
                $_SESSION['customer'] = [
                    'id' => (int) $customerData['id'],
                    'name' => (string) $customerData['name'],
                    'email' => (string) $customerData['email'],
                ];

                redirect($redirectTo);
            }

        } catch (Throwable $e) {
            error_log('BANGLA BITES customer login error: ' . $e->getMessage());

            flash(
                'danger',
                'We could not process your login right now. Please try again later.'
            );

            redirect('login.php');
        }
    }

    if (!$authenticatedCustomer) {
        // Use the same message for unknown email, wrong password, and inactive account.
        flash('danger', 'Invalid email or password.');
    }
}

// Include header
require __DIR__ . '/includes/header.php';
?>

<!-- ============================================
     1. CUSTOMER LOGIN SECTION
============================================ -->

<div class="auth-wrap">

    <div class="card auth-card">

        <div class="card-body p-4 p-md-5">

            <div class="section-kicker">
                Welcome Back
            </div>

            <h1 class="mb-4">
                Customer Login
            </h1>

            <form method="post" action="login.php" autocomplete="on">
                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="redirect"
                    value="<?= e($redirectTo) ?>"
                >

                <!-- Email -->
                <label class="form-label" for="loginEmail">
                    Email
                </label>

                <input
                    class="form-control mb-3"
                    type="email"
                    id="loginEmail"
                    name="email"
                    value="<?= e($submittedEmail) ?>"
                    maxlength="254"
                    autocomplete="username"
                    required
                >

                <!-- Password -->
                <label class="form-label" for="loginPassword">
                    Password
                </label>

                <input
                    class="form-control mb-4"
                    type="password"
                    id="loginPassword"
                    name="password"
                    autocomplete="current-password"
                    required
                >

                <!-- Login Button -->
                <button type="submit" class="btn btn-gold w-100">
                    <i class="fa-solid fa-right-to-bracket me-2" aria-hidden="true"></i>
                    Login
                </button>

            </form>

            <!-- Registration Link -->
            <p class="text-center mt-4 mb-0">
                New here?
                <a href="register.php">
                    Create an account
                </a>
            </p>

            <!-- Administrator Login Link -->
            <p class="text-center small mt-3">
                <a href="admin/login.php">
                    Administrator Login
                </a>
            </p>

        </div>

    </div>

</div>

<?php
// Include footer
require __DIR__ . '/includes/footer.php';
?>
