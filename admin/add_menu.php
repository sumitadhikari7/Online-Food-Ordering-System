<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/upload.php';
require_once __DIR__ . '/includes/food_validate.php';

$food = ['name' => '', 'description' => '', 'price' => '', 'category' => CATEGORIES[0], 'availability' => 'available', 'photo' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('add_menu.php');
    list($food, $errors) = read_food_form();
    $food['photo'] = '';

    if (!$errors) {
        list($photoPath, $photoError) = save_food_photo($_FILES['photo'] ?? null);
        if ($photoPath === null) {
            $errors['photo'] = $photoError ?? 'Choose a photo for this dish.';
        }
    }

    if (!$errors) {
        try {
            $price = (float)$food['price'];
            $stmt = $conn->prepare('INSERT INTO foods (name, description, price, photo, availability, category) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssdsss', $food['name'], $food['description'], $price, $photoPath, $food['availability'], $food['category']);
            $stmt->execute();
            $stmt->close();
            flash('success', '"' . $food['name'] . '" was added to the menu.');
            redirect('edit_menu.php');
        } catch (mysqli_sql_exception $ex) {
            discard_food_upload($photoPath);
            $errors['form'] = 'The item could not be saved. Please try again.';
        }
    }
}

$adminTitle = 'Add menu item';
$adminActive = 'add';
$isEdit = false;
$submitLabel = 'Add to menu';
include __DIR__ . '/includes/header.php';
?>

<div class="admin-title">
    <h1>Add menu item</h1>
</div>

<?php include __DIR__ . '/includes/food_form.php'; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
