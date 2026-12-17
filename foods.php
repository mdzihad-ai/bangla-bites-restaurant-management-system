
<?php
require_once __DIR__ . '/_init.php';

$cats = db()->query(
    'SELECT * FROM categories ORDER BY sort_order, name'
)->fetchAll();

$edit = null;

if (isset($_GET['edit'])) {
    $s = db()->prepare(
        'SELECT * FROM foods WHERE id = ?'
    );

    $s->execute([(int) $_GET['edit']]);

    $edit = $s->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? 'save';

    try {
        if ($action === 'delete') {
            $s = db()->prepare(
                'DELETE FROM foods WHERE id = ?'
            );

            $s->execute([(int) $_POST['id']]);

            flash('success', 'Food item deleted.');

        } else {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $cat = (int) ($_POST['category_id'] ?? 0);
            $price = (float) ($_POST['price'] ?? 0);
            $desc = trim($_POST['description'] ?? '');

            if (!$name || $cat < 1 || $price < 0) {
                throw new RuntimeException(
                    'Enter a name, category, and valid price.'
                );
            }

            $old = $_POST['old_image'] ?? null;

            $img = upload_image(
                $_FILES['image'] ?? [],
                $old
            );

            $popular = isset($_POST['is_popular']) ? 1 : 0;
            $available = isset($_POST['is_available']) ? 1 : 0;

            if ($id) {
                $s = db()->prepare(
                    'UPDATE foods
                    SET category_id = ?, name = ?, description = ?,
                        price = ?, image = ?, is_popular = ?,
                        is_available = ?
                    WHERE id = ?'
                );

                $s->execute([
                    $cat,
                    $name,
                    $desc,
                    $price,
                    $img,
                    $popular,
                    $available,
                    $id
                ]);

            } else {
                $s = db()->prepare(
                    'INSERT INTO foods(
                        category_id,
                        name,
                        description,
                        price,
                        image,
                        is_popular,
                        is_available
                    )
                    VALUES(?, ?, ?, ?, ?, ?, ?)'
                );

                $s->execute([
                    $cat,
                    $name,
                    $desc,
                    $price,
                    $img,
                    $popular,
                    $available
                ]);
            }

            flash('success', 'Food item saved.');
        }

    } catch (Throwable $e) {
        flash('danger', $e->getMessage());
    }

    redirect('foods.php');
}

$foods = db()->query(
    'SELECT f.*, c.name category_name
    FROM foods f
    JOIN categories c ON c.id = f.category_id
    ORDER BY f.id DESC'
)->fetchAll();

admin_header('Food Management', 'Foods');
?>

<div class="row g-4">

    <div class="col-xl-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <h5>
                    <?= $edit ? 'Edit food' : 'Add food item' ?>
                </h5>

                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="id"
                        value="<?= e((string) ($edit['id'] ?? '')) ?>"
                    >

                    <input
                        type="hidden"
                        name="old_image"
                        value="<?= e($edit['image'] ?? '') ?>"
                    >

                    <label class="form-label">
                        Food name
                    </label>

                    <input
                        class="form-control mb-3"
                        name="name"
                        required
                        value="<?= e($edit['name'] ?? '') ?>"
                    >

                    <label class="form-label">
                        Category
                    </label>

                    <select
                        class="form-select mb-3"
                        name="category_id"
                        required
                    >
                        <option value="">
                            Choose category
                        </option>

                        <?php foreach ($cats as $c): ?>
                            <option
                                value="<?= $c['id'] ?>"
                                <?= ($edit['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>
                            >
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label class="form-label">
                        Price (IDR)
                    </label>

                    <input
                        class="form-control mb-3"
                        type="number"
                        min="0"
                        step="500"
                        name="price"
                        required
                        value="<?= e((string) ($edit['price'] ?? '')) ?>"
                    >

                    <label class="form-label">
                        Description
                    </label>

                    <textarea
                        class="form-control mb-3"
                        name="description"
                        rows="3"
                    ><?= e($edit['description'] ?? '') ?></textarea>

                    <label class="form-label">
                        Image (JPG, PNG, WEBP; max 3 MB)
                    </label>

                    <input
                        class="form-control mb-3"
                        type="file"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <?php if ($edit): ?>

                        <div class="form-check mb-2">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="is_popular"
                                <?= $edit['is_popular'] ? 'checked' : '' ?>
                            >

                            <label class="form-check-label">
                                Popular item
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="is_available"
                                <?= $edit['is_available'] ? 'checked' : '' ?>
                            >

                            <label class="form-check-label">
                                Available
                            </label>
                        </div>

                    <?php else: ?>

                        <div class="form-check mb-2">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="is_popular"
                            >

                            <label class="form-check-label">
                                Popular item
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="is_available"
                                checked
                            >

                            <label class="form-check-label">
                                Available
                            </label>
                        </div>

                    <?php endif; ?>

                    <button class="btn btn-gold">
                        Save food
                    </button>

                    <?php if ($edit): ?>
                        <a href="foods.php" class="btn btn-light">
                            Cancel
                        </a>
                    <?php endif; ?>

                </form>

            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <h5>
                    Food items (<?= count($foods) ?>)
                </h5>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Food</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($foods as $f): ?>
                                <tr>
                                    <td>
                                        <?= e($f['name']) ?>
                                        <?= $f['is_popular'] ? ' ⭐' : '' ?>
                                    </td>

                                    <td>
                                        <?= e($f['category_name']) ?>
                                    </td>

                                    <td>
                                        <?= money($f['price']) ?>
                                    </td>

                                    <td>
                                        <a
                                            class="btn btn-sm btn-outline-primary"
                                            href="?edit=<?= $f['id'] ?>"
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
                                                value="<?= $f['id'] ?>"
                                            >

                                            <button
                                                class="btn btn-sm btn-outline-danger"
                                                data-confirm="Delete this food item?"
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

</div>

<?php
admin_footer();
?>
