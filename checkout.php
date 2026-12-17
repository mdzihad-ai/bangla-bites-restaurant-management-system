<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_customer();

$pdo = db();
$currentCustomer = customer();
$customerId = (int) ($currentCustomer['id'] ?? 0);

/*
|--------------------------------------------------------------------------
| 1. INITIALIZE AND VALIDATE THE SESSION CART
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart = [];

foreach ($_SESSION['cart'] as $cartId => $quantity) {
    $id = filter_var($cartId, FILTER_VALIDATE_INT);
    $qty = filter_var($quantity, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0 || $qty === false || $qty <= 0) {
        continue;
    }

    $cart[$id] = min(20, $qty);
}

$_SESSION['cart'] = $cart;

if ($customerId <= 0) {
    flash('warning', 'Please log in again to continue.');
    redirect('login.php');
}

if ($cart === []) {
    flash('warning', 'Your cart is empty.');
    redirect('menu.php');
}

/*
|--------------------------------------------------------------------------
| 2. LOAD THE ACTIVE CUSTOMER
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    'SELECT id, name, email, phone, address
     FROM customers
     WHERE id = ? AND is_active = 1
     LIMIT 1'
);
$stmt->execute([$customerId]);
$customerData = $stmt->fetch();

if (!$customerData) {
    unset($_SESSION['customer']);
    flash('danger', 'Your customer account could not be found. Please log in again.');
    redirect('login.php');
}

/*
|--------------------------------------------------------------------------
| 3. LOAD CART PRODUCTS AND CHECK AVAILABILITY
|--------------------------------------------------------------------------
*/

$cartIds = array_keys($cart);
$placeholders = implode(',', array_fill(0, count($cartIds), '?'));

$stmt = $pdo->prepare(
    "SELECT id, name, price, image, is_available
     FROM foods
     WHERE id IN ($placeholders)"
);
$stmt->execute($cartIds);
$cartProducts = $stmt->fetchAll();

$productsById = [];
foreach ($cartProducts as $product) {
    $productsById[(int) $product['id']] = $product;
}

$unavailableIds = [];

foreach ($cart as $id => $quantity) {
    if (
        !isset($productsById[$id]) ||
        (int) $productsById[$id]['is_available'] !== 1
    ) {
        $unavailableIds[] = $id;
    }
}

if ($unavailableIds !== []) {
    foreach ($unavailableIds as $id) {
        unset($_SESSION['cart'][$id]);
    }

    flash(
        'warning',
        'Some items in your cart are no longer available. Please review your updated cart.'
    );
    redirect('cart.php');
}

/*
|--------------------------------------------------------------------------
| 4. LOAD CHECKOUT SETTINGS
|--------------------------------------------------------------------------
| This project uses loyalty_min_food_items: eligibility is based on the
| number of food units in previous completed orders, not order count.
*/

function checkout_settings(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT setting_key, setting_value
         FROM restaurant_settings
         WHERE setting_key IN (
             'loyalty_discount_enabled',
             'loyalty_discount_percent',
             'loyalty_min_food_items',
             'takeaway_service_charge'
         )"
    );

    $settings = [];
    foreach ($stmt->fetchAll() as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    return $settings;
}

$checkoutSettings = checkout_settings($pdo);

$discountEnabled = (int) ($checkoutSettings['loyalty_discount_enabled'] ?? '1') === 1;
$discountPercent = max(
    0,
    min(100, (float) ($checkoutSettings['loyalty_discount_percent'] ?? '10'))
);
$minimumFoodItems = max(
    1,
    (int) ($checkoutSettings['loyalty_min_food_items'] ?? '4')
);
$takeawayCharge = max(
    0,
    (float) ($checkoutSettings['takeaway_service_charge'] ?? '5000')
);

/*
|--------------------------------------------------------------------------
| 5. CALCULATE THE DISPLAYED CART SUBTOTAL
|--------------------------------------------------------------------------
*/

$subtotal = 0.0;

foreach ($cart as $id => $quantity) {
    $product = $productsById[$id];
    $subtotal += (float) $product['price'] * $quantity;
}

$subtotal = round($subtotal, 2);

/*
|--------------------------------------------------------------------------
| 6. CHECK RETURNING-CUSTOMER ELIGIBILITY
|--------------------------------------------------------------------------
*/

$historyStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(oi.quantity), 0)
     FROM orders o
     INNER JOIN order_items oi ON oi.order_id = o.id
     WHERE o.customer_id = ?
       AND o.order_status = 'Completed'"
);
$historyStmt->execute([$customerId]);
$completedFoodItems = (int) $historyStmt->fetchColumn();

$isReturningCustomer = $completedFoodItems >= $minimumFoodItems;
$eligibleForDiscount = $discountEnabled && $isReturningCustomer;

$discountAmount = $eligibleForDiscount
    ? round($subtotal * ($discountPercent / 100), 2)
    : 0.0;

/*
|--------------------------------------------------------------------------
| 7. PROCESS THE CHECKOUT FORM
|--------------------------------------------------------------------------
*/

$orderType = 'Takeaway';
$serviceCharge = $takeawayCharge;
$total = round($subtotal - $discountAmount + $serviceCharge, 2);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = is_string($_POST['name'] ?? null)
        ? trim($_POST['name'])
        : '';

    $phone = is_string($_POST['phone'] ?? null)
        ? trim($_POST['phone'])
        : '';

    $address = is_string($_POST['address'] ?? null)
        ? trim($_POST['address'])
        : '';

    $notes = is_string($_POST['notes'] ?? null)
        ? trim($_POST['notes'])
        : '';

    $submittedOrderType = $_POST['order_type'] ?? 'Takeaway';

    $validationErrors = [];

    if (!is_string($submittedOrderType) ||
        !in_array($submittedOrderType, ['Dine-in', 'Takeaway'], true)) {
        $validationErrors[] = 'Please select a valid order type.';
    } else {
        $orderType = $submittedOrderType;
    }

    if ($name === '' || mb_strlen($name) > 120) {
        $validationErrors[] = 'Please enter a valid name (maximum 120 characters).';
    }

    if ($phone === '' || mb_strlen($phone) > 30) {
        $validationErrors[] = 'Please enter a valid phone number (maximum 30 characters).';
    }

    if (mb_strlen($address) > 500) {
        $validationErrors[] = 'The address or collection instructions are too long.';
    }

    if (mb_strlen($notes) > 1000) {
        $validationErrors[] = 'Order notes must not exceed 1,000 characters.';
    }

    if ($subtotal <= 0) {
        $validationErrors[] = 'Your order total is invalid.';
    }

    if ($validationErrors !== []) {
        flash('danger', implode(' ', $validationErrors));
    } else {
        try {
            /*
             * Start the transaction before rechecking the customer,
             * food availability, prices and loyalty eligibility.
             */
            $pdo->beginTransaction();

            // Lock the customer row so this account is revalidated at submission.
            $customerLock = $pdo->prepare(
                'SELECT id
                 FROM customers
                 WHERE id = ? AND is_active = 1
                 FOR UPDATE'
            );
            $customerLock->execute([$customerId]);

            if (!$customerLock->fetchColumn()) {
                throw new RuntimeException('Customer account is no longer active.');
            }

            // Lock all requested food rows and retrieve current prices.
            $lockedFoodStmt = $pdo->prepare(
                "SELECT id, name, price, is_available
                 FROM foods
                 WHERE id IN ($placeholders)
                 FOR UPDATE"
            );
            $lockedFoodStmt->execute($cartIds);
            $lockedFoods = $lockedFoodStmt->fetchAll();

            $lockedFoodsById = [];
            foreach ($lockedFoods as $food) {
                $lockedFoodsById[(int) $food['id']] = $food;
            }

            // Do not silently place a partial order.
            foreach ($cart as $id => $quantity) {
                if (
                    !isset($lockedFoodsById[$id]) ||
                    (int) $lockedFoodsById[$id]['is_available'] !== 1
                ) {
                    throw new RuntimeException(
                        'A cart item is no longer available. Please review your cart.'
                    );
                }
            }

            // Recalculate subtotal using current database prices.
            $currentSubtotal = 0.0;

            foreach ($cart as $id => $quantity) {
                $currentSubtotal +=
                    (float) $lockedFoodsById[$id]['price'] * $quantity;
            }

            $currentSubtotal = round($currentSubtotal, 2);

            if ($currentSubtotal <= 0) {
                throw new RuntimeException('Your order total is invalid.');
            }

            // Reload settings inside the transaction.
            $checkoutSettings = checkout_settings($pdo);

            $discountEnabledAtSubmit =
                (int) ($checkoutSettings['loyalty_discount_enabled'] ?? '1') === 1;

            $discountPercentAtSubmit = max(
                0,
                min(100, (float) ($checkoutSettings['loyalty_discount_percent'] ?? '10'))
            );

            $minimumFoodItemsAtSubmit = max(
                1,
                (int) ($checkoutSettings['loyalty_min_food_items'] ?? '4')
            );

            $takeawayChargeAtSubmit = max(
                0,
                (float) ($checkoutSettings['takeaway_service_charge'] ?? '5000')
            );

            // Recheck completed purchase history at submission.
            $historyStmt = $pdo->prepare(
                "SELECT COALESCE(SUM(oi.quantity), 0)
                 FROM orders o
                 INNER JOIN order_items oi ON oi.order_id = o.id
                 WHERE o.customer_id = ?
                   AND o.order_status = 'Completed'"
            );
            $historyStmt->execute([$customerId]);
            $completedFoodItemsAtSubmit = (int) $historyStmt->fetchColumn();

            $eligibleAtSubmit = $discountEnabledAtSubmit
                && $completedFoodItemsAtSubmit >= $minimumFoodItemsAtSubmit;

            $discountAmountAtSubmit = $eligibleAtSubmit
                ? round($currentSubtotal * ($discountPercentAtSubmit / 100), 2)
                : 0.0;

            $serviceChargeAtSubmit = $orderType === 'Takeaway'
                ? $takeawayChargeAtSubmit
                : 0.0;

            $totalAtSubmit = round(
                max(
                    0,
                    $currentSubtotal
                    - $discountAmountAtSubmit
                    + $serviceChargeAtSubmit
                ),
                2
            );

            /*
             * Keep the customer's saved address separate from the order's
             * address field. Dine-in orders must not overwrite the profile.
             *
             * Takeaway is treated as restaurant pickup. Optional instructions
             * are stored on the order; if omitted, a clear pickup label is used.
             */
            $orderAddress = $orderType === 'Dine-in'
                ? 'Dine-in'
                : ($address !== '' ? $address : 'Takeaway pickup');

            $customerAddress = $address !== ''
                ? $address
                : (string) ($customerData['address'] ?? '');

            // Update customer details without replacing a saved address with
            // the placeholder text "Dine-in" or "Takeaway pickup".
            $updateCustomer = $pdo->prepare(
                'UPDATE customers
                 SET name = ?, phone = ?, address = ?
                 WHERE id = ?'
            );
            $updateCustomer->execute([
                $name,
                $phone,
                $customerAddress,
                $customerId
            ]);

            $orderNumber = order_number();

            $insertOrder = $pdo->prepare(
                "INSERT INTO orders (
                    order_number,
                    customer_id,
                    customer_name,
                    phone,
                    address,
                    subtotal_amount,
                    total_amount,
                    order_type,
                    service_charge,
                    discount_amount,
                    payment_method,
                    notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Cash on Delivery', ?)"
            );

            $insertOrder->execute([
                $orderNumber,
                $customerId,
                $name,
                $phone,
                $orderAddress,
                $currentSubtotal,
                $totalAtSubmit,
                $orderType,
                $serviceChargeAtSubmit,
                $discountAmountAtSubmit,
                $notes
            ]);

            $orderId = (int) $pdo->lastInsertId();

            $insertOrderItem = $pdo->prepare(
                'INSERT INTO order_items (
                    order_id,
                    food_id,
                    food_name,
                    quantity,
                    unit_price,
                    line_total
                ) VALUES (?, ?, ?, ?, ?, ?)'
            );

            foreach ($cart as $id => $quantity) {
                $food = $lockedFoodsById[$id];
                $unitPrice = (float) $food['price'];
                $lineTotal = round($unitPrice * $quantity, 2);

                $insertOrderItem->execute([
                    $orderId,
                    $id,
                    $food['name'],
                    $quantity,
                    $unitPrice,
                    $lineTotal
                ]);
            }

            $pdo->commit();

            // Clear the cart only after the order is successfully committed.
            $_SESSION['cart'] = [];

            $successMessage =
                'Order placed successfully! Your order number is ' . $orderNumber . '.';

            if ($discountAmountAtSubmit > 0) {
                $formattedPercent = rtrim(
                    rtrim(number_format($discountPercentAtSubmit, 2, '.', ''), '0'),
                    '.'
                );

                $successMessage .=
                    ' Your ' . $formattedPercent . '% loyalty discount saved you '
                    . money($discountAmountAtSubmit) . '.';
            }

            flash('success', $successMessage);
            redirect('order-history.php');

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('BANGLA BITES checkout error: ' . $e->getMessage());

            flash(
                'danger',
                'We could not place your order. Please review your cart and try again.'
            );
        }
    }

    // Preserve the submitted order type and recalculate the displayed estimate.
    $serviceCharge = $orderType === 'Takeaway' ? $takeawayCharge : 0.0;
    $total = round(max(0, $subtotal - $discountAmount + $serviceCharge), 2);
}

/*
|--------------------------------------------------------------------------
| 8. DISPLAY CHECKOUT
|--------------------------------------------------------------------------
*/

$pageTitle = 'Checkout';

require __DIR__ . '/includes/header.php';

?>

<section class="page-hero">
    <div class="container">
        <h1>Checkout</h1>
        <p class="lead mb-0">Complete your order details.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <div class="row g-4">

            <!-- CHECKOUT FORM -->
            <div class="col-lg-7">
                <div class="feature-box">
                    <h3>Customer Information</h3>

                    <p class="text-muted">
                        Your account information has been automatically filled in.
                    </p>

                    <form method="post">
                        <?= csrf_field() ?>

                        <label class="form-label mt-3" for="customerName">
                            Full name
                        </label>
                        <input
                            type="text"
                            id="customerName"
                            class="form-control mb-3"
                            name="name"
                            maxlength="120"
                            autocomplete="name"
                            value="<?= e($_POST['name'] ?? $customerData['name']) ?>"
                            required
                        >

                        <label class="form-label" for="customerEmail">
                            Email address
                        </label>
                        <input
                            type="email"
                            id="customerEmail"
                            class="form-control mb-3"
                            value="<?= e($customerData['email']) ?>"
                            readonly
                        >

                        <label class="form-label" for="customerPhone">
                            Phone number
                        </label>
                        <input
                            type="tel"
                            id="customerPhone"
                            class="form-control mb-3"
                            name="phone"
                            maxlength="30"
                            autocomplete="tel"
                            value="<?= e($_POST['phone'] ?? $customerData['phone'] ?? '') ?>"
                            required
                        >

                        <hr class="my-4">

                        <h4>Order Type</h4>

                        <div class="row g-3 mt-2">
                            <div class="col-md-6">
                                <label class="border rounded p-3 w-100 h-100">
                                    <input
                                        type="radio"
                                        name="order_type"
                                        value="Dine-in"
                                        class="form-check-input me-2"
                                        <?= $orderType === 'Dine-in' ? 'checked' : '' ?>
                                    >
                                    <i class="fa-solid fa-utensils me-2"></i>
                                    <strong>Dine-in</strong>
                                    <small class="d-block text-muted mt-2">
                                        Enjoy your meal at our restaurant.
                                    </small>
                                    <span class="text-success small">
                                        No takeaway charge
                                    </span>
                                </label>
                            </div>

                            <div class="col-md-6">
                                <label class="border rounded p-3 w-100 h-100">
                                    <input
                                        type="radio"
                                        name="order_type"
                                        value="Takeaway"
                                        class="form-check-input me-2"
                                        <?= $orderType === 'Takeaway' ? 'checked' : '' ?>
                                    >
                                    <i class="fa-solid fa-bag-shopping me-2"></i>
                                    <strong>Takeaway</strong>
                                    <small class="d-block text-muted mt-2">
                                        Collect your food from our restaurant.
                                    </small>
                                    <span class="text-warning small">
                                        Service charge: <?= money($takeawayCharge) ?>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div id="addressSection">
                            <label class="form-label mt-3" for="customerAddress">
                                Additional address or collection instructions (optional)
                            </label>
                            <textarea
                                class="form-control mb-2"
                                name="address"
                                id="customerAddress"
                                rows="3"
                                maxlength="500"
                                placeholder="Add any relevant address or collection instructions"
                            ><?= e($_POST['address'] ?? $customerData['address'] ?? '') ?></textarea>
                            <small class="text-muted">
                                For takeaway, you can provide optional collection instructions.
                                Your saved profile address will not be replaced if this is left blank.
                            </small>
                        </div>

                        <label class="form-label mt-3" for="orderNotes">
                            Order notes (optional)
                        </label>
                        <textarea
                            class="form-control mb-3"
                            name="notes"
                            id="orderNotes"
                            rows="2"
                            maxlength="1000"
                            placeholder="Any special instructions?"
                        ><?= e($_POST['notes'] ?? '') ?></textarea>

                        <div class="alert alert-info mt-3">
                            <i class="fa-solid fa-money-bill-wave me-2"></i>
                            Payment method: <strong>Cash on Delivery (COD)</strong>
                        </div>

                        <button type="submit" class="btn btn-gold w-100 mt-2">
                            <i class="fa-solid fa-check me-2"></i>
                            Place Order
                        </button>
                    </form>
                </div>
            </div>

            <!-- ORDER SUMMARY -->
            <div class="col-lg-5">
                <div class="feature-box">
                    <h4>Order Summary</h4>

                    <?php foreach ($cart as $id => $quantity): ?>
                        <?php $food = $productsById[$id]; ?>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span>
                                <?= e($food['name']) ?> × <?= $quantity ?>
                            </span>
                            <strong>
                                <?= money((float) $food['price'] * $quantity) ?>
                            </strong>
                        </div>
                    <?php endforeach; ?>

                    <hr>

                    <div class="d-flex justify-content-between py-2">
                        <span>Subtotal</span>
                        <strong><?= money($subtotal) ?></strong>
                    </div>

                    <?php if ($eligibleForDiscount): ?>
                        <div class="alert alert-success mt-3">
                            <i class="fa-solid fa-gift me-2"></i>
                            <strong> Welcome back! </strong>
                            <p class="mb-0 small">
                                You qualify for a <?= e((string) $discountPercent) ?>%
                                returning customer discount.
                            </p>
                        </div>

                        <div class="d-flex justify-content-between py-2 text-success">
                            <span>Customer discount (<?= e((string) $discountPercent) ?>%)</span>
                            <strong>
                                -<?= money($discountAmount) ?>
                            </strong>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-light border mt-3">
                            <i class="fa-solid fa-star me-2"></i>
                            <strong>Returning customer offer</strong>
                            <p class="small mb-0">
                                You have <?= number_format($completedFoodItems) ?> of
                                <?= number_format($minimumFoodItems) ?> required food units
                                in completed previous orders.
                                Purchase <?= number_format(max(0, $minimumFoodItems - $completedFoodItems)) ?>
                                more unit(s) in completed orders to unlock
                                <?= e((string) $discountPercent) ?>% off future orders.
                            </p>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between py-2">
                        <span>Takeaway service charge</span>
                        <strong id="serviceChargeDisplay">
                            <?= money($serviceCharge) ?>
                        </strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Total</h4>
                        <h4 class="food-price mb-0" id="totalDisplay">
                            <?= money($total) ?>
                        </h4>
                    </div>

                    <p class="text-muted small mt-3 mb-0">
                        Final prices and eligibility are checked securely when you place your order.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const orderTypes = document.querySelectorAll('input[name="order_type"]');
    const serviceChargeDisplay = document.getElementById('serviceChargeDisplay');
    const totalDisplay = document.getElementById('totalDisplay');

    const subtotal = <?= json_encode($subtotal, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const discount = <?= json_encode($discountAmount, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const takeawayCharge = <?= json_encode($takeawayCharge, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function formatMoney(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(amount);
    }

    function updateCheckout() {
        const selected = document.querySelector('input[name="order_type"]:checked');
        if (!selected) return;

        const charge = selected.value === 'Takeaway' ? takeawayCharge : 0;
        const total = Math.max(0, subtotal - discount + charge);

        serviceChargeDisplay.textContent = formatMoney(charge);
        totalDisplay.textContent = formatMoney(total);
    }

    orderTypes.forEach(function (radio) {
        radio.addEventListener('change', updateCheckout);
    });

    updateCheckout();
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
