<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('view_cart.php');
    $action = post_text('action');
    $id     = (int)post_text('food_id');

    if ($action === 'clear') {
        unset($_SESSION['cart']);
        flash('info', t('Your cart is now empty.'));
    } elseif (isset($_SESSION['cart'][$id])) {
        $name = $_SESSION['cart'][$id]['name'];
        $qty  = filter_var(post_text('quantity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => MAX_QTY]]);
        if ($action === 'remove' || ($action === 'update' && $qty === 0)) {
            unset($_SESSION['cart'][$id]);
            flash('info', t('Removed {dish} from your cart.', ['{dish}' => t($name)]));
        } elseif ($action === 'update') {
            if ($qty === false) {
                flash('error', t('Choose a quantity between 0 and {max}.', ['{max}' => MAX_QTY]));
            } else {
                $_SESSION['cart'][$id]['quantity'] = $qty;
            }
        }
    }
    redirect('view_cart.php');
}

$cart  = sync_cart($conn);
$total = cart_total($cart);

$pageTitle = t('Your cart');
$active = 'cart';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1><?= te('Your cart') ?></h1>
        <p><?= te('Check your items, then head to checkout.') ?></p>
    </div>
</section>

<div class="wrap section">
<?php if (!$cart): ?>
    <div class="empty">
        <?= icon('cart') ?>
        <h2><?= te('Your cart is empty') ?></h2>
        <p><?= te('Add a few dishes from the menu and they will show up here.') ?></p>
        <a class="btn btn-primary" href="menu.php"><?= te('Browse the menu') ?></a>
    </div>
<?php else: ?>
    <div class="two-col">
        <section class="card" aria-label="<?= te('Items in your cart') ?>">
            <ul class="cart-list">
                <?php foreach ($cart as $item): ?>
                    <?php
                    $line = $item['price'] * $item['quantity'];
                    $dishLabel = ['{dish}' => t($item['name'])];
                    ?>
                    <li class="cart-row">
                        <div class="cart-photo"><?= food_photo($item['photo']) ?></div>
                        <div class="cart-info">
                            <h3><?= te($item['name']) ?></h3>
                            <p><?= te('{price} each', ['{price}' => money($item['price'])]) ?></p>
                            <div class="cart-controls">
                                <form method="post" action="view_cart.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
                                    <div class="stepper">
                                        <button type="submit" name="quantity" value="<?= (int)$item['quantity'] - 1 ?>" aria-label="<?= te('One less {dish}', $dishLabel) ?>"><?= icon('minus') ?></button>
                                        <output aria-live="polite"><?= (int)$item['quantity'] ?></output>
                                        <button type="submit" name="quantity" value="<?= (int)$item['quantity'] + 1 ?>" aria-label="<?= te('One more {dish}', $dishLabel) ?>"<?= $item['quantity'] >= MAX_QTY ? ' disabled' : '' ?>><?= icon('plus') ?></button>
                                    </div>
                                </form>
                                <form method="post" action="view_cart.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="link-btn"><?= te('Remove') ?></button>
                                </form>
                            </div>
                        </div>
                        <div class="cart-line"><?= e(money($line)) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <aside class="ticket sticky" aria-label="<?= te('Order total') ?>">
            <div class="ticket-head"><span><?= te('Order total') ?></span><span><?= te($cartItems === 1 ? '{count} item' : '{count} items', ['{count}' => $cartItems]) ?></span></div>
            <div class="ticket-body">
                <ul class="ticket-lines">
                    <?php foreach ($cart as $item): ?>
                        <li>
                            <span><span class="qty"><?= (int)$item['quantity'] ?> &times;</span><?= te($item['name']) ?></span>
                            <span><?= e(money($item['price'] * $item['quantity'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="ticket-total"><span><?= te('Total') ?></span><span><?= e(money($total)) ?></span></div>
                <div class="ticket-actions">
                    <a class="btn btn-primary btn-block" href="order_form.php"><?= te('Continue to checkout') ?></a>
                    <a class="btn btn-outline btn-block" href="menu.php"><?= te('Add more items') ?></a>
                    <form method="post" action="view_cart.php" data-confirm="<?= te('Remove everything from your cart?') ?>" class="text-center">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="link-btn"><?= te('Clear cart') ?></button>
                    </form>
                </div>
            </div>
        </aside>
    </div>
<?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
