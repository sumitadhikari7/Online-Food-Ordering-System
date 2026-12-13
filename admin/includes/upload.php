<?php
/*
 * Saves an uploaded food photo into admin/menu/.
 * Returns [path, error]:
 *   ['menu/abc.jpg', null]  photo saved
 *   [null, null]            no file was chosen
 *   [null, 'message']       something is wrong with the file
 */
function save_food_photo($file)
{
    if (!is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'That image is too large. Use one under 4 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'The upload failed. Please try again.'];
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        return [null, 'That image is too large. Use one under 4 MB.'];
    }

    $info = @getimagesize($file['tmp_name']);
    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!$info || !isset($types[$info[2]])) {
        return [null, 'Use a JPG, PNG, GIF or WEBP image.'];
    }

    $dir = __DIR__ . '/../menu';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return [null, 'The admin/menu folder could not be created.'];
    }

    $name = bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'The image could not be saved. Check that admin/menu is writable.'];
    }
    return ['menu/' . $name, null];
}

/** Remove a newly uploaded photo when the database write failed. */
function discard_food_upload($path)
{
    unlink(__DIR__ . '/../' . $path);
}
