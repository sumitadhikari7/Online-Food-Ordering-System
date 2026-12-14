<?php $map = storefront_map_urls($location); ?>
<section class="location-card" aria-label="<?= te('Find us') ?>">
    <div class="location-copy">
        <h2><?= te($location ? 'Find us' : 'Explore our area') ?></h2>
        <p><?= $location ? e($location['address']) : te(SITE_ADDRESS) ?></p>
        <a class="btn btn-outline btn-sm" href="<?= e($map['link']) ?>" target="_blank" rel="noopener"><?= icon('external') ?> <?= te('Open in OpenStreetMap') ?></a>
    </div>
    <iframe title="<?= te('Location map') ?>" src="<?= e($map['embed']) ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
</section>
