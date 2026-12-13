<?php
/* Adds an item to the cart (form posts here from the menu), then returns to the menu. */
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';

$back = 'menu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($back);
}

// Only allow returning to the menu page (keeps its filters).
$requested = post_text('back');
if (preg_match('/^menu\.php(\?[A-Za-z0-9%=&+_.~\-]*)?$/', $requested)) {
    $back = $requested;
}
require_csrf($back);

$foodId = filter_var(post_text('food_id'), FILTER_VALIDATE_INT);
$qty    = filter_var(post_text('quantity'), FILTER_VALIDATE_INT);

if ($foodId < 1 || $qty < 1) {
    flash('error', t('Choose a quantity of 1 or more.'));
    redirect($back);
}
if ($qty > MAX_QTY) {
    flash('error', t('You can order up to {max} of each item.', ['{max}' => MAX_QTY]));
    redirect($back);
}

$stmt = $conn->prepare('SELECT id, name, price, photo, availability FROM foods WHERE id = ?');
$stmt->bind_param('i', $foodId);
$stmt->execute();
$food = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$food) {
    flash('error', t('That item is no longer on the menu.'));
    redirect($back);
}
if ($food['availability'] !== 'available') {
    flash('error', t('{dish} is not available right now.', ['{dish}' => t($food['name'])]));
    redirect($back);
}

$cart = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
$existing = isset($cart[$foodId]) ? (int)$cart[$foodId]['quantity'] : 0;

if ($existing + $qty > MAX_QTY) {
    flash('error', t('You can order up to {max} of each item. You already have {count} in your cart.',
        ['{max}' => MAX_QTY, '{count}' => $existing]));
    redirect($back);
}

$cart[$foodId] = [
    'id'       => (int)$food['id'],
    'name'     => $food['name'],
    'price'    => (float)$food['price'],
    'quantity' => $existing + $qty,
    'photo'    => $food['photo'],
];
$_SESSION['cart'] = $cart;

flash('success', t('Added {count} x {dish} to your cart.', ['{count}' => $qty, '{dish}' => t($food['name'])]));
redirect($back);
