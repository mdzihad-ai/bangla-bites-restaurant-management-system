
<?php

require_once __DIR__ . '/includes/functions.php';

// Redirect authenticated customers.
if (customer()) {
    redirect('index.php');
}

/*
|--------------------------------------------------------------------------
| Redirect Authenticated Customers
|--------------------------------------------------------------------------
*/

if (customer()) {
    redirect('index.php');
}



$pageTitle = 'Create Account';



$name = '';
$emailInput = '';
$phone = '';
$password = '';



if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF protection.
    verify_csrf();


    $nameInput = $_POST['name'] ?? '';
    $emailInput = $_POST['email'] ?? '';
    $phoneInput = $_POST['phone'] ?? '';
    $passwordInput = $_POST['password'] ?? '';

    // Reject unexpected non-string input.
    if (
        !is_string($nameInput) ||
        !is_string($emailInput) ||
        !is_string($phoneInput) ||
        !is_string($passwordInput)
    ) {
        flash(
            'danger',
            'Invalid form submission. Please check your information and try again.'
        );

    } else {

        // Normalize text input.
        $name = trim($nameInput);
        $emailInput = trim($emailInput);
        $phone = trim($phoneInput);
        $password = $passwordInput;

        // Validate email address format.

        $email = filter_var(
            $emailInput,
            FILTER_VALIDATE_EMAIL
        );

        // Validate customer name.
        if (
            $name === '' ||
            mb_strlen($name, 'UTF-8') > 120
        ) {
            flash(
                'danger',
                'Please enter a valid name (maximum 120 characters).'
            );

        // Validate email address.
        } elseif (
            !$email ||
            strlen($emailInput) > 254
        ) {
            flash(
                'danger',
                'Please enter a valid email address.'
            );

        // Validate phone number.
        } elseif (strlen($phone) > 30) {
            flash(
                'danger',
                'Phone number must not exceed 30 characters.'
            );

        // Validate password.
        } elseif (strlen($password) < 8) {
            flash(
                'danger',
                'Your password must contain at least 8 characters.'
            );

        } else {



            try {

                // Generate a secure password hash.
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert customer information.
                $stmt = db()->prepare(
                    'INSERT INTO customers (
                        name,
                        email,
                        phone,
                        password_hash
                    ) VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $name,
                    $email,
                    $phone !== '' ? $phone : null,
                    $passwordHash
                ]);

                // Regenerate session ID to prevent session fixation.
                session_regenerate_id(true);

                // Store customer authentication information.
                $_SESSION['customer'] = [
                    'id' => (int) db()->lastInsertId(),
                    'name' => $name,
                    'email' => $email
                ];



                flash(
                    'success',
                    'Welcome to BANGLA BITES! Your account has been created successfully.'
                );

                redirect('index.php');

            } catch (PDOException $e) {



                // Detect duplicate email addresses.
                $isDuplicateEmail =
                    $e->getCode() === '23000' &&
                    isset($e->errorInfo[1]) &&
                    (int) $e->errorInfo[1] === 1062;

                if ($isDuplicateEmail) {

                    flash(
                        'danger',
                        'This email address is already registered. Please log in.'
                    );

                } else {

                    // Log technical information privately.
                    error_log(
                        'BANGLA BITES Registration Error: ' .
                        $e->getMessage()
                    );

                    // Display a generic error to the customer.
                    flash(
                        'danger',
                        'We could not create your account. Please try again later.'
                    );
                }
            }
        }
    }
}


require __DIR__ . '/includes/header.php';

?>

<!-- =========================================================
     CUSTOMER REGISTRATION
========================================================== -->

<div class="auth-wrap">

    <div class="card auth-card">

        <div class="card-body p-4 p-md-5">

            <!-- Section Heading -->
            <div class="section-kicker">
                Join us
            </div>

            <h1 class="mb-2">
                Create your account
            </h1>

            <p class="text-muted mb-4">
                Join BANGLA BITES and enjoy authentic Bangladeshi cuisine.
            </p>

            <!-- Registration Form -->
            <form
                method="post"
                action="register.php"
                accept-charset="UTF-8"
            >

                <?= csrf_field() ?>

                <!-- Full Name -->
                <div class="mb-3">

                    <label
                        for="name"
                        class="form-label"
                    >
                        Full Name
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="name"
                        name="name"
                        value="<?= e($name) ?>"
                        placeholder="Enter your full name"
                        maxlength="120"
                        autocomplete="name"
                        required
                    >

                </div>

                <!-- Email Address -->
                <div class="mb-3">

                    <label
                        for="email"
                        class="form-label"
                    >
                        Email Address
                    </label>

                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        value="<?= e($emailInput) ?>"
                        placeholder="example@email.com"
                        maxlength="254"
                        autocomplete="email"
                        required
                    >

                </div>

                <!-- Phone Number -->
                <div class="mb-3">

                    <label
                        for="phone"
                        class="form-label"
                    >
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        class="form-control"
                        id="phone"
                        name="phone"
                        value="<?= e($phone) ?>"
                        placeholder="Enter your phone number"
                        maxlength="30"
                        autocomplete="tel"
                    >

                </div>

                <!-- Password -->
                <div class="mb-4">

                    <label
                        for="password"
                        class="form-label"
                    >
                        Password
                    </label>

                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Create a secure password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <small class="text-muted">
                        Use at least 8 characters.
                    </small>

                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    class="btn btn-gold w-100"
                >
                    Create Account
                </button>

            </form>

            <!-- Existing Customer Login -->
            <p class="text-center mt-4 mb-0">

                Already have an account?

                <a href="login.php">
                    Login
                </a>

            </p>

        </div>

    </div>

</div>

<?php

/*
|--------------------------------------------------------------------------
| Load Page Footer
|--------------------------------------------------------------------------
*/

require __DIR__ . '/includes/footer.php';

?>
