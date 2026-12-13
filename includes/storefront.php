<?php
require_once __DIR__ . '/functions.php';

$siteLanguage = storefront_preference('lang', ['en', 'ne']);
$siteTheme = storefront_preference('theme', ['light', 'dark']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
    && ($_SERVER['HTTP_X_BHOKLUMA_PREFERENCE'] ?? '') === 'theme'
    && in_array($_GET['theme'] ?? null, ['light', 'dark'], true)) {
    http_response_code(204);
    exit;
}

function storefront_preference($key, $choices)
{
    $cookie = 'bhokluma_' . $key;
    $requested = $_GET[$key] ?? null;
    if (in_array($requested, $choices, true)) {
        setcookie($cookie, $requested, [
            'expires' => time() + 365 * 24 * 60 * 60,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        return $requested;
    }
    $saved = $_COOKIE[$cookie] ?? null;
    return in_array($saved, $choices, true) ? $saved : $choices[0];
}

function preference_url($key, $value)
{
    $query = $_GET;
    unset($query['lang'], $query['theme']);
    $query[$key] = $value;
    return '?' . http_build_query($query);
}
