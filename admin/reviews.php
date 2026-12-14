<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/reviews.php';

$reviews = [];
$selectedIds = [];
$error = '';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf('reviews.php');
        $choices = $_POST['homepage_reviews'] ?? [];
        if (is_array($choices) && count($choices) <= HOMEPAGE_REVIEW_LIMIT) {
            foreach ($choices as $choice) {
                $id = filter_var($choice, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false) {
                    break;
                }
                $selectedIds[] = $id;
            }
            if (count($selectedIds) === count($choices)) {
                if (save_homepage_reviews($conn, array_values(array_unique($selectedIds)))) {
                    flash('success', 'Homepage review selection saved.');
                } else {
                    flash('error', 'A selected review is no longer eligible. Check the updated list and save again.');
                }
                redirect('reviews.php');
            }
        }
        flash('error', 'Choose up to ' . HOMEPAGE_REVIEW_LIMIT . ' reviews from completed orders.');
        redirect('reviews.php');
    }

    $selectedIds = array_map('intval', array_column(published_reviews($conn), 'order_id'));
    $reviews = $conn->query('SELECT r.order_id, r.display_name, r.rating, r.review_text, o.status AS order_status
        FROM customer_reviews r JOIN orders o ON o.id = r.order_id
        ORDER BY r.created_at DESC, r.order_id DESC')->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $ex) {
    if ($ex->getCode() !== 1146) {
        throw $ex;
    }
    $error = 'Import database/storefront-upgrade.sql to enable customer reviews.';
}

$adminTitle = 'Reviews';
$adminActive = 'reviews';
include __DIR__ . '/includes/header.php';
?>
<div class="admin-title"><h1>Customer reviews</h1></div>
<?php if ($error): ?>
    <p class="field-error" role="alert"><?= e($error) ?></p>
<?php elseif (!$reviews): ?>
    <p class="muted">Reviews from completed orders will appear here.</p>
<?php else: ?>
    <form method="post" action="reviews.php">
        <?= csrf_field() ?>
        <div class="card review-selection">
            <div>
                <h2>Displayed on the homepage</h2>
                <p class="muted">Choose up to <?= HOMEPAGE_REVIEW_LIMIT ?> reviews, then save. Clear all selections to show no reviews.</p>
            </div>
            <button class="btn btn-primary" type="submit">Save selection</button>
        </div>
        <div class="order-list">
            <?php foreach ($reviews as $review): ?>
                <?php
                $id = (int)$review['order_id'];
                $visible = in_array($id, $selectedIds, true);
                $eligible = $review['order_status'] === 'completed';
                ?>
                <article class="card review-option">
                    <div class="review-option-copy">
                        <h3><?= e($review['display_name']) ?> · <?= (int)$review['rating'] ?>/5</h3>
                        <p class="muted">Order #<?= $id ?> · <?= e(status_label($review['order_status'])) ?></p>
                        <p><?= nl2br(e($review['review_text'])) ?></p>
                    </div>
                    <label class="review-option-toggle">
                        <input type="checkbox" name="homepage_reviews[]" value="<?= $id ?>"<?= $visible ? ' checked' : '' ?><?= $eligible ? '' : ' disabled' ?>
                               aria-label="Show the review for order #<?= $id ?> by <?= e($review['display_name']) ?> on the homepage">
                        <?= $eligible ? 'Show on homepage' : 'Order incomplete' ?>
                    </label>
                </article>
            <?php endforeach; ?>
        </div>
    </form>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
