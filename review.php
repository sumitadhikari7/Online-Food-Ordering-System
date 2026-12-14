<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';

$track = $_SESSION['track'] ?? [];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $orderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$orderId || empty($track['name']) || empty($track['phone'])) {
        redirect('view_order.php');
    }
    try {
        $stmt = $conn->prepare("SELECT r.order_id AS reviewed FROM orders o LEFT JOIN customer_reviews r ON r.order_id = o.id
            WHERE o.id = ? AND o.status = 'completed' AND LOWER(o.name) = LOWER(?) AND o.phone = ?");
        $stmt->bind_param('iss', $orderId, $track['name'], $track['phone']);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1146) {
            throw $error;
        }
        flash('error', t('Reviews are temporarily unavailable.'));
        redirect('view_order.php');
    }
    if (!$order || $order['reviewed'] !== null) {
        flash('info', t($order ? 'You already submitted a review for this order.' : 'Track a completed order before writing a review.'));
        redirect('view_order.php');
    }
    $pageTitle = t('Write a review');
    $active = 'orders';
    include __DIR__ . '/includes/header.php';
    ?>
    <section class="page-head"><div class="wrap"><h1><?= te('Write a review') ?></h1></div></section>
    <div class="wrap section">
        <form class="card review-form" method="post" action="review.php">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= $orderId ?>">
            <div class="field">
                <label for="display-name"><?= te('Name to publish') ?></label>
                <input type="text" id="display-name" name="display_name" minlength="2" maxlength="60" required>
            </div>
            <div class="field">
                <label for="review-rating"><?= te('Rating') ?></label>
                <select id="review-rating" name="rating" required>
                    <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                        <option value="<?= $rating ?>"><?= $rating ?>/5</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="field">
                <label for="review-text"><?= te('Your review') ?></label>
                <textarea id="review-text" name="review" minlength="10" maxlength="500" required></textarea>
            </div>
            <p><label><input type="checkbox" name="consent" value="yes" required> <?= te('I agree to publish my review and the name above.') ?></label></p>
            <button class="btn btn-primary" type="submit"><?= te('Submit review') ?></button>
        </form>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}
require_csrf('view_order.php');
$orderId = filter_var(post_text('order_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$rating = filter_var(post_text('rating'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
$displayName = post_text('display_name');
$review = post_text('review');
if (!$orderId || !$rating || string_length($displayName) < 2 || string_length($displayName) > 60
    || string_length($review) < 10 || string_length($review) > 500 || post_text('consent') !== 'yes') {
    flash('error', t('Enter your display name, a rating, and a review of 10 to 500 characters. Confirm that we can publish it.'));
    redirect('view_order.php');
}

if (empty($track['name']) || empty($track['phone'])) {
    flash('error', t('Track a completed order before writing a review.'));
    redirect('view_order.php');
}

try {
    $stmt = $conn->prepare("INSERT INTO customer_reviews (order_id, display_name, rating, review_text)
        SELECT id, ?, ?, ? FROM orders WHERE id = ? AND status = 'completed' AND LOWER(name) = LOWER(?) AND phone = ?");
    $stmt->bind_param('sisiss', $displayName, $rating, $review, $orderId, $track['name'], $track['phone']);
    $stmt->execute();
    if ($stmt->affected_rows === 1) {
        flash('success', t('Thank you. Your review was submitted for approval.'));
    } else {
        flash('error', t('Track a completed order before writing a review.'));
    }
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1062) {
        flash('info', t('You already submitted a review for this order.'));
    } else {
        error_log('Bhokluma review submission failed: ' . $error->getCode());
        flash('error', t('We could not save your review. Please try again later.'));
    }
}
redirect('view_order.php');
