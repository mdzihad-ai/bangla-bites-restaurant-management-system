
<?php

require_once __DIR__ . '/includes/functions.php';

require_customer();

$pageTitle = 'My Orders';

require_once __DIR__ . '/includes/functions.php';

require_customer();

$pageTitle = 'My Orders';
$activePage = 'My Orders';

// Retrieve orders belonging to the authenticated customer.
$stmt = db()->prepare(
    'SELECT
        id,
        order_number,
        subtotal_amount,
        service_charge,
        discount_amount,
        total_amount,
        order_status,
        created_at
     FROM orders
     WHERE customer_id = ?
     ORDER BY created_at DESC'
);

$stmt->execute([customer()['id']]);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate customer order statistics.
$totalOrders = count($orders);

$totalSpent = array_sum(
    array_map(
        static fn(array $order): float =>
            (float) $order['total_amount'],
        $orders
    )
);

// Map order statuses to Bootstrap badge classes.
$statusClasses = [
    'pending'   => 'text-bg-warning',
    'confirmed' => 'text-bg-info',
    'processing'=> 'text-bg-primary',
    'completed' => 'text-bg-success',
    'cancelled' => 'text-bg-danger',
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="eyebrow"> Your dining experience </div>
        <h1>My Orders</h1>
        <p class="lead mb-0">
            Track your BANGLA BITES orders and loyalty savings.
        </p>
    </div>
</section>

<section class="section-pad">
    <div class="container">

        <?php if ($orders): ?>

            <!-- Order Statistics -->
            <div class="row g-4 mb-4">

                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="text-muted small">
                                Total Orders
                            </div>

                            <h3 class="mb-0">
                                <?= $totalOrders ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="text-muted small">
                                Total Order Value
                            </div>

                            <h3 class="mb-0">
                                <?= money($totalSpent) ?>
                            </h3>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Order History -->
            <div class="table-responsive">
                <table class="table align-middle">

                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Date</th>
                            <th>Subtotal</th>
                            <th>Service Charge</th>
                            <th>Loyalty Discount</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($orders as $order): ?>

                            <?php
                            $status = strtolower(
                                trim((string) $order['order_status'])
                            );

                            $badgeClass = $statusClasses[$status]
                                ?? 'text-bg-secondary';
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= e($order['order_number']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= date(
                                        'd M Y, H:i',
                                        strtotime($order['created_at'])
                                    ) ?>
                                </td>

                                <td>
                                    <?= money($order['subtotal_amount']) ?>
                                </td>

                                <td>
                                    <?= money($order['service_charge']) ?>
                                </td>

                                <td class="text-success">
                                    <?= (float) $order['discount_amount'] > 0
                                        ? '-' . money($order['discount_amount'])
                                        : '—' ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= money($order['total_amount']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="badge <?= e($badgeClass) ?>">
                                        <?= e(ucfirst($status)) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <!-- Empty Order State -->
            <div class="empty-state text-center">

                <h3>No Orders Yet</h3>

                <p class="text-muted">
                    You haven't placed an order with BANGLA BITES yet.
                    Explore our menu and discover authentic Bangladeshi cuisine.
                </p>

                <a href="menu.php" class="btn btn-primary">
                    Explore Our Menu
                </a>

            </div>

        <?php endif; ?>

    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
