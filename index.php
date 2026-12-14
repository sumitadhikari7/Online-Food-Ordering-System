<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';
require_once __DIR__ . '/includes/location.php';
require_once __DIR__ . '/includes/reviews.php';

$showcase = $conn->query("SELECT name, price, photo, category FROM foods WHERE availability = 'available'
    ORDER BY id DESC LIMIT 20");
$featured = [];
while ($dish = $showcase->fetch_assoc()) {
    if (photo_src($dish['photo']) !== '') {
        $featured[] = $dish;
    }
    if (count($featured) === 3) {
        break;
    }
}
$location = storefront_location($conn);
$reviews = published_reviews($conn);
$examples = !$reviews;
if ($examples) {
    $reviews = [
        ['display_name' => 'Anjali Sharma', 'rating' => 5, 'review_text' => 'The momo arrived warm, and the tomato achar had just the right heat.'],
        ['display_name' => 'Rohit Thapa', 'rating' => 4, 'review_text' => 'The fried rice made an easy lunch. I would order it again.'],
    ];
}
$pageTitle = SITE_NAME;
$active = 'home';
$pageClass = 'home-page';
$metaDescription = SITE_NAME . ' - ' . t('Delicious food, delivered to your door.') . ' ' . t('Browse the menu, order online and track your order.');
include __DIR__ . '/includes/header.php';
?>

<section class="home-hero">
    <div class="wrap home-hero-grid">
        <div class="home-hero-copy">
            <span class="hero-location"><?= icon('pin') ?> <?= $location ? e($location['address']) : te(SITE_ADDRESS) ?></span>
            <h1><?= te('Big cravings.') ?><br><em><?= te('Bold flavors.') ?></em></h1>
            <p><?= te('Freshly prepared meals and drinks, delivered right to your door.') ?></p>
            <div class="hero-actions">
                <a class="btn home-primary" href="menu.php"><?= te('Explore the menu') ?> <?= icon('arrow-right') ?></a>
                <a class="btn home-secondary" href="view_order.php"><?= te('Track your order') ?></a>
            </div>
        </div>
        <div class="hero-display">
            <figure class="home-hero-photo">
                <img src="assets/media/momo-hero.webp" alt="<?= te('Steamed momo with tomato achar') ?>" fetchpriority="high">
                <figcaption><strong><?= te('Momo') ?></strong><span><?= te('with tomato achar') ?></span></figcaption>
            </figure>
        </div>
    </div>
</section>

<?php if ($featured): ?>
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2><?= te('On the menu') ?></h2>
            <a class="btn btn-outline btn-sm" href="menu.php"><?= te('See the full menu') ?> <?= icon('arrow-right') ?></a>
        </div>
        <div class="home-featured">
            <?php foreach ($featured as $dish): ?>
                <a class="home-dish" href="menu.php?<?= e(http_build_query(['cat' => food_category($dish), 'q' => $dish['name']])) ?>">
                    <?= food_photo($dish['photo']) ?>
                    <div class="home-dish-caption">
                        <div><span><?= te(food_category($dish)) ?></span><h3><?= te($dish['name']) ?></h3></div>
                        <strong><?= e(money($dish['price'])) ?></strong>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section home-kitchen">
    <div class="wrap">
        <div class="kitchen-feature" data-kitchen-feature>
            <video class="kitchen-film" muted loop playsinline preload="none" poster="assets/media/kitchen-stage.webp"
                   aria-hidden="true">
                <source src="assets/media/kitchen-film.mp4" type="video/mp4">
            </video>
            <div class="kitchen-copy">
                <h2><?= te('From the kitchen') ?></h2>
                <p><?= te('From a quick lunch to an evening craving, find something worth looking forward to.') ?></p>
                <a class="btn btn-outline btn-sm" href="gallery.php"><?= te('See the gallery') ?> <?= icon('arrow-right') ?></a>
            </div>
            <button class="kitchen-toggle btn btn-sm" type="button" hidden
                    data-play="<?= te('Play video') ?>" data-pause="<?= te('Pause video') ?>"><?= te('Play video') ?></button>
        </div>
    </div>
</section>

<section class="section home-reviews">
    <div class="wrap">
        <div class="section-head">
            <h2><?= te($examples ? 'Review examples' : 'What customers say') ?></h2>
            <a class="btn btn-outline btn-sm" href="review.php"><?= te('Write a review') ?> <?= icon('arrow-right') ?></a>
        </div>
        <?php if ($examples): ?><p class="muted"><?= te('Fictional examples. Customer reviews will appear here once approved.') ?></p><?php endif; ?>
        <div class="quote-grid">
            <?php foreach ($reviews as $review): ?>
                <blockquote class="quote home-quote">
                    <p class="review-rating" aria-label="<?= (int)$review['rating'] ?>/5"><?= str_repeat('★', (int)$review['rating']) ?><span><?= str_repeat('☆', 5 - (int)$review['rating']) ?></span></p>
                    <p><?= $examples ? te($review['review_text']) : e($review['review_text']) ?></p>
                    <footer><cite><?= $examples ? te($review['display_name']) : e($review['display_name']) ?></cite></footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
        <?php include __DIR__ . '/includes/location_card.php'; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
