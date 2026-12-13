<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';

$cat = (isset($_GET['cat']) && is_string($_GET['cat'])) ? $_GET['cat'] : '';
if (!in_array($cat, CATEGORIES, true)) {
    $cat = '';
}
$q = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
preg_match('/^.{0,60}/su', $q, $queryText);
$q = $queryText[0] ?? '';

$sql = 'SELECT id, name, description, price, photo, availability, category FROM foods WHERE 1 = 1';
$types = '';
$params = [];
if ($cat === 'Specials') {
    $sql .= " AND (category = 'Specials' OR category = '')";
} elseif ($cat !== '') {
    $sql .= ' AND category = ?';
    $types .= 's';
    $params[] = $cat;
}
if ($q !== '' && $siteLanguage === 'en') {
    $sql .= ' AND (name LIKE ? OR description LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $types .= 'ss';
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY (availability = 'available') DESC, id ASC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$groups = array_fill_keys(CATEGORIES, []);
$found = 0;
while ($row = $result->fetch_assoc()) {
    if ($q !== '' && $siteLanguage === 'ne') {
        $description = (string)$row['description'];
        if (stripos($row['name'], $q) === false && stripos($description, $q) === false
            && stripos(t($row['name']), $q) === false && stripos(t($description), $q) === false) {
            continue;
        }
    }
    $groups[food_category($row)][] = $row;
    $found++;
}
$stmt->close();

$counts = category_counts($conn);
$filtered = ($cat !== '' || $q !== '');
$back = 'menu.php' . ($filtered ? '?' . http_build_query(array_filter(['cat' => $cat, 'q' => $q], 'strlen')) : '');

$pageTitle = t('Menu');
$active = 'menu';
$metaDescription = t('Our menu') . ' - ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1><?= te('Our menu') ?></h1>
        <p><?= te('Freshly made, ready to be on its way to you.') ?></p>
    </div>
</section>

<div class="wrap">
    <div class="toolbar">
        <nav class="chips" aria-label="<?= te('Menu categories') ?>">
            <a class="chip<?= $cat === '' ? ' is-active' : '' ?>" href="menu.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>"<?= $cat === '' ? ' aria-current="true"' : '' ?>><?= te('All') ?></a>
            <?php foreach ($counts as $name => $total): ?>
                <?php if ($total > 0): ?>
                    <a class="chip<?= $cat === $name ? ' is-active' : '' ?>"
                       href="menu.php?<?= e(http_build_query(array_filter(['cat' => $name, 'q' => $q], 'strlen'))) ?>"
                       <?= $cat === $name ? 'aria-current="true"' : '' ?>><?= te($name) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <form class="search" method="get" action="menu.php" role="search">
            <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
            <label class="visually-hidden" for="q"><?= te('Search the menu') ?></label>
            <?= icon('search') ?>
            <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="<?= te('Search the menu') ?>" maxlength="60" autocomplete="off">
        </form>
    </div>

    <?php if ($filtered): ?>
        <p class="muted">
            <?= te($found === 1 ? '{count} dish found' : '{count} dishes found', ['{count}' => $found]) ?><?= $q !== '' ? te(' for “{query}”', ['{query}' => $q]) : '' ?><?= $cat !== '' ? te(' in {category}', ['{category}' => t($cat)]) : '' ?>.
            <a href="menu.php"><?= te('Clear filters') ?></a>
        </p>
    <?php endif; ?>

    <?php if ($found === 0): ?>
        <div class="empty" style="margin-top:1.5rem">
            <?= icon('utensils') ?>
            <h2><?= te('Nothing matches yet') ?></h2>
            <p><?= te($filtered ? 'Try a different search or category.' : 'The menu is being prepared. Please check back soon.') ?></p>
            <?php if ($filtered): ?><a class="btn btn-dark" href="menu.php"><?= te('Show the full menu') ?></a><?php endif; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($groups as $groupName => $dishes): ?>
        <?php if (!$dishes) { continue; } ?>
        <section class="menu-group" aria-labelledby="cat-<?= e(strtolower(str_replace(' ', '-', $groupName))) ?>">
            <h2 id="cat-<?= e(strtolower(str_replace(' ', '-', $groupName))) ?>"><?= te($groupName) ?> <small><?= count($dishes) ?></small></h2>
            <div class="dish-grid">
                <?php foreach ($dishes as $dish): ?>
                    <?php
                    $out = $dish['availability'] !== 'available';
                    $dishLabel = ['{dish}' => t($dish['name'])];
                    ?>
                    <article id="dish-<?= (int)$dish['id'] ?>" class="dish<?= $out ? ' is-out' : '' ?>">
                        <div class="dish-photo">
                            <?= food_photo($dish['photo']) ?>
                            <?php if ($out): ?><span class="badge-out"><?= te('Sold out') ?></span><?php endif; ?>
                        </div>
                        <div class="dish-body">
                            <h3><?= te($dish['name']) ?></h3>
                            <?php if (trim((string)$dish['description']) !== ''): ?>
                                <p class="dish-desc"><?= te($dish['description']) ?></p>
                            <?php endif; ?>
                            <div class="dish-foot">
                                <span class="price"><?= e(money($dish['price'])) ?></span>
                                <form class="add-form" action="cart.php" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="food_id" value="<?= (int)$dish['id'] ?>">
                                    <input type="hidden" name="back" value="<?= e($back) ?>">
                                    <div class="stepper">
                                        <button type="button" data-step="-1" aria-label="<?= te('One less {dish}', $dishLabel) ?>"<?= $out ? ' disabled' : '' ?>><?= icon('minus') ?></button>
                                        <input type="number" name="quantity" value="1" min="1" max="<?= (int)MAX_QTY ?>" inputmode="numeric" aria-label="<?= te('Quantity of {dish}', $dishLabel) ?>"<?= $out ? ' disabled' : '' ?>>
                                        <button type="button" data-step="1" aria-label="<?= te('One more {dish}', $dishLabel) ?>"<?= $out ? ' disabled' : '' ?>><?= icon('plus') ?></button>
                                    </div>
                                    <button class="btn btn-primary btn-sm" type="submit"<?= $out ? ' disabled' : '' ?>><?= te($out ? 'Unavailable' : 'Add to cart') ?></button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
