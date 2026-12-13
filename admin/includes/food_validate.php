<?php
/*
 * Reads and validates the add/edit menu form from $_POST.
 * Returns [$food, $errors]; $food holds the cleaned values.
 */
function read_food_form()
{
    $food = [
        'name'         => post_text('name'),
        'description'  => post_text('description'),
        'price'        => post_text('price'),
        'category'     => post_text('category'),
        'availability' => post_text('availability'),
    ];
    $errors = [];

    $len = string_length($food['name']);
    if ($len < 1 || $len > 100) {
        $errors['name'] = 'Enter a name (up to 100 characters).';
    }
    if ($food['price'] === '' || !is_numeric($food['price']) || (float)$food['price'] < 0 || (float)$food['price'] > 1000000) {
        $errors['price'] = 'Enter a price of 0 or more.';
    }
    if (!in_array($food['category'], CATEGORIES, true)) {
        $errors['category'] = 'Choose a category.';
        $food['category'] = CATEGORIES[0];
    }
    if (!in_array($food['availability'], ['available', 'not available'], true)) {
        $food['availability'] = 'available';
    }
    if (string_length($food['description']) > 1000) {
        $food['description'] = function_exists('mb_substr') ? mb_substr($food['description'], 0, 1000, 'UTF-8') : substr($food['description'], 0, 1000);
    }
    return [$food, $errors];
}
