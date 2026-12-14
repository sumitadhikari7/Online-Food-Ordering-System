<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/location.php';

$location = storefront_location($conn);
$values = $location ?? ['address' => SITE_ADDRESS, 'latitude' => '', 'longitude' => ''];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('location.php');
    $values = [
        'address' => post_text('address'),
        'latitude' => post_text('latitude'),
        'longitude' => post_text('longitude'),
    ];
    $latitude = filter_var($values['latitude'], FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($values['longitude'], FILTER_VALIDATE_FLOAT);
    if ($values['address'] === '' || string_length($values['address']) > 255
        || $latitude === false || abs($latitude) > 85
        || $longitude === false || abs($longitude) > 180) {
        $error = 'Enter an address and valid decimal coordinates.';
    } else {
        try {
            $stmt = $conn->prepare('INSERT INTO storefront_location (id, address, latitude, longitude) VALUES (1, ?, ?, ?)
                ON DUPLICATE KEY UPDATE address = ?, latitude = ?, longitude = ?');
            $stmt->bind_param('sddsdd', $values['address'], $latitude, $longitude, $values['address'], $latitude, $longitude);
            $stmt->execute();
            flash('success', 'Location updated on the homepage and Contact page.');
            redirect('location.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1146) {
                throw $ex;
            }
            $error = 'Import database/storefront-upgrade.sql before saving the location.';
        }
    }
}
$adminTitle = 'Location';
$adminActive = 'location';
include __DIR__ . '/includes/header.php';
?>
<div class="admin-title"><h1>Business location</h1></div>
<div class="two-col">
    <form class="card" method="post" action="location.php">
        <?= csrf_field() ?>
        <p>Find your location on <a href="https://www.openstreetmap.org/" target="_blank" rel="noopener">OpenStreetMap</a>. Right-click the spot and choose <strong>Show address</strong> to get its latitude and longitude.</p>
        <?php if ($error): ?><p class="field-error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <div class="field">
            <label for="address">Public address</label>
            <input type="text" id="address" name="address" maxlength="255" value="<?= e($values['address']) ?>" required>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="latitude">Latitude</label>
                <input type="number" id="latitude" name="latitude" min="-85" max="85" step="any" value="<?= e($values['latitude']) ?>" required>
            </div>
            <div class="field">
                <label for="longitude">Longitude</label>
                <input type="number" id="longitude" name="longitude" min="-180" max="180" step="any" value="<?= e($values['longitude']) ?>" required>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Save location</button>
    </form>
    <?php include __DIR__ . '/../includes/location_card.php'; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
