<?php
require_once __DIR__ . '/_init.php';

$allowed = ['Pending', 'Confirmed', 'Preparing', 'Completed', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $status = $_POST['status'] ?? '';

    if (in_array($status, $allowed, true)) {
        $stmt = db()->prepare('UPDATE orders SET order_status = ? WHERE id = ?');
        $stmt->execute([$status, (int) ($_POST['id'] ?? 0)]);
        flash('success', 'Order status updated.');
    }

    redirect('orders.php');
}

$orders = db()->query('SELECT * FROM orders ORDER BY created_at DESC')->fetchAll();
admin_header('Order Management', 'Orders');
?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Subtotal</th>
                        <th>Discount</th>
                        <th>Service charge</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <strong><?= e($order['order_number']) ?></strong>
                                <div class="small text-muted">
                                    <?= date('d M Y H:i', strtotime($order['created_at'])) ?>
                                </div>
                                <div class="small"><?= e($order['address']) ?></div>
                            </td>
                            <td>
                                <?= e($order['customer_name']) ?>
                                <div class="small text-muted"><?= e($order['phone']) ?></div>
                            </td>
                            <td><?= money($order['subtotal_amount'] ?? $order['total_amount']) ?></td>
                            <td class="text-success">
                                <?= (float) ($order['discount_amount'] ?? 0) > 0
                                    ? '-' . money($order['discount_amount'])
                                    : '—' ?>
                            </td>
                            <td><?= money($order['service_charge'] ?? 0) ?></td>
                            <td><strong><?= money($order['total_amount']) ?></strong></td>
                            <td><?= e($order['order_status']) ?></td>
                            <td>
                                <form method="post" class="d-flex gap-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                                    <select class="form-select form-select-sm" name="status">
                                        <?php foreach ($allowed as $value): ?>
                                            <option value="<?= e($value) ?>" <?= $order['order_status'] === $value ? 'selected' : '' ?>>
                                                <?= e($value) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-gold" type="submit">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$orders): ?>
                        <tr><td colspan="8">No orders yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php admin_footer(); ?>
