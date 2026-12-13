<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('edit_menu.php');
    $id = (int)post_text('food_id');
    $action = post_text('action');

    if ($id > 0 && $action === 'toggle') {
        $stmt = $conn->prepare("UPDATE foods SET availability = IF(availability = 'available', 'not available', 'available') WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        flash('success', 'Availability updated.');
    } elseif ($id > 0 && $action === 'delete') {
        try {
            $stmt = $conn->prepare('DELETE FROM foods WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            flash('success', 'Menu item deleted.');
        } catch (mysqli_sql_exception $ex) {
            // Foreign key: the item is part of past orders.
            flash('error', 'This item is part of past orders, so it cannot be deleted. Mark it as not available instead.');
        }
    }
    redirect('edit_menu.php');
}

$foods = [];
$result = $conn->query('SELECT id, name, description, price, photo, availability, category FROM foods ORDER BY id DESC');
while ($row = $result->fetch_assoc()) {
    $foods[] = $row;
}

$adminTitle = 'Menu items';
$adminActive = 'menu';
include __DIR__ . '/includes/header.php';
?>

<div class="admin-title">
    <h1>Menu items</h1>
    <a class="btn btn-primary btn-sm" href="add_menu.php"><?= icon('plus') ?> Add menu item</a>
</div>

<?php if (!$foods): ?>
    <div class="empty">
        <?= icon('utensils') ?>
        <h2>Your menu is empty</h2>
        <p>Add your first dish so customers can start ordering.</p>
        <a class="btn btn-primary" href="add_menu.php">Add menu item</a>
    </div>
<?php endif; ?>

<div class="dish-grid">
    <?php foreach ($foods as $food): ?>
        <?php $available = ($food['availability'] === 'available'); ?>
        <article class="dish<?= $available ? '' : ' is-out' ?>">
            <div class="dish-photo">
                <?= food_photo($food['photo'], '', true) ?>
            </div>
            <div class="dish-body">
                <h3><?= e($food['name']) ?></h3>
                <p class="dish-meta">
                    <span class="badge badge-<?= $available ? 'available' : 'unavailable' ?>"><?= $available ? 'Available' : 'Not available' ?></span>
                    <span class="muted"><?= e(food_category($food)) ?></span>
                </p>
                <?php if (trim((string)$food['description']) !== ''): ?>
                    <p class="dish-desc"><?= e($food['description']) ?></p>
                <?php endif; ?>
                <div class="dish-foot">
                    <span class="price"><?= e(money($food['price'])) ?></span>
                    <div class="admin-actions">
                        <a class="btn btn-dark btn-sm" href="updt_menu.php?id=<?= (int)$food['id'] ?>"><?= icon('edit') ?> Edit</a>
                        <form method="post" action="edit_menu.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="food_id" value="<?= (int)$food['id'] ?>">
                            <input type="hidden" name="action" value="toggle">
                            <button class="btn btn-outline btn-sm" type="submit"><?= $available ? 'Mark sold out' : 'Mark available' ?></button>
                        </form>
                        <form method="post" action="edit_menu.php" data-confirm="Delete &quot;<?= e($food['name']) ?>&quot; from the menu?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="food_id" value="<?= (int)$food['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button class="btn btn-danger btn-sm" type="submit" aria-label="Delete <?= e($food['name']) ?>"><?= icon('trash') ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
