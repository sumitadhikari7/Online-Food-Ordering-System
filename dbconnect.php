<?php
/*
 * Database connection.
 *
 * Environment variables override the XAMPP defaults.
 */
require_once __DIR__ . '/includes/functions.php';

$socket = getenv('DB_SOCKET') ?: null;
$host   = getenv('DB_HOST') ?: ($socket ? 'localhost' : '127.0.0.1');
$user   = getenv('DB_USER') ?: 'root';
$pass   = getenv('DB_PASSWORD');
$pass   = $pass === false ? '' : $pass;
$db     = getenv('DB_NAME') ?: 'wt_db';
$port   = getenv('DB_PORT');
$ports  = $port ? [(int)$port] : ($socket ? [0] : [3308, 3306]);

$conn = null;
$hasDriver = extension_loaded('mysqli');
if ($hasDriver) {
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
    echo '<!DOCTYPE html><html lang="' . e($siteLanguage ?? 'en') . '"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . te('Database not connected') . ' | ' . e(SITE_NAME) . '</title>'
       . '<style>:root{color-scheme:' . $colorScheme . '}'
       . 'body{font-family:system-ui,sans-serif;max-width:34rem;margin:12vh auto;padding:0 1.25rem;line-height:1.6}</style></head><body>'
       . '<h1>' . te('Can’t reach the database') . '</h1>'
       . '<p>' . te($hasDriver
           ? 'Start MySQL or MariaDB, check the connection settings, and import the sample database on a fresh installation.'
           : 'Enable the PHP mysqli extension and restart the web server.') . '</p></body></html>';
    exit;
}
