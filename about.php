<?php
require_once __DIR__ . '/includes/storefront.php';

$pageTitle = t('About us');
$active = 'about';
$brand = ['{brand}' => SITE_NAME];
$metaDescription = t('About {brand}', $brand) . '. ' . t('Good food should never be out of reach.');
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1><?= te('About {brand}', $brand) ?></h1>
        <p><?= te('Good food should never be out of reach.') ?></p>
    </div>
</section>

<div class="wrap section">
    <div class="about-editorial">
        <div class="prose">
            <p><strong><?= te('Welcome to {brand}!', $brand) ?></strong> <?= te('At {brand}, we believe great food has the power to bring people together. Founded with a passion for flavor and a commitment to convenience, {brand} offers a wide range of freshly prepared meals and beverages delivered straight to your doorstep. Whether you’re craving a hearty lunch, a cozy dinner, or a quick snack, our diverse menu has something for everyone.', $brand) ?></p>
            <p><?= te('What sets us apart is our focus on quality. Every dish is made using carefully selected ingredients, hygienically prepared by experienced chefs, and packaged with care. We don’t just deliver food; we deliver a complete dining experience right at home. From traditional favorites to creative fusion options, {brand} is where taste meets innovation.', $brand) ?></p>
            <p><?= te('With fast delivery, friendly service, and affordable pricing, we aim to make your meal moments simple, delicious, and memorable. Your satisfaction is our priority, and we’re constantly evolving to serve you better. Join the {brand} family today.', $brand) ?></p>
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
