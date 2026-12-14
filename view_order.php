<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';
require_once __DIR__ . '/includes/live_orders.php';
header('Cache-Control: no-store');

$name = '';
$phone = '';
$error = '';
$searched = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('view_order.php');
    $name  = post_text('name');
    $phone = normalize_phone(post_text('phone'));
    if ($name === '' || !valid_phone($phone)) {
        unset($_SESSION['track'], $_SESSION['tracked_order_ids']);
        $error = t('Enter the name and phone number you used when you ordered.');
    } else {
        $searched = true;
        $_SESSION['track'] = ['name' => $name, 'phone' => $phone];
    }
} elseif (!empty($_SESSION['track']['name']) && !empty($_SESSION['track']['phone'])) {
    // Right after placing an order, or when coming back in the same session.
    $name  = $_SESSION['track']['name'];
    $phone = $_SESSION['track']['phone'];
    $searched = true;
}

$orders = [];
$itemsByOrder = [];
if ($searched) {
    $stmt = $conn->prepare('SELECT id, name, address, order_time, status FROM orders WHERE LOWER(name) = LOWER(?) AND phone = ? ORDER BY id DESC LIMIT 20');
    $stmt->bind_param('ss', $name, $phone);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    $stmt->close();

    if ($orders) {
        $ids = implode(',', array_map('intval', array_column($orders, 'id'))); // integers only
        $result = $conn->query("SELECT order_id, food_name, quantity, price FROM order_items WHERE order_id IN ($ids) ORDER BY iid");
        while ($row = $result->fetch_assoc()) {
            $itemsByOrder[(int)$row['order_id']][] = $row;
        }
    }
}

$liveOrderChannels = null;
if ($searched) {
    $trackedIds = array_map('intval', array_column($orders, 'id'));
    $_SESSION['tracked_order_ids'] = $trackedIds;
    $liveOrderChannels = array_map(static function ($id) {
        return 'private-order-' . $id;
    }, $trackedIds);
}

$steps = ['pending', 'processing', 'completed'];

$pageTitle = t('Track your order');
$active = 'orders';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1><?= te('Track your order') ?></h1>
        <p><?= te('Enter the name and phone number you gave at checkout.') ?></p>
    </div>
</section>

<div class="wrap section">
    <form class="card" method="post" action="view_order.php" style="max-width:44rem">
        <?= csrf_field() ?>
        <div class="field-row">
            <div class="field">
                <label for="name"><?= te('Name') ?></label>
                <input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="100" autocomplete="name" required>
            </div>
            <div class="field">
                <label for="phone"><?= te('Phone number') ?></label>
                <input type="tel" id="phone" name="phone" value="<?= e($phone) ?>" maxlength="20" inputmode="tel" autocomplete="tel" required>
            </div>
        </div>
        <?php if ($error): ?><p class="field-error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <button class="btn btn-dark" type="submit"><?= te('Check order') ?></button>
    </form>

    <?php if ($searched): ?>
    <div data-live-orders data-channels="<?= e(implode(' ', $liveOrderChannels)) ?>">
    <?php if ($searched && !$orders): ?>
        <div class="empty" style="margin-top:2rem">
            <?= icon('bag') ?>
            <h2><?= te('No orders found') ?></h2>
            <p><?= te('Check the spelling of your name and use the same phone number you entered at checkout.') ?></p>
            <a class="btn btn-primary" href="menu.php"><?= te('Browse the menu') ?></a>
        </div>
    <?php endif; ?>

    <?php if ($orders): ?>
        <div class="order-list">
            <?php foreach ($orders as $order): ?>
                <?php
                $lines = isset($itemsByOrder[(int)$order['id']]) ? $itemsByOrder[(int)$order['id']] : [];
                $orderTotal = 0;
                foreach ($lines as $line) {
                    $orderTotal += $line['price'] * $line['quantity'];
                }
                $pos = array_search($order['status'], $steps, true);
                ?>
                <article class="ticket">
                    <div class="ticket-head">
                        <span><?= te('Order #{id}', ['{id}' => (int)$order['id']]) ?></span>
                        <span class="badge badge-<?= e($order['status']) ?>"><?= te(status_label($order['status'])) ?></span>
                    </div>
                    <div class="ticket-body">
                        <div class="order-meta">
                            <span><?= icon('clock') ?> <?= te('Placed at {time}', ['{time}' => format_order_time($order['order_time'])]) ?></span>
                            <span><?= icon('pin') ?> <?= e($order['address']) ?></span>
                        </div>

                        <?php if ($order['status'] === 'cancelled'): ?>
                            <p class="muted"><?= te('This order was cancelled. Please contact us if you have any questions.') ?></p>
                        <?php else: ?>
                            <ol class="progress" aria-label="<?= te('Order progress') ?>">
                                <?php foreach ($steps as $i => $step): ?>
                                    <?php
                                    $state = '';
                                    if ($order['status'] === 'completed' || ($pos !== false && $i < $pos)) {
                                        $state = 'done';
                                    } elseif ($pos !== false && $i === $pos) {
                                        $state = 'current';
                                    }
                                    ?>
                                    <li class="<?= $state ?>"<?= $state === 'current' ? ' aria-current="step"' : '' ?>><?= te(status_label($step)) ?></li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>

                        <?php if ($lines): ?>
                            <ul class="ticket-lines">
                                <?php foreach ($lines as $line): ?>
                                    <li>
                                        <span><span class="qty"><?= (int)$line['quantity'] ?> &times;</span><?= te($line['food_name']) ?></span>
                                        <span><?= e(money($line['price'] * $line['quantity'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="ticket-total"><span><?= te('Total') ?></span><span><?= e(money($orderTotal)) ?></span></div>
                        <?php else: ?>
                            <p class="muted"><?= te('No items are recorded for this order.') ?></p>
                        <?php endif; ?>
                        <?php if ($order['status'] === 'completed'): ?>
                            <a class="btn btn-outline btn-sm" href="review.php?order=<?= (int)$order['id'] ?>"><?= te('Write a review') ?></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
