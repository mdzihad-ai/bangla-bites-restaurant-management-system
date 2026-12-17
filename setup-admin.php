
<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

// Check whether an administrator already exists.
$count = (int) db()->query(
    'SELECT COUNT(*) FROM admins'
)->fetchColumn();

if ($count > 0) {
    http_response_code(403);

    exit(
        'Admin setup is locked because an administrator already exists. ' .
        'Remove setup-admin.php from your project folder.'
    );
}

$error = '';
$name = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    // Collect input.
    $name = trim($_POST['name'] ?? '');
    $emailInput = trim($_POST['email'] ?? '');
    $email = filter_var(
        $emailInput,
        FILTER_VALIDATE_EMAIL
    );
    $password = $_POST['password'] ?? '';

    // Validate administrator name.
    if (
        $name === '' ||
        mb_strlen($name) > 120
    ) {

        $error = 'Enter a valid name (maximum 120 characters).';

    // Validate email.
    } elseif (!$email) {

        $error = 'Enter a valid email address.';

    // Validate password.
    } elseif (
        !is_string($password) ||
        strlen($password) < 12
    ) {

        $error = 'Password must contain at least 12 characters.';

    } else {

        try {

            $pdo = db();

            // Begin transaction.
            $pdo->beginTransaction();

            // Lock the administrator table's current records.
            // Requires an InnoDB table.
            $pdo->query(
                'SELECT id FROM admins FOR UPDATE'
            )->fetchAll();

            // Recheck after acquiring the lock.
            $adminCount = (int) $pdo->query(
                'SELECT COUNT(*) FROM admins'
            )->fetchColumn();

            if ($adminCount > 0) {

                $pdo->rollBack();

                http_response_code(403);

                exit(
                    'Admin setup is locked because an administrator already exists.'
                );
            }

            // Create the first administrator.
            $stmt = $pdo->prepare(
                'INSERT INTO admins (
                    name,
                    email,
                    password_hash
                ) VALUES (?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            // Commit transaction.
            $pdo->commit();

            flash(
                'success',
                'Administrator created successfully. Please sign in.'
            );

            redirect('admin/login.php');

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Admin setup error: ' . $e->getMessage()
            );

            if (
                $e->getCode() === '23000' &&
                isset($e->errorInfo[1]) &&
                (int) $e->errorInfo[1] === 1062
            ) {

                $error = 'This email address is already registered.';

            } else {

                $error = 'Unable to create the administrator account. Please try again.';
            }
        }
    }
}
?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="robots"
        content="noindex, nofollow"
    >

    <title>Initial Admin Setup | BANGLA BITES</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="assets/css/style.css"
        rel="stylesheet"
    >

</head>

<body class="soft-section">

    <main class="auth-wrap">

        <div class="card auth-card">

            <div class="card-body p-4 p-md-5">

                <div class="section-kicker">
                    BANGLA BITES
                </div>

                <h1 class="h2 mb-2">
                    Initial Administrator Setup
                </h1>

                <p class="text-muted mb-4">
                    Create the first administrator account
                    to manage your restaurant.
                </p>

                <?php if ($error !== ''): ?>

                    <div
                        class="alert alert-danger"
                        role="alert"
                    >
                        <?= e($error) ?>
                    </div>

                <?php endif; ?>

                <form
                    method="post"
                    action="setup-admin.php"
                >

                    <?= csrf_field() ?>

                    <!-- Administrator Name -->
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
                            maxlength="120"
                            autocomplete="name"
                            required
                        >

                    </div>

                    <!-- Administrator Email -->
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
                            maxlength="254"
                            autocomplete="email"
                            required
                        >

                    </div>

                    <!-- Administrator Password -->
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
                            minlength="12"
                            autocomplete="new-password"
                            placeholder="At least 12 characters"
                            required
                        >

                        <small class="text-muted">
                            Use a unique, strong password.
                        </small>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-gold w-100"
                    >
                        Create Administrator
                    </button>

                </form>

                <div class="text-center mt-4">

                    <small class="text-muted">
                        Secure initial configuration
                        for BANGLA BITES.
                    </small>

                </div>

            </div>

        </div>

    </main>

</body>

</html>
