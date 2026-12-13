<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';

// Up to three available dishes that have a photo, for the hero.
$hero = [];
$result = $conn->query("SELECT name, price, photo FROM foods WHERE availability = 'available' ORDER BY id DESC LIMIT 12");
while ($row = $result->fetch_assoc()) {
    if (photo_src($row['photo']) !== '') {
        $hero[] = $row;
    }
    if (count($hero) === 3) {
        break;
    }
}
$counts = category_counts($conn);

$reviews = [
    ['Cristiano Ronaldo', 'The food was absolutely delicious and the delivery was super quick!'],
    ['Vinicius Jr.',      'Great service and really tasty dishes. Will order again!'],
    ['Arda Guler',        'Loved the presentation and the flavors were amazing. 5 stars.'],
];

$pageTitle = SITE_NAME;
$active = 'home';
$metaDescription = SITE_NAME . ' - ' . t('Delicious food, delivered to your door.') . ' ' . t('Browse the menu, order online and track your order.');
include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="wrap hero-grid">
        <div>
            <h1><?= te('Delicious food, delivered to your door.') ?></h1>
            <p class="hero-lead"><?= te('Order now and enjoy your meal.') ?></p>
            <div class="hero-actions">
                <a class="btn btn-dark" href="menu.php"><?= te('Order now') ?></a>
                <a class="btn btn-outline" href="view_order.php"><?= te('Track your order') ?></a>
            </div>
        </div>

        <?php if ($hero): ?>
            <div class="collage collage-<?= count($hero) ?>">
                <?php foreach ($hero as $i => $dish): ?>
                    <figure class="c<?= $i + 1 ?>">
                        <?= food_photo($dish['photo'], t($dish['name']), false, true) ?>
                        <figcaption>
                            <span><?= te($dish['name']) ?></span>
                            <span class="price-tag"><?= e(money($dish['price'])) ?></span>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2><?= te('Discover great meals and beverages') ?></h2>
            <a class="btn btn-outline btn-sm" href="menu.php"><?= te('See the full menu') ?></a>
        </div>
        <div class="cat-grid">
            <?php foreach ($counts as $name => $total): ?>
                <?php if ($total > 0): ?>
                    <a class="cat-tile" href="menu.php?cat=<?= urlencode($name) ?>">
                        <strong><?= te($name) ?></strong>
                        <span><?= te($total === 1 ? '{count} dish' : '{count} dishes', ['{count}' => $total]) ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-sand">
    <div class="wrap">
        <div class="section-head"><h2><?= te('How ordering works') ?></h2></div>
        <ol class="steps">
            <li class="step">
                <span class="step-num" aria-hidden="true">1</span>
                <div><h3><?= te('Pick your dishes') ?></h3><p><?= te('Browse the menu and add what you like to your cart.') ?></p></div>
            </li>
            <li class="step">
                <span class="step-num" aria-hidden="true">2</span>
                <div><h3><?= te('Tell us where to deliver') ?></h3><p><?= te('Enter your name, address and phone number. No account needed.') ?></p></div>
            </li>
            <li class="step">
                <span class="step-num" aria-hidden="true">3</span>
                <div><h3><?= te('Follow your order') ?></h3><p><?= te('Use your name and phone number any time to see its status.') ?></p></div>
            </li>
        </ol>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head"><h2><?= te('What customers say') ?></h2></div>
        <div class="quote-grid">
            <?php foreach ($reviews as $review): ?>
                <blockquote class="quote">
                    <p><?= te($review[1]) ?></p>
                    <footer>
                        <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($review[0], 0, 1))) ?></span>
                        <cite><?= e($review[0]) ?></cite>
                    </footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
