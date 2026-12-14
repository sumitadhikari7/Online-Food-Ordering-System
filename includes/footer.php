</main>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-about">
            <a class="brand" href="index.php" aria-label="<?= te('{brand} home', ['{brand}' => SITE_NAME]) ?>">
                <img class="brand-mark" src="assets/media/bhokluma-mark.png" width="52" height="52" alt="">
            </a>
            <p><?= te(SITE_TAGLINE) ?>. <?= te('Freshly made and brought to your door.') ?></p>
        </div>

        <div>
            <h2 class="footer-title"><?= te('Get in touch') ?></h2>
            <ul class="footer-list">
                <li><?= icon('pin') ?><a href="contact.php"><?= te('Find us') ?></a></li>
                <li><?= icon('mail') ?><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></li>
                <li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', SITE_PHONE)) ?>"><?= e(SITE_PHONE) ?></a></li>
            </ul>
        </div>

        <div>
            <h2 class="footer-title"><?= te('Explore') ?></h2>
            <ul class="footer-list footer-links">
                <li><a href="menu.php"><?= te('Menu') ?></a></li>
                <li><a href="view_order.php"><?= te('Track your order') ?></a></li>
                <li><a href="gallery.php"><?= te('Gallery') ?></a></li>
                <li><a href="about.php"><?= te('About us') ?></a></li>
                <li><a href="contact.php"><?= te('Contact') ?></a></li>
            </ul>
        </div>
    </div>
    <div class="wrap footer-base">
        <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. <?= te('All rights reserved.') ?></p>
        <a href="admin/login.php"><?= te('Admin login') ?></a>
    </div>
</footer>

<script src="assets/js/main.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/main.js') ?: 1) ?>" defer></script>
<?php include __DIR__ . '/live_orders_scripts.php'; ?>
</body>
</html>
