<?php
require_once __DIR__ . '/_init.php';

$restaurantKeys = [
    'restaurant_name',
    'tagline',
    'address',
    'phone',
    'email',
    'instagram',
    'facebook',
    'map_embed_url',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('danger', 'Please enter a valid email address.');
        redirect('settings.php');
    }

    $discountEnabled = isset($_POST['loyalty_discount_enabled']) ? '1' : '0';
    $discountPercent = filter_var(
        $_POST['loyalty_discount_percent'] ?? '10',
        FILTER_VALIDATE_FLOAT
    );
    $minimumOrders = filter_var(
        $_POST['loyalty_min_completed_orders'] ?? '3',
        FILTER_VALIDATE_INT
    );

    if ($discountPercent === false || $discountPercent < 0 || $discountPercent > 100) {
        flash('danger', 'Loyalty discount must be between 0 and 100 percent.');
        redirect('settings.php');
    }

    if ($minimumOrders === false || $minimumOrders < 1 || $minimumOrders > 1000) {
        flash('danger', 'Minimum completed orders must be between 1 and 1000.');
        redirect('settings.php');
    }

    $values = [];
    foreach ($restaurantKeys as $key) {
        $values[$key] = trim($_POST[$key] ?? '');
    }
    $values['loyalty_discount_enabled'] = $discountEnabled;
    $values['loyalty_discount_percent'] = (string) $discountPercent;
    $values['loyalty_min_completed_orders'] = (string) $minimumOrders;

    $save = db()->prepare(
        'INSERT INTO restaurant_settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($values as $key => $value) {
        $save->execute([$key, $value]);
    }

    flash('success', 'Restaurant and loyalty settings saved successfully.');
    redirect('settings.php');
}

$vals = settings();
admin_header('Restaurant Settings', 'Settings');
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h4 class="mb-3">Restaurant Information</h4>
        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <?php
                $fields = [
                    'restaurant_name' => 'Restaurant name',
                    'tagline' => 'Tagline',
                    'address' => 'Full address',
                    'phone' => 'Phone number',
                    'email' => 'Email',
                    'instagram' => 'Instagram URL or handle',
                    'facebook' => 'Facebook URL',
                    'map_embed_url' => 'Google Maps embed URL (iframe src only)',
                ];
                foreach ($fields as $key => $label):
                ?>
                    <div class="col-md-6">
                        <label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label>
                        <input
                            class="form-control"
                            id="<?= e($key) ?>"
                            name="<?= e($key) ?>"
                            value="<?= e($vals[$key] ?? '') ?>"
                        >
                    </div>
                <?php endforeach; ?>
            </div>

            <hr class="my-4">
            <h4 class="mb-2">Returning Customer Loyalty Offer</h4>
            <p class="text-muted small">Reward customers after they have reached the required number of completed orders. The discount is applied automatically to every qualifying future order.</p>

            <div class="form-check form-switch mb-3">
                <input
                    class="form-check-input"
                    type="checkbox"
                    role="switch"
                    id="loyalty_discount_enabled"
                    name="loyalty_discount_enabled"
                    value="1"
                    <?= (int) ($vals['loyalty_discount_enabled'] ?? '1') === 1 ? 'checked' : '' ?>
                >
                <label class="form-check-label" for="loyalty_discount_enabled">Enable loyalty discount</label>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="loyalty_discount_percent">Discount percentage</label>
                    <div class="input-group">
                        <input
                            class="form-control"
                            type="number"
                            id="loyalty_discount_percent"
                            name="loyalty_discount_percent"
                            min="0"
                            max="100"
                            step="0.01"
                            required
                            value="<?= e($vals['loyalty_discount_percent'] ?? '10') ?>"
                        >
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="loyalty_min_completed_orders">Minimum completed orders</label>
                    <input
                        class="form-control"
                        type="number"
                        id="loyalty_min_completed_orders"
                        name="loyalty_min_completed_orders"
                        min="1"
                        max="1000"
                        step="1"
                        required
                        value="<?= e($vals['loyalty_min_completed_orders'] ?? '3') ?>"
                    >
                </div>
            </div>

            <div class="alert alert-info mt-3 mb-0">
                <strong> Current default:</strong> 10% off after 3 completed orders. Pending, confirmed, preparing and cancelled orders do not count toward eligibility.
            </div>

            <p class="small text-muted mt-3"> </p>
            <button class="btn btn-gold mt-3" type="submit">Save Settings</button>
        </form>
    </div>
</div>

<?php admin_footer(); ?>
