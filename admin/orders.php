<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/live_orders.php';
header('Cache-Control: no-store');
$liveOrderChannels = ['private-admin-orders'];
$liveOrderPrefix = '../';

$statuses = ['pending', 'processing', 'completed', 'cancelled'];

$filter = (isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], $statuses, true)) ? $_GET['status'] : '';
$self = 'orders.php' . ($filter !== '' ? '?status=' . $filter : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedFilter = post_text('filter');
    $self = 'orders.php' . (in_array($postedFilter, $statuses, true) ? '?status=' . $postedFilter : '');
    require_csrf($self);

    $orderId = (int)post_text('order_id');
    $status  = post_text('status');
    if ($orderId > 0 && in_array($status, $statuses, true)) {
        $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $orderId);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        flash('success', 'Order #' . $orderId . ' is now ' . strtolower(status_label($status)) . '.');
        if ($changed) {
            session_write_close();
            publish_order_change($orderId);
        }
    }
    redirect($self);
}

$counts = array_fill_keys($statuses, 0);
$result = $conn->query('SELECT status, COUNT(*) AS c FROM orders GROUP BY status');
while ($row = $result->fetch_assoc()) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int)$row['c'];
    }
}

$sql = 'SELECT o.id, o.name, o.phone, o.address, o.order_time, o.status, '
     . '(SELECT COALESCE(SUM(price * quantity), 0) FROM order_items WHERE order_id = o.id) AS total '
     . 'FROM orders o';
if ($filter !== '') {
    $sql .= ' WHERE o.status = ?';
}
$sql .= ' ORDER BY o.id DESC LIMIT 100';
$stmt = $conn->prepare($sql);
if ($filter !== '') {
    $stmt->bind_param('s', $filter);
}
$stmt->execute();
$result = $stmt->get_result();
$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();

$itemsByOrder = [];
if ($orders) {
    $ids = implode(',', array_map('intval', array_column($orders, 'id'))); // integers only
    $result = $conn->query("SELECT order_id, food_name, quantity, price FROM order_items WHERE order_id IN ($ids) ORDER BY iid");
    while ($row = $result->fetch_assoc()) {
        $itemsByOrder[(int)$row['order_id']][] = $row;
    }
}

$adminTitle = 'Orders';
$adminActive = 'orders';
include __DIR__ . '/includes/header.php';
?>

<div class="admin-title">
    <h1>Orders</h1>
</div>

<div data-live-orders data-channels="private-admin-orders" data-pending-count="<?= (int)$counts['pending'] ?>">
<nav class="chips" aria-label="Filter orders by status">
    <a class="chip<?= $filter === '' ? ' is-active' : '' ?>" href="orders.php">All (<?= array_sum($counts) ?>)</a>
    <?php foreach ($statuses as $s): ?>
        <a class="chip<?= $filter === $s ? ' is-active' : '' ?>" href="orders.php?status=<?= e($s) ?>"><?= e(status_label($s)) ?> (<?= (int)$counts[$s] ?>)</a>
    <?php endforeach; ?>
</nav>

<?php if (!$orders): ?>
    <div class="empty" style="margin-top:1rem">
        <?= icon('bag') ?>
        <h2>No orders here yet</h2>
        <p><?= $filter !== '' ? 'No orders have this status right now.' : 'New orders will appear here as soon as customers check out.' ?></p>
    </div>
<?php endif; ?>

<div class="order-list" style="margin-top:1.25rem">
    <?php foreach ($orders as $order): ?>
        <?php $lines = isset($itemsByOrder[(int)$order['id']]) ? $itemsByOrder[(int)$order['id']] : []; ?>
        <article class="ticket">
            <div class="ticket-head">
                <span>Order #<?= (int)$order['id'] ?></span>
                <span class="badge badge-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span>
            </div>
            <div class="ticket-body">
                <div class="order-meta">
                    <span><strong><?= e($order['name']) ?></strong></span>
                    <span><?= icon('phone') ?> <a href="tel:<?= e($order['phone']) ?>"><?= e($order['phone']) ?></a></span>
                    <span><?= icon('clock') ?> <?= e(format_order_time($order['order_time'])) ?></span>
                    <span><?= icon('pin') ?> <?= e($order['address']) ?></span>
                </div>

                <?php if ($lines): ?>
                    <ul class="ticket-lines">
                        <?php foreach ($lines as $line): ?>
                            <li>
                                <span><span class="qty"><?= (int)$line['quantity'] ?> &times;</span><?= e($line['food_name']) ?></span>
                                <span><?= e(money($line['price'] * $line['quantity'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="muted">No items are recorded for this order.</p>
                <?php endif; ?>

                <div class="ticket-total"><span>Total</span><span><?= e(money($order['total'])) ?></span></div>

                <form class="status-form" method="post" action="orders.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                    <input type="hidden" name="filter" value="<?= e($filter) ?>">
                    <label for="status-<?= (int)$order['id'] ?>">Change status</label>
                    <select id="status-<?= (int)$order['id'] ?>" name="status" data-autosubmit>
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= e($s) ?>"<?= $order['status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="btn btn-dark btn-sm">Save</button></noscript>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php if (count($orders) === 100): ?>
    <p class="muted" style="margin-top:1rem">Showing the 100 most recent orders.</p>
<?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
