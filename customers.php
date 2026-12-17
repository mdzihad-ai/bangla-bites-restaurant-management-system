
<?php
require_once __DIR__ . '/_init.php';

$rows = db()->query(
    'SELECT
        c.id,
        c.name,
        c.email,
        c.phone,
        c.is_active,
        c.created_at,
        COUNT(o.id) orders_count
    FROM customers c
    LEFT JOIN orders o ON o.customer_id = c.id
    GROUP BY c.id
    ORDER BY c.created_at DESC'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $s = db()->prepare(
        'UPDATE customers
        SET is_active = ?
        WHERE id = ?'
    );

    $s->execute([
        (int) $_POST['active'],
        (int) $_POST['id']
    ]);

    flash('success', 'Customer account updated.');

    redirect('customers.php');
}

admin_header('Customer Management', 'Customers');
?>

<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Orders</th>
                        <th>Account</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <?= e($r['name']) ?>
                            </td>

                            <td>
                                <?= e($r['email']) ?>
                            </td>

                            <td>
                                <?= e($r['phone']) ?>
                            </td>

                            <td>
                                <?= $r['orders_count'] ?>
                            </td>

                            <td>
                                <?= $r['is_active'] ? 'Active' : 'Disabled' ?>
                            </td>

                            <td>
                                <form method="post">
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= $r['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="active"
                                        value="<?= $r['is_active'] ? 0 : 1 ?>"
                                    >

                                    <button class="btn btn-sm btn-outline-secondary">
                                        <?= $r['is_active'] ? 'Disable' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php
admin_footer();
?>
