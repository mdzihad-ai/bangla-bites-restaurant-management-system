
<?php
require_once __DIR__ . '/_init.php';

$edit = null;

if (isset($_GET['edit'])) {
    $s = db()->prepare(
        'SELECT * FROM categories WHERE id = ?'
    );

    $s->execute([(int) $_GET['edit']]);

    $edit = $s->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        if (($_POST['action'] ?? '') === 'delete') {
            $s = db()->prepare(
                'DELETE FROM categories WHERE id = ?'
            );

            $s->execute([(int) $_POST['id']]);

        } else {
            $name = trim($_POST['name'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $sort = (int) ($_POST['sort_order'] ?? 0);
            $id = (int) ($_POST['id'] ?? 0);

            if (!$name) {
                throw new RuntimeException(
                    'Category name is required.'
                );
            }

            if ($id) {
                $s = db()->prepare(
                    'UPDATE categories
                    SET name = ?, description = ?, sort_order = ?
                    WHERE id = ?'
                );

                $s->execute([
                    $name,
                    $desc,
                    $sort,
                    $id
                ]);

            } else {
                $s = db()->prepare(
                    'INSERT INTO categories(name, description, sort_order)
                    VALUES(?, ?, ?)'
                );

                $s->execute([
                    $name,
                    $desc,
                    $sort
                ]);
            }
        }

        flash('success', 'Category saved.');

    } catch (Throwable $e) {
        flash(
            'danger',
            'Could not save/delete category. Check whether foods are still assigned to it.'
        );
    }

    redirect('categories.php');
}

$rows = db()->query(
    'SELECT c.*, COUNT(f.id) food_count
    FROM categories c
    LEFT JOIN foods f ON f.category_id = c.id
    GROUP BY c.id
    ORDER BY c.sort_order'
)->fetchAll();

admin_header('Category Management', 'Categories');
?>

<div class="row g-4">

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <h5>
                    <?= $edit ? 'Edit category' : 'Add category' ?>
                </h5>

                <form method="post">
                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="id"
                        value="<?= e((string) ($edit['id'] ?? '')) ?>"
                    >

                    <label class="form-label">
                        Name
                    </label>

                    <input
                        class="form-control mb-3"
                        name="name"
                        required
                        value="<?= e($edit['name'] ?? '') ?>"
                    >

                    <label class="form-label">
                        Description
                    </label>

                    <textarea
                        class="form-control mb-3"
                        name="description"
                    ><?= e($edit['description'] ?? '') ?></textarea>

                    <label class="form-label">
                        Sort order
                    </label>

                    <input
                        class="form-control mb-3"
                        type="number"
                        name="sort_order"
                        value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"
                    >

                    <button class="btn btn-gold">
                        Save
                    </button>
                </form>

            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <table class="table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Foods</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <?= e($r['name']) ?>
                                </td>

                                <td>
                                    <?= $r['food_count'] ?>
                                </td>

                                <td>
                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="?edit=<?= $r['id'] ?>"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        class="d-inline"
                                        method="post"
                                    >
                                        <?= csrf_field() ?>

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= $r['id'] ?>"
                                        >

                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            data-confirm="Delete this category? It must not contain food items."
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

</div>

<?php
admin_footer();
?>
