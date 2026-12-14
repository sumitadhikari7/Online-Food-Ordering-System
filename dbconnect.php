<?php
/*
 * Database connection.
 *
 * Shared hosts use a private PHP config file. Local installs use environment
 * variables or the XAMPP defaults.
 */
require_once __DIR__ . '/includes/functions.php';

$configPath = __DIR__ . '/includes/hosting-config.php';
$hasHostingConfig = is_file($configPath);
$settings = null;

if ($hasHostingConfig) {
    // Discard accidental output, including a config saved without its PHP tag.
    ini_set('display_errors', '0');
    ob_start();
    try {
        $settings = require $configPath;
    } catch (Throwable $error) {
        error_log(SITE_NAME . ' database connection: could not load hosting-config.php.');
    } finally {
        ob_end_clean();
    }
}

$validHostingConfig = is_array($settings)
    && is_string($settings['host'] ?? null) && trim($settings['host']) !== ''
    && is_string($settings['user'] ?? null) && trim($settings['user']) !== ''
    && is_string($settings['database'] ?? null) && trim($settings['database']) !== ''
    && is_string($settings['password'] ?? null)
    && (!isset($settings['socket']) || is_string($settings['socket']))
    && filter_var($settings['port'] ?? 3306, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]) !== false;

if ($validHostingConfig) {
    $socket = $settings['socket'] ?? null;
    $host = trim($settings['host']);
    $user = trim($settings['user']);
    $pass = $settings['password'];
    $db = trim($settings['database']);
    $ports = [(int)($settings['port'] ?? 3306)];
} elseif (!$hasHostingConfig) {
    $socket = getenv('DB_SOCKET') ?: null;
    $host   = getenv('DB_HOST') ?: ($socket ? 'localhost' : '127.0.0.1');
    $user   = getenv('DB_USER') ?: 'root';
    $pass   = getenv('DB_PASSWORD');
    $pass   = $pass === false ? '' : $pass;
    $db     = getenv('DB_NAME') ?: 'wt_db';
    $port   = getenv('DB_PORT');
    $ports  = $port ? [(int)$port] : ($socket ? [0] : [3308, 3306]);
}

$conn = null;
$hasDriver = extension_loaded('mysqli');
if ($hasDriver && (!$hasHostingConfig || $validHostingConfig)) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    foreach ($ports as $port) {
        try {
            $conn = new mysqli($host, $user, $pass, $db, $port, $socket);
            $conn->set_charset('utf8mb4');
            break;
        } catch (mysqli_sql_exception $error) {
            $conn = null;
            error_log(SITE_NAME . ' database connection: ' . $error->getMessage());
        }
    }
}

if (!$conn) {
    http_response_code(503);
    $colorScheme = ($siteTheme ?? 'light') === 'dark' ? 'dark' : 'light';
    $message = 'Start MySQL or MariaDB, check the connection settings, and import the sample database on a fresh installation.';
    if (!$hasDriver) {
        $message = 'Enable the PHP mysqli extension and restart the web server.';
    } elseif ($hasHostingConfig) {
        $message = 'Check the MySQL settings in includes/hosting-config.php against your hosting control panel.';
    }
    echo '<!DOCTYPE html><html lang="' . e($siteLanguage ?? 'en') . '"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . te('Database not connected') . ' | ' . e(SITE_NAME) . '</title>'
       . '<style>:root{color-scheme:' . $colorScheme . '}'
       . 'body{font-family:system-ui,sans-serif;max-width:34rem;margin:12vh auto;padding:0 1.25rem;line-height:1.6}</style></head><body>'
       . '<h1>' . te('Can’t reach the database') . '</h1>'
       . '<p>' . te($message) . '</p>';
    if ($hasDriver && !$hasHostingConfig) {
        echo '<p>' . te('On hosted installations, restore includes/hosting-config.php with the MySQL settings from your hosting control panel.') . '</p>';
    }
    echo '</body></html>';
    exit;
}
