<?php
require_once __DIR__ . '/includes/storefront.php';

// category => [file inside /gallery, caption]
$gallery = [
    'Starters'    => [['chicken wings.jpg', 'Chicken Wings'], ['momo.jpg', 'Momo']],
    'Main Course' => [['grilled chicken.jpg', 'Grilled Chicken'], ['fried rice.jpg', 'Fried Rice']],
    'Desserts'    => [['chocolate brownie.jpg', 'Chocolate Brownie'], ['cheese cake.jpg', 'Cheesecake']],
    'Beverages'   => [['fresh lemonade.jpg', 'Fresh Lemonade'], ['coffee.jpg', 'Coffee']],
    'Specials'    => [['biryani.jpg', 'Biryani'], ['pizza.jpg', 'Special Pizza']],
];

$photos = [];
foreach ($gallery as $category => $items) {
    foreach ($items as $item) {
        if (is_file(__DIR__ . '/gallery/' . $item[0])) {
            $photos[] = [
                'src'      => 'gallery/' . rawurlencode($item[0]),
                'title'    => $item[1],
                'category' => $category,
            ];
        }
    }
}

$pageTitle = t('Gallery');
$active = 'gallery';
$metaDescription = t('A look at what comes out of our kitchen.');
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1><?= te('Gallery') ?></h1>
        <p><?= te('A look at what comes out of our kitchen.') ?></p>
    </div>
</section>

<div class="wrap section">
    <?php if (!$photos): ?>
        <div class="empty">
            <?= icon('image') ?>
            <h2><?= te('No photos yet') ?></h2>
            <p><?= te('Photos will appear here once they are added to the gallery folder.') ?></p>
        </div>
    <?php else: ?>
        <div class="gallery" data-viewer-label="<?= te('Photo viewer') ?>" data-close-label="<?= te('Close viewer') ?>"
             data-previous-label="<?= te('Previous photo') ?>" data-next-label="<?= te('Next photo') ?>">
            <?php foreach ($photos as $photo): ?>
                <a href="<?= e($photo['src']) ?>" data-lightbox data-title="<?= te($photo['title']) ?>">
                    <figure>
                        <img src="<?= e($photo['src']) ?>" alt="" loading="lazy">
                        <figcaption><strong><?= te($photo['title']) ?></strong><small><?= te($photo['category']) ?></small></figcaption>
                    </figure>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
