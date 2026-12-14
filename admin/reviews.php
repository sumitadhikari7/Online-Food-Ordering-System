<?php
require_once __DIR__ . '/includes/auth.php';

$reviews = [];
$error = '';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf('reviews.php');
        $orderId = filter_var(post_text('order_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $action = post_text('action');
        if ($orderId && in_array($action, ['publish', 'hide'], true)) {
            $stmt = $conn->prepare("UPDATE customer_reviews r JOIN orders o ON o.id = r.order_id
                SET r.approved_at = IF(? = 'publish', COALESCE(r.approved_at, NOW()), NULL)
                WHERE r.order_id = ? AND (? = 'hide' OR o.status = 'completed')");
            $stmt->bind_param('sis', $action, $orderId, $action);
            $stmt->execute();
            flash('success', 'Review moderation saved.');
        }
        redirect('reviews.php');
    }
    $reviews = $conn->query('SELECT r.*, o.status AS order_status FROM customer_reviews r
        JOIN orders o ON o.id = r.order_id
        ORDER BY r.approved_at IS NOT NULL, r.created_at DESC, r.order_id DESC LIMIT 100')->fetch_all(MYSQLI_ASSOC);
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
    <p class="muted">Reviews from completed orders will appear here for approval.</p>
<?php endif; ?>
<div class="order-list">
    <?php foreach ($reviews as $review): ?>
        <article class="card">
            <h2><?= e($review['display_name']) ?> · <?= (int)$review['rating'] ?>/5</h2>
            <p class="muted">Order #<?= (int)$review['order_id'] ?> · <?= e(status_label($review['order_status'])) ?></p>
            <p><?= nl2br(e($review['review_text'])) ?></p>
            <?php if ($review['approved_at'] || $review['order_status'] === 'completed'): ?>
                <form method="post" action="reviews.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$review['order_id'] ?>">
                    <button class="btn btn-outline btn-sm" name="action" value="<?= $review['approved_at'] ? 'hide' : 'publish' ?>">
                        <?= $review['approved_at'] ? 'Unpublish review' : 'Publish review' ?>
                    </button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
