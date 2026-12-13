<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';
require_once __DIR__ . '/includes/live_orders.php';

$cart = sync_cart($conn);
if (!$cart) {
    flash('info', t('Your cart is empty. Add something tasty first.'));
    redirect('menu.php');
}
$total = cart_total($cart);

$errors = [];
$old = ['name' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('order_form.php');

    $old['name']    = post_text('name');
    $old['phone']   = normalize_phone(post_text('phone'));
    $old['address'] = post_text('address');

    $nameLen = string_length($old['name']);
    if ($nameLen < 2 || $nameLen > 100) {
        $errors['name'] = t('Enter your name (2 to 100 characters).');
    }
    if (!valid_phone($old['phone'])) {
        $errors['phone'] = t('Enter a valid phone number, digits only (7 to 15 digits).');
    }
    $addressLen = string_length($old['address']);
    if ($addressLen < 5 || $addressLen > 255) {
        $errors['address'] = t('Enter your delivery address (5 to 255 characters).');
    }

    if (!$errors) {
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare('INSERT INTO orders (name, phone, address) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $old['name'], $old['phone'], $old['address']);
            $stmt->execute();
            $orderId = (int)$conn->insert_id;
            $stmt->close();

            // Prices come from the database (sync_cart), never from the browser.
            $lineStmt = $conn->prepare('INSERT INTO order_items (order_id, food_id, price, quantity, food_name) VALUES (?, ?, ?, ?, ?)');
            foreach ($cart as $line) {
                $foodId = (int)$line['id'];
                $price  = (float)$line['price'];
                $qty    = (int)$line['quantity'];
                $fname  = (string)$line['name'];
                $lineStmt->bind_param('iidis', $orderId, $foodId, $price, $qty, $fname);
                $lineStmt->execute();
            }
            $lineStmt->close();
            $conn->commit();

            unset($_SESSION['cart']);
            $_SESSION['track'] = ['name' => $old['name'], 'phone' => $old['phone']];
            unset($_SESSION['tracked_order_ids']);
            flash('success', t('Order #{id} placed. We will start preparing it right away.', ['{id}' => $orderId]));
            session_write_close();
            publish_order_change($orderId);
            redirect('view_order.php');
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $errors['form'] = t('We could not place your order. Please try again in a moment.');
        }
    }
}

$pageTitle = t('Checkout');
$active = 'cart';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1><?= te('Checkout') ?></h1>
        <p><?= te('Tell us where to bring your order.') ?></p>
    </div>
</section>

<div class="wrap section">
    <div class="two-col">
        <form class="card" method="post" action="order_form.php" data-once>
            <h2><?= te('Delivery details') ?></h2>
            <?= csrf_field() ?>

            <?php if (isset($errors['form'])): ?>
                <p class="field-error" role="alert"><?= e($errors['form']) ?></p>
            <?php endif; ?>

            <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
                <label for="name"><?= te('Full name') ?></label>
                <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" maxlength="100" autocomplete="name" required<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="name-error"' : '' ?>>
                <?php if (isset($errors['name'])): ?><span class="field-error" id="name-error"><?= e($errors['name']) ?></span><?php endif; ?>
            </div>

            <div class="field<?= isset($errors['phone']) ? ' has-error' : '' ?>">
                <label for="phone"><?= te('Phone number') ?></label>
                <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="20" inputmode="tel" autocomplete="tel" required<?= isset($errors['phone']) ? ' aria-invalid="true" aria-describedby="phone-error"' : ' aria-describedby="phone-hint"' ?>>
                <?php if (isset($errors['phone'])): ?>
                    <span class="field-error" id="phone-error"><?= e($errors['phone']) ?></span>
                <?php else: ?>
                    <span class="hint" id="phone-hint"><?= te('You will use this number to track your order.') ?></span>
                <?php endif; ?>
            </div>

            <div class="field<?= isset($errors['address']) ? ' has-error' : '' ?>">
                <label for="address"><?= te('Delivery address') ?></label>
                <textarea id="address" name="address" rows="3" maxlength="255" autocomplete="street-address" required<?= isset($errors['address']) ? ' aria-invalid="true" aria-describedby="address-error"' : '' ?>><?= e($old['address']) ?></textarea>
                <?php if (isset($errors['address'])): ?><span class="field-error" id="address-error"><?= e($errors['address']) ?></span><?php endif; ?>
            </div>

            <button class="btn btn-primary btn-block" type="submit"><?= te('Confirm order') ?></button>
            <p class="text-center" style="margin:1rem 0 0"><a href="view_cart.php"><?= te('Back to cart') ?></a></p>
        </form>

        <aside class="ticket summary-first sticky" aria-label="<?= te('Order summary') ?>">
            <div class="ticket-head"><span><?= te('Order summary') ?></span><span><?= te($cartItems === 1 ? '{count} item' : '{count} items', ['{count}' => $cartItems]) ?></span></div>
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
            </div>
        </aside>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
