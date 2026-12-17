<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Our Menu';
$activePage = 'Menu';

// Fetch active categories in their configured display order.
$categories = db()->query(
    'SELECT id, name, sort_order
     FROM categories
     WHERE is_active = 1
     ORDER BY sort_order ASC, id ASC'
)->fetchAll();

// Read and validate the selected category.
$selectedCategoryId = filter_input(
    INPUT_GET,
    'category',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$selectedCategoryId = $selectedCategoryId !== false && $selectedCategoryId !== null
    ? (int) $selectedCategoryId
    : 0;

// Read the popular filter without assuming query-string values are scalar.
$filterValue = $_GET['filter'] ?? '';
$popular = is_string($filterValue) && $filterValue === 'popular';

// Build the food query using explicit columns.
$sql = 'SELECT
            f.id,
            f.name,
            f.description,
            f.image,
            f.price,
            f.is_popular,
            f.category_id,
            c.name AS category_name,
            c.sort_order AS category_sort_order
        FROM foods AS f
        INNER JOIN categories AS c ON c.id = f.category_id
        WHERE f.is_available = 1
          AND c.is_active = 1';

$params = [];

if ($selectedCategoryId > 0) {
    $sql .= ' AND f.category_id = ?';
    $params[] = $selectedCategoryId;
}

if ($popular) {
    $sql .= ' AND f.is_popular = 1';
}

$sql .= ' ORDER BY
            c.sort_order ASC,
            c.id ASC,
            f.is_popular DESC,
            f.name ASC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$foods = $stmt->fetchAll();

// Resolve the heading for the selected filter.
$heading = 'All Dishes';

if ($popular) {
    $heading = 'Popular Items';
} elseif ($selectedCategoryId > 0) {
    foreach ($categories as $category) {
        if ((int) $category['id'] === $selectedCategoryId) {
            $heading = (string) $category['name'];
            break;
        }
    }

    // The category may be inactive or no longer available.
    if ($heading === 'All Dishes') {
        $heading = 'Menu';
    }
}

// Include the shared site header.
require __DIR__ . '/includes/header.php';
?>

<!-- PAGE HERO -->
<section class="page-hero">
    <div class="container">

        <div class="eyebrow">
             Fresh from our kitchen
        </div>

        <h1>Explore Our Menu</h1>

        <p class="lead mb-0">
            Discover your next favorite Bangladeshi dish.
        </p>

    </div>
</section>

<!-- MENU SECTION -->
<section class="section-pad">
    <div class="container">

        <!-- CATEGORY FILTERS -->
        <nav
            class="d-flex flex-wrap gap-2 mb-4"
            aria-label="Menu categories"
        >

            <a
                class="pill <?= !$selectedCategoryId && !$popular ? 'active' : '' ?>"
                href="menu.php"
                <?= !$selectedCategoryId && !$popular ? 'aria-current="page"' : '' ?>
            >
                All Dishes
            </a>

            <a
                class="pill <?= $popular ? 'active' : '' ?>"
                href="menu.php?filter=popular"
                <?= $popular ? 'aria-current="page"' : '' ?>
            >
                Popular Items
            </a>

            <?php foreach ($categories as $category): ?>
                <?php $categoryId = (int) $category['id']; ?>

                <a
                    class="pill <?= $selectedCategoryId === $categoryId ? 'active' : '' ?>"
                    href="menu.php?category=<?= $categoryId ?>"
                    <?= $selectedCategoryId === $categoryId ? 'aria-current="page"' : '' ?>
                >
                    <?= e($category['name']) ?>
                </a>

            <?php endforeach; ?>

        </nav>

        <!-- MENU TITLE AND SEARCH -->
        <div class="row align-items-center mb-4">

            <div class="col-md-6">

                <h2 class="section-title mb-1">
                    <?= e($heading) ?>
                </h2>

                <p class="text-muted mb-0">
                    <?= count($foods) ?> <?= count($foods) === 1 ? 'dish' : 'dishes' ?> available
                </p>

            </div>

            <div class="col-md-6 mt-3 mt-md-0">

                <label class="visually-hidden" for="menuSearch">
                    Search food by name
                </label>

                <input
                    id="menuSearch"
                    class="form-control"
                    type="search"
                    placeholder="Search food by name..."
                    autocomplete="off"
                    aria-controls="foodGrid"
                >

            </div>

        </div>

        <!-- FOOD CARDS -->
        <div class="row g-4" id="foodGrid">

            <?php foreach ($foods as $food): ?>
                <?php
                $foodName = (string) $food['name'];
                $searchName = function_exists('mb_strtolower')
                    ? mb_strtolower($foodName, 'UTF-8')
                    : strtolower($foodName);
                ?>

                <div
                    class="col-sm-6 col-lg-4 col-xl-3"
                    data-food-card
                    data-food-name="<?= e($searchName) ?>"
                >

                    <article class="food-card h-100">

                        <!-- FOOD IMAGE -->
                        <img
                            src="<?= e(food_image($food['image'])) ?>"
                            alt="<?= e($foodName) ?>"
                            loading="lazy"
                            decoding="async"
                        >

                        <div class="card-body">

                            <!-- CATEGORY AND POPULAR BADGE -->
                            <div class="d-flex justify-content-between align-items-start gap-2">

                                <span class="section-kicker">
                                    <?= e($food['category_name']) ?>
                                </span>

                                <?php if ((int) $food['is_popular'] === 1): ?>
                                    <span class="badge text-bg-warning">
                                        Popular
                                    </span>
                                <?php endif; ?>

                            </div>

                            <!-- FOOD NAME -->
                            <h5 class="mt-2">
                                <?= e($foodName) ?>
                            </h5>

                            <!-- FOOD DESCRIPTION -->
                            <p class="small text-muted">
                                <?= e(
                                    mb_strimwidth(
                                        (string) ($food['description'] ?? ''),
                                        0,
                                        100,
                                        '…',
                                        'UTF-8'
                                    )
                                ) ?>
                            </p>

                            <!-- PRICE AND ADD TO CART -->
                            <div class="d-flex justify-content-between align-items-center gap-2">

                                <span class="food-price">
                                    <?= money($food['price']) ?>
                                </span>

                                <form method="post" action="cart.php">
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="add"
                                    >

                                    <input
                                        type="hidden"
                                        name="food_id"
                                        value="<?= (int) $food['id'] ?>"
                                    >

                                    <button
                                        class="btn btn-sm btn-gold"
                                        type="submit"
                                    >
                                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                        Add
                                    </button>

                                </form>

                            </div>

                        </div>

                    </article>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- DATABASE EMPTY STATE -->
        <?php if (!$foods): ?>
            <div class="empty-state" role="status">
                No available dishes in this selection yet.
            </div>
        <?php endif; ?>

        <!-- SEARCH EMPTY MESSAGE -->
        <div
            id="searchEmpty"
            class="empty-state"
            style="display: none;"
            role="status"
            aria-live="polite"
        >
            No matching dishes found.
        </div>

    </div>
</section>

<!-- MENU SEARCH SCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('menuSearch');
    const foodCards = document.querySelectorAll('[data-food-card]');
    const searchEmpty = document.getElementById('searchEmpty');

    if (!searchInput || !searchEmpty) {
        return;
    }

    searchInput.addEventListener('input', function () {
        const searchValue = this.value.trim().toLocaleLowerCase();
        let visibleCount = 0;

        foodCards.forEach(function (card) {
            const foodName = (card.dataset.foodName || '').toLocaleLowerCase();
            const matches = foodName.includes(searchValue);

            card.hidden = !matches;

            if (matches) {
                visibleCount++;
            }
        });

        searchEmpty.style.display =
            foodCards.length > 0 && visibleCount === 0
                ? 'block'
                : 'none';
    });
});
</script>

<?php
// Include the shared site footer.
require __DIR__ . '/includes/footer.php';
?>