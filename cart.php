
<?php
require_once __DIR__ . '/includes/functions.php';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = isset($_POST['remove_id'])
        ? 'remove'
        : ($_POST['action'] ?? '');

    if ($action === 'add') {
        $id = (int) ($_POST['food_id'] ?? 0);

        $s = db()->prepare(
            'SELECT id FROM foods WHERE id=? AND is_available=1'
        );

        $s->execute([$id]);

        if ($s->fetch()) {
            $_SESSION['cart'][$id] = min(
                20,
                ($_SESSION['cart'][$id] ?? 0) + 1
            );
        }

        flash('success', 'Item added to your cart.');

    } elseif ($action === 'update') {

        foreach (($_POST['qty'] ?? []) as $id => $qty) {
            $id = (int) $id;
            $qty = (int) $qty;

            if ($qty <= 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = min(20, $qty);
            }
        }

    } elseif ($action === 'remove') {

        unset($_SESSION['cart'][(int) ($_POST['remove_id'] ?? 0)]);
    }

    redirect('cart.php');
}

// Page configuration
$pageTitle = 'Your Cart';

// Initialize cart variables
$items = [];
$total = 0;

// Retrieve cart items from database
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);

    $in = implode(',', array_fill(0, count($ids), '?'));

    $s = db()->prepare(
        "SELECT id,name,price,image FROM foods WHERE is_available=1 AND id IN ($in)"
    );

    $s->execute($ids);

    $items = $s->fetchAll();

    // Calculate item quantities and subtotals
    foreach ($items as &$it) {
        $it['qty'] = $_SESSION['cart'][$it['id']];
        $it['line'] = (float) $it['price'] * $it['qty'];

        $total += $it['line'];
    }

    unset($it);
}

// Include header
require __DIR__ . '/includes/header.php';
?>

<!-- Page Hero Section -->
<section class="page-hero">
    <div class="container">
        <h1>Your Cart</h1>

        <p class="lead mb-0">
            Review your selected dishes.
        </p>
    </div>
</section>

<!-- Shopping Cart Section -->
<section class="section-pad">
    <div class="container">

        <?php if (!$items): ?>

            <!-- Empty Cart -->
            <div class="empty-state">
                <i class="fa-solid fa-basket-shopping fs-1 mb-3"></i>

                <h3>Your cart is empty</h3>

                <a href="menu.php" class="btn btn-gold mt-2">
                    Browse Menu
                </a>
            </div>

        <?php else: ?>

            <!-- Cart Items -->
            <form method="post">
                <?= csrf_field() ?>

                <div class="table-responsive">
                    <table class="table align-middle">

                        <thead>
                            <tr>
                                <th>Dish</th>
                                <th>Price</th>
                                <th style="width:130px">Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($items as $it): ?>

                                <tr>
                                    <td>
                                        <img
                                            src="<?= e(food_image($it['image'])) ?>"
                                            width="65"
                                            height="55"
                                            class="rounded me-2"
                                            style="object-fit:cover"
                                        >

                                        <?= e($it['name']) ?>
                                    </td>

                                    <td>
                                        <?= money($it['price']) ?>
                                    </td>

                                    <td>
                                        <input
                                            class="form-control"
                                            type="number"
                                            min="0"
                                            max="20"
                                            name="qty[<?= $it['id'] ?>]"
                                            value="<?= $it['qty'] ?>"
                                        >
                                    </td>

                                    <td>
                                        <?= money($it['line']) ?>
                                    </td>

                                    <td>
                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            type="submit"
                                            name="remove_id"
                                            value="<?= $it['id'] ?>"
                                        >
                                            Remove
                                        </button>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

                <!-- Cart Actions and Total -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                    <button
                        class="btn btn-outline-green"
                        name="action"
                        value="update"
                    >
                        Update Cart
                    </button>

                    <div class="text-end">
                        <h4>
                            Total:
                            <span class="food-price">
                                <?= money($total) ?>
                            </span>
                        </h4>

                        <a href="checkout.php" class="btn btn-gold">
                            Proceed to Checkout
                        </a>
                    </div>

                </div>

            </form>

        <?php endif; ?>

    </div>
</section>

<?php
// Include footer
require __DIR__ . '/includes/footer.php';
?>
