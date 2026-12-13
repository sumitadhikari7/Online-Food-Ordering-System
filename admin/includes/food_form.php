<?php
/*
 * Shared add/edit form for menu items.
 * Expects: $food (array), $errors (array), $submitLabel (string), $isEdit (bool).
 */
$availabilityOptions = ['available' => 'Available', 'not available' => 'Not available'];
$currentPhoto = $isEdit ? photo_src($food['photo'], true) : '';
?>
<form class="card form-narrow" method="post" enctype="multipart/form-data" data-once>
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><p class="field-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>

    <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
        <label for="f-name">Name</label>
        <input type="text" id="f-name" name="name" value="<?= e($food['name']) ?>" maxlength="100" required<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="f-name-error"' : '' ?>>
        <?php if (isset($errors['name'])): ?><span class="field-error" id="f-name-error"><?= e($errors['name']) ?></span><?php endif; ?>
    </div>

    <div class="field">
        <label for="f-desc">Description <span class="muted">(optional)</span></label>
        <textarea id="f-desc" name="description" rows="3" maxlength="1000"><?= e($food['description']) ?></textarea>
    </div>

    <div class="field-row">
        <div class="field<?= isset($errors['price']) ? ' has-error' : '' ?>">
            <label for="f-price">Price (<?= e(CURRENCY) ?>)</label>
            <input type="number" id="f-price" name="price" value="<?= e($food['price']) ?>" min="0" max="1000000" step="0.01" inputmode="decimal" required<?= isset($errors['price']) ? ' aria-invalid="true" aria-describedby="f-price-error"' : '' ?>>
            <?php if (isset($errors['price'])): ?><span class="field-error" id="f-price-error"><?= e($errors['price']) ?></span><?php endif; ?>
        </div>
        <div class="field<?= isset($errors['category']) ? ' has-error' : '' ?>">
            <label for="f-cat">Category</label>
            <select id="f-cat" name="category" required>
                <?php foreach (CATEGORIES as $name): ?>
                    <option value="<?= e($name) ?>"<?= $food['category'] === $name ? ' selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="field">
        <label for="f-avail">Availability</label>
        <select id="f-avail" name="availability" required>
            <?php foreach ($availabilityOptions as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $food['availability'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field<?= isset($errors['photo']) ? ' has-error' : '' ?>">
        <label for="f-photo">Photo<?= $isEdit ? ' <span class="muted">(leave empty to keep the current one)</span>' : '' ?></label>
        <?php if ($currentPhoto !== ''): ?>
            <img class="photo-preview" src="<?= e($currentPhoto) ?>" alt="Current photo of <?= e($food['name']) ?>">
        <?php endif; ?>
        <input type="file" id="f-photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp"<?= $isEdit ? '' : ' required' ?><?= isset($errors['photo']) ? ' aria-invalid="true" aria-describedby="f-photo-error"' : ' aria-describedby="f-photo-hint"' ?>>
        <?php if (isset($errors['photo'])): ?>
            <span class="field-error" id="f-photo-error"><?= e($errors['photo']) ?></span>
        <?php else: ?>
            <span class="hint" id="f-photo-hint">JPG, PNG, GIF or WEBP, up to 4 MB.</span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
        <a class="btn btn-outline" href="edit_menu.php">Cancel</a>
    </div>
</form>
