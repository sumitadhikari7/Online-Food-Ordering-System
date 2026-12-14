<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';
require_once __DIR__ . '/includes/location.php';
require_once __DIR__ . '/includes/reviews.php';

$heroSlides = [
    'momo' => ['title' => 'Momo', 'pattern' => 'momos?|मोमो', 'dish' => null],
    'burger' => ['title' => 'Burger', 'pattern' => 'burgers?|बर्गर', 'dish' => null],
    'pizza' => ['title' => 'Pizza', 'pattern' => 'pizzas?|पिज्जा|पिज़्ज़ा', 'dish' => null],
];
$offerings = $conn->query("SELECT id, name, price, availability, category FROM foods
    ORDER BY (availability = 'available') DESC, id");
foreach ($offerings as $offering) {
    foreach ($heroSlides as $key => $slide) {
        if (!$slide['dish'] && preg_match('/(?<![\p{L}\p{N}])(?:' . $slide['pattern'] . ')(?![\p{L}\p{N}])/iu', $offering['name'])) {
            $heroSlides[$key]['dish'] = $offering;
        }
    }
}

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
$categories = array_keys(array_filter(category_counts($conn)));
$location = storefront_location($conn);
$reviews = published_reviews($conn);
$pageTitle = SITE_NAME;
$active = 'home';
$pageClass = 'home-page';
$metaDescription = SITE_NAME . ' - ' . t('Delicious food, delivered to your door.') . ' ' . t('Browse the menu, order online and track your order.');
include __DIR__ . '/includes/header.php';
?>

<section class="home-hero" data-hero-carousel aria-label="<?= te('Featured dishes') ?>">
    <h1 class="visually-hidden"><?= te('Big cravings.') ?> <?= te('Bold flavors.') ?></h1>
    <div class="wrap hero-controls-wrap" data-hero-controls hidden>
        <div class="hero-controls">
            <button class="hero-rotate" type="button" data-hero-rotate
                    data-play="<?= te('Play slideshow') ?>" data-pause="<?= te('Pause slideshow') ?>">
                <span data-hero-play><?= icon('play') ?></span>
                <span data-hero-pause hidden><?= icon('pause') ?></span>
            </button>
            <?php foreach ($heroSlides as $key => $slide): ?>
                <button class="hero-step" type="button" data-hero-step aria-controls="hero-<?= e($key) ?>"
                        aria-label="<?= te('Show {dish}', ['{dish}' => t($slide['title'])]) ?>"
                        <?= $key === 'momo' ? 'aria-current="true"' : '' ?>></button>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="hero-track" data-hero-track>
        <?php foreach ($heroSlides as $key => $slide): ?>
            <?php
            $first = $key === 'momo';
            $dish = $slide['dish'];
            $title = $dish['name'] ?? $slide['title'];
            $available = $dish && $dish['availability'] === 'available';
            $menuLink = $dish ? 'menu.php?' . http_build_query(['cat' => food_category($dish)]) . '#dish-' . (int)$dish['id'] : 'menu.php';
            ?>
            <article class="hero-slide" id="hero-<?= e($key) ?>" data-hero-slide aria-labelledby="hero-title-<?= e($key) ?>"
                     <?= $first ? '' : 'hidden inert' ?>>
                <img class="home-hero-image" src="assets/media/hero-<?= e($key) ?>.webp" alt=""
                     <?= $first ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>>
                <div class="wrap home-hero-content">
                    <div class="home-hero-copy">
                        <a class="hero-location" href="#visit"><?= icon('pin') ?> <?= $location ? e($location['address']) : te(SITE_ADDRESS) ?></a>
                        <h2 class="hero-title" id="hero-title-<?= e($key) ?>"><?= te($title) ?></h2>
                        <?php if ($available): ?>
                            <p class="hero-price"><?= e(money($dish['price'])) ?></p>
                        <?php elseif ($dish): ?>
                            <p class="hero-price"><?= te('Sold out') ?></p>
                        <?php endif; ?>
                        <div class="hero-actions">
                            <a class="btn home-primary" href="<?= e($menuLink) ?>"><?= te($available ? 'Order now' : 'View menu') ?> <?= icon('arrow-right') ?></a>
                            <a class="btn home-secondary" href="view_order.php"><?= te('Track your order') ?></a>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($categories || $featured): ?>
<section class="section home-menu">
    <div class="wrap">
        <?php if ($categories): ?>
        <nav class="home-categories" aria-label="<?= te('Menu categories') ?>">
            <?php foreach ($categories as $category): ?>
                <a href="menu.php?<?= e(http_build_query(['cat' => $category])) ?>"><?= te($category) ?> <?= icon('arrow-right') ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <?php if ($featured): ?>
        <div class="section-head">
            <h2><?= te('On the menu') ?></h2>
            <a class="section-link" href="menu.php"><?= te('See the full menu') ?> <?= icon('arrow-right') ?></a>
        </div>
        <div class="home-featured">
            <?php foreach ($featured as $dish): ?>
                <a class="home-dish" href="menu.php?<?= e(http_build_query(['cat' => food_category($dish), 'q' => $dish['name']])) ?>">
                    <div class="home-dish-photo"><?= food_photo($dish['photo']) ?></div>
                    <div class="home-dish-caption">
                        <span class="home-dish-category"><?= te(food_category($dish)) ?></span>
                        <h3><?= te($dish['name']) ?></h3>
                        <div class="home-dish-foot"><strong><?= e(money($dish['price'])) ?></strong><?= icon('arrow-right') ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<section class="section home-kitchen">
    <div class="wrap">
        <div class="kitchen-feature" data-kitchen-feature>
            <div class="kitchen-copy">
                <h2><?= te('From the kitchen') ?></h2>
                <p><?= te('From a quick lunch to an evening craving, find something worth looking forward to.') ?></p>
                <a class="btn btn-outline btn-sm" href="gallery.php"><?= te('See the gallery') ?> <?= icon('arrow-right') ?></a>
            </div>
            <div class="kitchen-media">
                <video class="kitchen-film" muted loop playsinline preload="none" poster="assets/media/kitchen-stage.webp" aria-hidden="true">
                    <source src="assets/media/kitchen-film.mp4" type="video/mp4">
                </video>
                <button class="kitchen-toggle btn btn-sm" type="button" hidden
                        data-play="<?= te('Play video') ?>" data-pause="<?= te('Pause video') ?>"><?= te('Play video') ?></button>
            </div>
        </div>
    </div>
</section>

<section class="section home-reviews">
    <div class="wrap">
        <div class="section-head">
            <h2><?= te('What customers say') ?></h2>
            <a class="section-link" href="review.php"><?= te('Write a review') ?> <?= icon('arrow-right') ?></a>
        </div>
        <?php if ($reviews): ?>
        <div class="quote-grid">
            <?php foreach ($reviews as $review): ?>
                <blockquote class="quote home-quote">
                    <p class="review-rating" aria-label="<?= (int)$review['rating'] ?>/5"><?= str_repeat('★', (int)$review['rating']) ?><span><?= str_repeat('☆', 5 - (int)$review['rating']) ?></span></p>
                    <p><?= e($review['review_text']) ?></p>
                    <footer><cite><?= e($review['display_name']) ?></cite></footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <p class="home-review-empty"><?= icon('message') ?> <?= te('No customer reviews to show yet.') ?></p>
        <?php endif; ?>
    </div>
</section>

<div class="home-visit" id="visit">
    <div class="wrap">
        <?php include __DIR__ . '/includes/location_card.php'; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
