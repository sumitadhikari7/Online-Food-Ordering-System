<?php
/*
 * Shared top of every customer page.
 * Set these before including:  $pageTitle, $active, and optionally $pageClass, $metaDescription.
 */
$pageTitle       = isset($pageTitle) ? $pageTitle : SITE_NAME;
$active          = isset($active) ? $active : '';
$pageClass       = isset($pageClass) ? $pageClass : '';
$metaDescription ??= SITE_NAME . ' - ' . t(SITE_TAGLINE) . '. ' . t('Browse the menu, order online and track your order.');
$navItems = [
    'home'    => ['index.php',      'Home'],
    'menu'    => ['menu.php',       'Menu'],
    'gallery' => ['gallery.php',    'Gallery'],
    'about'   => ['about.php',      'About'],
    'contact' => ['contact.php',    'Contact'],
    'orders'  => ['view_order.php', 'Your orders'],
];
$cartItems = cart_count();
$languageTarget = $siteLanguage === 'ne' ? 'en' : 'ne';
$dark = $siteTheme === 'dark';
$themeLabel = $dark ? 'Enable light mode' : 'Enable dark mode';
$assetVersion = @filemtime(__DIR__ . '/../assets/css/style.css') ?: 1;
?>
<!DOCTYPE html>
<html lang="<?= e($siteLanguage) ?>" data-theme="<?= e($siteTheme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="<?= $dark ? '#171311' : '#FFB81C' ?>">
    <title><?= e($pageTitle) ?><?= $pageTitle === SITE_NAME ? '' : ' | ' . e(SITE_NAME) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='24' fill='%23FFB81C'/%3E%3Ctext x='50' y='70' font-size='58' text-anchor='middle'%3E%F0%9F%8D%9C%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&amp;family=Figtree:wght@400;500;600;700&amp;family=Noto+Sans+Devanagari:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int)$assetVersion ?>">
    <script>document.documentElement.className += ' js';</script>
</head>
<body class="storefront <?= e($pageClass) ?>">
<a class="skip-link" href="#main"><?= te('Skip to content') ?></a>

<header class="site-header">
    <div class="wrap header-bar">
        <a class="brand" href="index.php" aria-label="<?= te('{brand} home', ['{brand}' => SITE_NAME]) ?>">
            <span class="brand-dot" aria-hidden="true"></span><?= e(SITE_NAME) ?>
        </a>

        <nav id="site-nav" class="site-nav" aria-label="<?= te('Main navigation') ?>">
            <?php foreach ($navItems as $key => $item): ?>
                <a href="<?= e($item[0]) ?>"<?= $active === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= te($item[1]) ?></a>
            <?php endforeach; ?>
        </nav>

        <a class="preference-link language-link" href="<?= e(preference_url('lang', $languageTarget)) ?>"
           aria-label="<?= te($languageTarget === 'en' ? 'Switch to English' : 'Switch to Nepali') ?>"
           hreflang="<?= e($languageTarget) ?>"><span lang="<?= e($languageTarget) ?>"><?= $languageTarget === 'en' ? 'English' : 'नेपाली' ?></span></a>
        <a class="preference-link theme-link" href="<?= e(preference_url('theme', $dark ? 'light' : 'dark')) ?>"
           aria-label="<?= te($themeLabel) ?>" title="<?= te($themeLabel) ?>"
           data-light-label="<?= te('Enable light mode') ?>" data-dark-label="<?= te('Enable dark mode') ?>">
            <?= icon('moon', 'theme-moon') ?><?= icon('sun', 'theme-sun') ?>
        </a>

        <a class="cart-link<?= $active === 'cart' ? ' is-active' : '' ?>" href="view_cart.php"
           aria-label="<?= te($cartItems === 1 ? 'Cart, {count} item' : 'Cart, {count} items', ['{count}' => $cartItems]) ?>">
            <?= icon('cart') ?>
            <span class="cart-label"><?= te('Cart') ?></span>
            <?php if ($cartItems > 0): ?><span class="cart-badge"><?= (int)$cartItems ?></span><?php endif; ?>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?= te('Open menu') ?>"
                data-open-label="<?= te('Open menu') ?>" data-close-label="<?= te('Close menu') ?>">
            <?= icon('menu') ?>
        </button>
    </div>
</header>

<?php $flashes = function_exists('live_order_refresh_request') && live_order_refresh_request() ? [] : take_flashes(); ?>
<?php if ($flashes): ?>
    <div class="toasts" role="status" aria-live="polite">
        <?php foreach ($flashes as $f): ?>
            <div class="toast toast-<?= e($f['type']) ?>">
                <span><?= e($f['msg']) ?></span>
                <button type="button" class="toast-close" aria-label="<?= te('Dismiss message') ?>"><?= icon('x') ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="main">
