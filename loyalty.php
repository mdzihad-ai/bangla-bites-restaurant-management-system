<?php
require_once __DIR__ . '/_init.php';

$defaults = [
    'loyalty_discount_enabled' => '1',
    'loyalty_discount_percent' => '10',
    'loyalty_min_food_items' => '4',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $enabled = isset($_POST['loyalty_discount_enabled']) ? '1' : '0';
    $percentRaw = trim((string)($_POST['loyalty_discount_percent'] ?? '10'));
    $minimumRaw = trim((string)($_POST['loyalty_min_food_items'] ?? '4'));

    if (!is_numeric($percentRaw) || (float)$percentRaw < 0 || (float)$percentRaw > 100) {
        flash('danger', 'Discount percentage must be between 0 and 100.');
        redirect('loyalty.php');
    }
    if (filter_var($minimumRaw, FILTER_VALIDATE_INT) === false || (int)$minimumRaw < 1 || (int)$minimumRaw > 100000) {
        flash('danger', 'The qualifying food-item quantity must be a whole number greater than zero.');
        redirect('loyalty.php');
    }

    $save = db()->prepare(
        'INSERT INTO restaurant_settings (setting_key, setting_value) VALUES (?, ?) '
        . 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $save->execute(['loyalty_discount_enabled', $enabled]);
    $save->execute(['loyalty_discount_percent', (string)(float)$percentRaw]);
    $save->execute(['loyalty_min_food_items', (string)(int)$minimumRaw]);

    flash('success', 'Loyalty program settings saved successfully.');
    redirect('loyalty.php');
}

$values = array_merge($defaults, settings());
$enabled = $values['loyalty_discount_enabled'] === '1';
$percent = max(0, min(100, (float)$values['loyalty_discount_percent']));
$minimum = max(1, (int)$values['loyalty_min_food_items']);

$stats = db()->query(
    "SELECT
        COUNT(*) AS total_customers,
        SUM(CASE WHEN COALESCE(p.food_items, 0) >= {$minimum} THEN 1 ELSE 0 END) AS eligible_customers
     FROM customers c
     LEFT JOIN (
        SELECT o.customer_id, SUM(oi.quantity) AS food_items
        FROM orders o
        INNER JOIN order_items oi ON oi.order_id = o.id
        WHERE o.order_status = 'Completed' AND o.customer_id IS NOT NULL
        GROUP BY o.customer_id
     ) p ON p.customer_id = c.id"
)->fetch();

$customers = db()->prepare(
    "SELECT c.id, c.name, c.email,
            COALESCE(SUM(CASE WHEN o.order_status = 'Completed' THEN oi.quantity ELSE 0 END), 0) AS completed_food_items,
            COUNT(DISTINCT CASE WHEN o.order_status = 'Completed' THEN o.id END) AS completed_orders
     FROM customers c
     LEFT JOIN orders o ON o.customer_id = c.id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     GROUP BY c.id, c.name, c.email
     ORDER BY completed_food_items DESC, c.name ASC"
);
$customers->execute();
$customerRows = $customers->fetchAll();

admin_header('Loyalty Program', 'Loyalty Program');
?>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="text-muted small">Registered customers</div>
            <div class="fs-3 fw-bold"><?= number_format((int)($stats['total_customers'] ?? 0)) ?></div>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="text-muted small">Customers who qualify</div>
            <div class="fs-3 fw-bold text-success"><?= number_format((int)($stats['eligible_customers'] ?? 0)) ?></div>
        </div></div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h4 class="mb-1">Returning Customer Special Discount</h4>
                <p class="text-muted mb-0">Reward customers based on the total quantity of food items in their completed order history.</p>
            </div>
            <span class="badge <?= $enabled ? 'text-bg-success' : 'text-bg-secondary' ?> p-2"><?= $enabled ? 'Program enabled' : 'Program disabled' ?></span>
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" role="switch" id="loyalty_enabled" name="loyalty_discount_enabled" value="1" <?= $enabled ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="loyalty_enabled">Enable loyalty discount</label>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="loyalty_discount_percent">Discount percentage</label>
                    <div class="input-group"><input class="form-control" type="number" id="loyalty_discount_percent" name="loyalty_discount_percent" min="0" max="100" step="0.01" value="<?= e((string)$percent) ?>" required><span class="input-group-text">%</span></div>
                    <div class="form-text">Enter a value from 0 to 100.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="loyalty_min_food_items">Required completed food items</label>
                    <input class="form-control" type="number" id="loyalty_min_food_items" name="loyalty_min_food_items" min="1" max="100000" step="1" value="<?= $minimum ?>" required>
                    <div class="form-text">“More than 3” means the default threshold is 4 items.</div>
                </div>
            </div>
            <div class="alert alert-info mt-4 mb-3">
                <strong>How eligibility is calculated:</strong> the system adds the quantities in all of a customer's <strong>Completed</strong> orders. When the total reaches the threshold, the discount is applied automatically to their next and subsequent checkouts while the program is enabled.
            </div>
            <button class="btn btn-gold" type="submit">Save Loyalty Settings</button>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h5 class="mb-3">Customer Loyalty Overview</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Customer</th><th>Completed orders</th><th>Food items purchased</th><th>Reward status</th></tr></thead>
                <tbody>
                <?php foreach ($customerRows as $row): $qualified = (int)$row['completed_food_items'] >= $minimum; ?>
                    <tr>
                        <td><strong><?= e($row['name']) ?></strong><div class="small text-muted"><?= e($row['email']) ?></div></td>
                        <td><?= number_format((int)$row['completed_orders']) ?></td>
                        <td><?= number_format((int)$row['completed_food_items']) ?> / <?= $minimum ?></td>
                        <td><?php if ($qualified): ?><span class="badge text-bg-success">Eligible<?= $enabled ? '' : ' (program off)' ?></span><?php else: ?><span class="badge text-bg-secondary">Not yet eligible</span><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$customerRows): ?><tr><td colspan="4" class="text-center text-muted py-4">No customers registered yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-muted mb-0">Only quantities from orders with status “Completed” are counted. Pending, Confirmed, Preparing and Cancelled orders do not contribute to the loyalty total.</p>
    </div>
</div>
<?php admin_footer(); ?>
