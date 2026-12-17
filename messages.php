
<?php
require_once __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $id = (int) $_POST['id'];

    if ($action === 'delete') {
        $s = db()->prepare(
            'DELETE FROM contact_messages WHERE id = ?'
        );

        $s->execute([$id]);

    } else {
        $s = db()->prepare(
            'UPDATE contact_messages SET is_read = 1 WHERE id = ?'
        );

        $s->execute([$id]);
    }

    flash('success', 'Message updated.');

    redirect('messages.php');
}

$rows = db()->query(
    'SELECT *
    FROM contact_messages
    ORDER BY created_at DESC'
)->fetchAll();

admin_header('Contact Messages', 'Messages');
?>

<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>From</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <?= e($r['name']) ?>

                                <div class="small text-muted">
                                    <?= e($r['email']) ?>
                                    <?= e($r['phone']) ?>
                                </div>
                            </td>

                            <td>
                                <?= e($r['subject']) ?>
                            </td>

                            <td>
                                <?= e($r['message']) ?>
                            </td>

                            <td>
                                <?= date(
                                    'd M Y',
                                    strtotime($r['created_at'])
                                ) ?>
                            </td>

                            <td>
                                <form method="post" class="d-flex gap-1">
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= $r['id'] ?>"
                                    >

                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        name="action"
                                        value="read"
                                    >
                                        Read
                                    </button>

                                    <button
                                        class="btn btn-sm btn-outline-danger"
                                        name="action"
                                        value="delete"
                                        data-confirm="Delete message?"
                                    >
                                        Delete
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
