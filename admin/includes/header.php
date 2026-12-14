<?php
/* Shared top of every admin page. Set $adminTitle and $adminActive before including. */
$adminTitle  = isset($adminTitle) ? $adminTitle : 'Admin';
$adminActive = isset($adminActive) ? $adminActive : '';
$pendingCount = (int)$conn->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'pending'")->fetch_assoc()['c'];
$adminNav = [
    'dashboard' => ['index.php',     'Dashboard',  'grid'],
    'orders'    => ['orders.php',    'Orders',     'bag'],
    'menu'      => ['edit_menu.php', 'Menu items', 'list'],
    'add'       => ['add_menu.php',  'Add item',   'plus'],
    'messages'  => ['message.php',   'Messages',   'message'],
    'reviews'   => ['reviews.php',   'Reviews',    'message'],
    'location'  => ['location.php',  'Location',   'pin'],
];
$assetVersion = @filemtime(__DIR__ . '/../assets/admin.css') ?: 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminTitle) ?> | <?= e(SITE_NAME) ?> Admin</title>
    <link rel="icon" type="image/png" href="../assets/media/bhokluma-mark.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&amp;family=Figtree:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)(@filemtime(__DIR__ . '/../../assets/css/style.css') ?: 1) ?>">
    <link rel="stylesheet" href="assets/admin.css?v=<?= (int)$assetVersion ?>">
    <script>document.documentElement.className += ' js';</script>
</head>
<body class="admin">
<a class="skip-link" href="#main">Skip to content</a>
<div class="admin-shell">
    <header class="admin-top">
        <a class="brand" href="index.php" aria-label="<?= e(SITE_NAME) ?> Admin Dashboard"><img class="brand-mark" src="../assets/media/bhokluma-mark.png" width="52" height="52" alt=""> <small>Admin</small></a>
        <button class="side-toggle" type="button" aria-expanded="false" aria-controls="admin-nav" aria-label="Open menu"><?= icon('menu') ?></button>
    </header>

    <aside id="admin-nav" class="admin-side">
        <a class="brand" href="index.php" aria-label="<?= e(SITE_NAME) ?> Admin Dashboard"><img class="brand-mark" src="../assets/media/bhokluma-mark.png" width="52" height="52" alt=""> <small>Admin</small></a>
        <nav class="admin-nav" aria-label="Admin">
            <?php foreach ($adminNav as $key => $item): ?>
                <a href="<?= e($item[0]) ?>"<?= $adminActive === $key ? ' class="is-active" aria-current="page"' : '' ?>>
                    <?= icon($item[2]) ?><span><?= e($item[1]) ?></span>
                    <?php if ($key === 'orders'): ?><span class="nav-count" data-live-pending title="Pending orders"<?= $pendingCount === 0 ? ' hidden' : '' ?>><?= $pendingCount ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="side-foot">
            <a href="../index.php" target="_blank" rel="noopener"><?= icon('external') ?><span>View website</span></a>
            <a href="logout.php"><?= icon('logout') ?><span>Log out</span></a>
        </div>
    </aside>

    <?php $flashes = function_exists('live_order_refresh_request') && live_order_refresh_request() ? [] : take_flashes(); ?>
    <?php if ($flashes): ?>
        <div class="toasts" role="status" aria-live="polite">
            <?php foreach ($flashes as $f): ?>
                <div class="toast toast-<?= e($f['type']) ?>">
                    <span><?= e($f['msg']) ?></span>
                    <button type="button" class="toast-close" aria-label="Dismiss message"><?= icon('x') ?></button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <main id="main" class="admin-main">
