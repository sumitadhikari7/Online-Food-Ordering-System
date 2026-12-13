<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('message.php');
    $id = (int)post_text('cid');
    if ($id > 0) {
        $stmt = $conn->prepare('DELETE FROM contact WHERE cid = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        flash('success', 'Message deleted.');
    }
    redirect('message.php');
}

$messages = [];
$result = $conn->query('SELECT cid, name, email, subject, message FROM contact ORDER BY cid DESC');
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

$adminTitle = 'Messages';
$adminActive = 'messages';
include __DIR__ . '/includes/header.php';
?>

<div class="admin-title">
    <h1>Messages</h1>
    <span class="muted"><?= count($messages) ?> total</span>
</div>

<?php if (!$messages): ?>
    <div class="empty">
        <?= icon('message') ?>
        <h2>No messages yet</h2>
        <p>Messages sent from the contact page will show up here.</p>
    </div>
<?php endif; ?>

<div class="msg-list">
    <?php foreach ($messages as $msg): ?>
        <article class="card msg">
            <div class="msg-head">
                <div>
                    <h2><?= e($msg['subject']) ?></h2>
                    <p class="muted"><?= e($msg['name']) ?> &middot; <a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a></p>
                </div>
                <form method="post" action="message.php" data-confirm="Delete this message?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="cid" value="<?= (int)$msg['cid'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash') ?> Delete</button>
                </form>
            </div>
            <p class="msg-body"><?= nl2br(e($msg['message'])) ?></p>
        </article>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
