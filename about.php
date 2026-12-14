<?php
require_once __DIR__ . '/includes/storefront.php';

$pageTitle = t('About us');
$active = 'about';
$metaDescription = t('Freshly prepared meals and drinks, delivered right to your door.');
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1><?= te('About us') ?></h1>
        <p><?= te('Good food should never be out of reach.') ?></p>
    </div>
</section>

<div class="wrap section">
    <div class="about-editorial">
        <div class="prose">
            <p><?= te('We prepare fresh meals and drinks for delivery, whether you’re ordering a quick lunch, dinner for the family, or a snack.') ?></p>
            <p><?= te('Our kitchen makes familiar favorites and fusion dishes with carefully selected ingredients. We pack each order carefully so it travels well and is ready to enjoy when it arrives.') ?></p>
            <p><?= te('You can browse the menu, order online, and check the status of your delivery from the same site.') ?></p>
        </div>
        <figure class="about-kitchen">
            <img src="assets/media/kitchen.webp" alt="<?= te('Chef finishing a dish in a wok') ?>" loading="lazy" width="1440" height="810">
            <figcaption><?= te('From the kitchen') ?></figcaption>
        </figure>
    </div>

    <div class="features">
        <div class="feature">
            <?= icon('shield') ?>
            <h3><?= te('Carefully selected ingredients') ?></h3>
            <p><?= te('Quality comes first in every dish we make.') ?></p>
        </div>
        <div class="feature">
            <?= icon('chef') ?>
            <h3><?= te('Prepared by experienced chefs') ?></h3>
            <p><?= te('Hygienically made and packaged with care.') ?></p>
        </div>
        <div class="feature">
            <?= icon('truck') ?>
            <h3><?= te('Fast delivery') ?></h3>
            <p><?= te('Straight to your doorstep, while it is fresh.') ?></p>
        </div>
        <div class="feature">
            <?= icon('tag') ?>
            <h3><?= te('Friendly and affordable') ?></h3>
            <p><?= te('Simple, delicious meals at fair prices.') ?></p>
        </div>
    </div>
</div>

<section class="section section-sand">
    <div class="wrap cta-band">
        <h2><?= te('Ready to order?') ?></h2>
        <a class="btn btn-primary" href="menu.php"><?= te('Browse the menu') ?></a>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
