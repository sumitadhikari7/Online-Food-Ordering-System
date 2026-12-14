<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';

header('Cache-Control: no-store');
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$orderInput = $isPost ? post_text('order_id') : ($_GET['order'] ?? '');
$orderId = filter_var($orderInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$track = $_SESSION['track'] ?? [];
$trackedIds = $_SESSION['tracked_order_ids'] ?? [];
$useTrackedOrder = $orderId && in_array($orderId, $trackedIds, true)
    && !empty($track['name']) && !empty($track['phone'])
    && (!$isPost || post_text('use_tracked_order') === 'yes');

$orderName = $isPost ? post_text('order_name') : '';
$phone = $isPost ? post_text('order_phone') : '';
$displayName = $isPost ? post_text('display_name') : '';
$review = $isPost ? post_text('review') : '';
$rating = $isPost ? filter_var(post_text('rating'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]) : 5;
$consent = $isPost && post_text('consent') === 'yes';
$error = '';

if ($isPost) {
    require_csrf('review.php');
    $customerName = $useTrackedOrder ? $track['name'] : $orderName;
    $customerPhone = normalize_phone($useTrackedOrder ? $track['phone'] : $phone);
    if (!$orderId || $customerName === '' || string_length($customerName) > 100 || !valid_phone($customerPhone)) {
        $error = t('Enter the order number, name, and phone number used for your order.');
    } elseif (!$rating || string_length($displayName) < 2 || string_length($displayName) > 60
        || string_length($review) < 10 || string_length($review) > 500 || !$consent) {
        $error = t('Enter your display name, a rating, and a review of 10 to 500 characters. Confirm that we can publish it.');
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO customer_reviews (order_id, display_name, rating, review_text)
                SELECT id, ?, ?, ? FROM orders WHERE id = ? AND status = 'completed' AND LOWER(name) = LOWER(?) AND phone = ?");
            $stmt->bind_param('sisiss', $displayName, $rating, $review, $orderId, $customerName, $customerPhone);
            $stmt->execute();
            if ($stmt->affected_rows === 1) {
                flash('success', t('Thank you. Your review was submitted for approval.'));
                redirect('review.php');
            }
            $error = t('We couldn’t verify a completed order with those details.');
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) {
                $error = t('You already submitted a review for this order.');
            } else {
                error_log('Bhokluma review submission failed: ' . $exception->getCode());
                $error = t('We could not save your review. Please try again later.');
            }
        }
    }
}

$pageTitle = t('Write a review');
include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="wrap">
        <h1><?= te('Write a review') ?></h1>
        <p><?= te('Share your experience after a completed order.') ?></p>
    </div>
</section>

<div class="wrap section">
    <form class="card review-form" method="post" action="review.php">
        <?= csrf_field() ?>
        <?php if ($error): ?><p class="field-error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?php if ($useTrackedOrder): ?>
            <p class="review-order"><strong><?= te('Order #{id}', ['{id}' => $orderId]) ?></strong>
                <a href="review.php"><?= te('Review a different order') ?></a></p>
            <input type="hidden" name="order_id" value="<?= $orderId ?>">
            <input type="hidden" name="use_tracked_order" value="yes">
        <?php else: ?>
            <fieldset class="review-fields">
                <legend><?= te('Verify your order') ?></legend>
                <div class="field">
                    <label for="review-order-id"><?= te('Order number') ?></label>
                    <input type="number" id="review-order-id" name="order_id" min="1" step="1" inputmode="numeric" value="<?= e($orderId ?: '') ?>" required>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="review-order-name"><?= te('Name on the order') ?></label>
                        <input type="text" id="review-order-name" name="order_name" maxlength="100" autocomplete="name" value="<?= e($orderName) ?>" required>
                    </div>
                    <div class="field">
                        <label for="review-order-phone"><?= te('Phone number') ?></label>
                        <input type="tel" id="review-order-phone" name="order_phone" maxlength="20" autocomplete="tel" value="<?= e($phone) ?>" required>
                    </div>
                </div>
            </fieldset>
        <?php endif; ?>
        <fieldset class="review-fields">
            <legend><?= te('Your review') ?></legend>
            <div class="field">
                <label for="display-name"><?= te('Name to publish') ?></label>
                <input type="text" id="display-name" name="display_name" minlength="2" maxlength="60" value="<?= e($displayName) ?>" required>
            </div>
            <fieldset class="review-stars">
                <legend><?= te('Rating') ?></legend>
                <div class="rating-options">
                    <?php for ($score = 1; $score <= 5; $score++): ?>
                        <label><input type="radio" name="rating" value="<?= $score ?>"<?= $score === $rating ? ' checked' : '' ?> required>
                            <span><?= $score ?><span aria-hidden="true">★</span><span class="visually-hidden">/5</span></span>
                        </label>
                    <?php endfor; ?>
                </div>
            </fieldset>
            <div class="field">
                <label for="review-text"><?= te('Your experience') ?></label>
                <textarea id="review-text" name="review" minlength="10" maxlength="500" required><?= e($review) ?></textarea>
            </div>
        </fieldset>
        <p class="review-consent"><label><input type="checkbox" name="consent" value="yes"<?= $consent ? ' checked' : '' ?> required> <?= te('I agree to publish my review and the name above.') ?></label></p>
        <button class="btn btn-primary" type="submit"><?= te('Submit review') ?></button>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
