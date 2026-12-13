<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/upload.php';
require_once __DIR__ . '/includes/food_validate.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $conn->prepare('SELECT id, name, description, price, photo, availability, category FROM foods WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$food = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$food) {
    flash('error', 'That menu item was not found.');
    redirect('edit_menu.php');
}
$food['category'] = food_category($food);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('updt_menu.php?id=' . $id);
    $currentPhoto = $food['photo'];
    list($food, $errors) = read_food_form();
    $food['photo'] = $currentPhoto;

    if (!$errors) {
        list($photoPath, $photoError) = save_food_photo($_FILES['photo'] ?? null);
        if ($photoError !== null) {
            $errors['photo'] = $photoError;
        } elseif ($photoPath !== null) {
            $food['photo'] = $photoPath;
        }
    }

    if (!$errors) {
        try {
            $price = (float)$food['price'];
            $stmt = $conn->prepare('UPDATE foods SET name = ?, description = ?, price = ?, photo = ?, availability = ?, category = ? WHERE id = ?');
            $stmt->bind_param('ssdsssi', $food['name'], $food['description'], $price, $food['photo'], $food['availability'], $food['category'], $id);
            $stmt->execute();
            $stmt->close();
            flash('success', '"' . $food['name'] . '" was updated.');
            redirect('edit_menu.php');
        } catch (mysqli_sql_exception $ex) {
            if ($photoPath !== null) {
                discard_food_upload($photoPath);
                $food['photo'] = $currentPhoto;
            }
            $errors['form'] = 'The changes could not be saved. Please try again.';
        }
    }
}

$adminTitle = 'Edit menu item';
$adminActive = 'menu';
$isEdit = true;
$submitLabel = 'Save changes';
include __DIR__ . '/includes/header.php';
?>

<div class="admin-title">
    <h1>Edit menu item</h1>
</div>

<?php include __DIR__ . '/includes/food_form.php'; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
