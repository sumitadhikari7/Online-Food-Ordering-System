<?php
// Some servers serve this index for /admin without adding the trailing slash.
// Make relative login redirects and asset links resolve from the admin directory.
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (is_string($requestPath) && str_ends_with($requestPath, '/admin')) {
    header('Location: admin/');
    exit;
}

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/live_orders.php';
header('Cache-Control: no-store');
$liveOrderChannels = ['private-admin-orders'];
$liveOrderPrefix = '../';

$counts = ['pending' => 0, 'processing' => 0, 'completed' => 0, 'cancelled' => 0];
$result = $conn->query('SELECT status, COUNT(*) AS c FROM orders GROUP BY status');
while ($row = $result->fetch_assoc()) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int)$row['c'];
    }
}
$totalOrders = array_sum($counts);

$sales = (float)$conn->query("SELECT COALESCE(SUM(oi.price * oi.quantity), 0) AS s FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled'")->fetch_assoc()['s'];
$menu = $conn->query("SELECT COUNT(*) AS total, COALESCE(SUM(availability = 'available'), 0) AS avail FROM foods")->fetch_assoc();
$messages = (int)$conn->query('SELECT COUNT(*) AS c FROM contact')->fetch_assoc()['c'];

$recent = [];
$result = $conn->query('SELECT o.id, o.name, o.status, o.order_time, (SELECT COALESCE(SUM(price * quantity), 0) FROM order_items WHERE order_id = o.id) AS total FROM orders o ORDER BY o.id DESC LIMIT 5');
while ($row = $result->fetch_assoc()) {
    $recent[] = $row;
}

$adminTitle = 'Dashboard';
$adminActive = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="admin-title">
    <h1>Dashboard</h1>
    <a class="btn btn-primary btn-sm" href="add_menu.php"><?= icon('plus') ?> Add menu item</a>
</div>

<div data-live-orders data-channels="private-admin-orders" data-pending-count="<?= (int)$counts['pending'] ?>">
<div class="stat-grid">
    <a class="stat" href="orders.php">
        <span class="stat-icon"><?= icon('bag') ?></span>
        <span class="stat-label">Total orders</span>
        <strong class="stat-value"><?= (int)$totalOrders ?></strong>
    </a>
    <a class="stat" href="orders.php?status=pending">
        <span class="stat-icon"><?= icon('clock') ?></span>
        <span class="stat-label">Waiting to be prepared</span>
        <strong class="stat-value"><?= (int)$counts['pending'] ?></strong>
    </a>
    <a class="stat" href="orders.php">
        <span class="stat-icon"><?= icon('tag') ?></span>
        <span class="stat-label">Sales (cancelled excluded)</span>
        <strong class="stat-value"><?= e(money($sales)) ?></strong>
    </a>
    <a class="stat" href="edit_menu.php">
        <span class="stat-icon"><?= icon('utensils') ?></span>
        <span class="stat-label">Menu items available</span>
        <strong class="stat-value"><?= (int)$menu['avail'] ?> <small>of <?= (int)$menu['total'] ?></small></strong>
    </a>
    <a class="stat" href="message.php">
        <span class="stat-icon"><?= icon('message') ?></span>
        <span class="stat-label">Customer messages</span>
        <strong class="stat-value"><?= (int)$messages ?></strong>
    </a>
</div>

<div class="dash-grid">
    <section class="card">
        <h2>Orders by status</h2>
        <?php foreach ($counts as $status => $count): ?>
            <?php $pct = $totalOrders > 0 ? round($count / $totalOrders * 100) : 0; ?>
            <div class="bar-row">
                <div class="bar-label"><span><?= e(status_label($status)) ?></span><strong><?= (int)$count ?></strong></div>
                <div class="bar" aria-hidden="true"><span class="bar-<?= e($status) ?>" style="width:<?= (int)$pct ?>%"></span></div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Recent orders</h2>
            <a href="orders.php">View all</a>
        </div>
        <?php if (!$recent): ?>
            <p class="muted">No orders yet. They will show up here as soon as customers check out.</p>
        <?php else: ?>
            <ul class="row-list">
                <?php foreach ($recent as $order): ?>
                    <li>
                        <span><strong>#<?= (int)$order['id'] ?></strong> <?= e($order['name']) ?></span>
                        <span class="row-end">
                            <?= e(money($order['total'])) ?>
                            <span class="badge badge-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
