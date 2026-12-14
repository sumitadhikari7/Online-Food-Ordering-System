<?php
/*
 * Loaded first by every page (customer pages and admin pages).
 * Starts the session and provides shared helpers.
 */

require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/* ------------------------------------------------------------------ */
/* Output helpers                                                      */
/* ------------------------------------------------------------------ */

/** Escape text for safe output inside HTML. */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function t($message, $values = [])
{
    global $siteLanguage;
    if ($siteLanguage === 'ne') {
        static $nepali;
        $nepali ??= require __DIR__ . '/ne.php';
        $message = $nepali[$message] ?? $message;
    }
    return $values ? strtr($message, $values) : $message;
}

function te($message, $values = [])
{
    return e(t($message, $values));
}

/** Format a price, e.g. "Rs. 499" or "Rs. 12.50". */
function money($amount)
{
    $amount = (float)$amount;
    $decimals = (floor($amount) == $amount) ? 0 : 2;
    return t(CURRENCY) . ' ' . number_format($amount, $decimals);
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Queue a message that is shown once on the next page (type: success, error, info). */
function flash($type, $message)
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes()
{
    $items = isset($_SESSION['flash']) ? $_SESSION['flash'] : [];
    unset($_SESSION['flash']);
    return $items;
}

/* ------------------------------------------------------------------ */
/* CSRF protection for every POST form                                 */
/* ------------------------------------------------------------------ */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid()
{
    $sent = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

/** Stop and send the visitor back if the form token is missing or wrong. */
function require_csrf($backTo)
{
    if (!csrf_valid()) {
        flash('error', t('Your session expired. Please try again.'));
        redirect($backTo);
    }
}

/* ------------------------------------------------------------------ */
/* Input helpers                                                       */
/* ------------------------------------------------------------------ */

/** Read a trimmed text value from $_POST. */
function post_text($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

/** Remove spaces, dashes and brackets from a phone number. */
function normalize_phone($phone)
{
    $phone = strtr((string)$phone, [
        '०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4',
        '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9',
    ]);
    return preg_replace('/[\s\-().]/u', '', $phone) ?? '';
}

function valid_phone($phone)
{
    return (bool)preg_match('/^\+?[0-9]{7,15}$/', $phone);
}

function site_phone_link()
{
    $number = normalize_phone(SITE_PHONE);
    $label = e(SITE_PHONE);
    return valid_phone($number) ? '<a href="tel:' . e($number) . '">' . $label . '</a>' : $label;
}

function string_length($text)
{
    return preg_match_all('/./su', $text) ?: strlen($text);
}

/* ------------------------------------------------------------------ */
/* Cart (stored in the session, keyed by food id)                      */
/* ------------------------------------------------------------------ */

function cart_count()
{
    $count = 0;
    if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $count += (int)$item['quantity'];
        }
    }
    return $count;
}

function cart_total($cart)
{
    $total = 0;
    foreach ($cart as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

/**
 * Refresh the cart from the database so names and prices are always current,
 * and drop anything that was deleted or marked "not available" meanwhile.
 * Returns the cleaned cart.
 */
function sync_cart($conn)
{
    $cart = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
    if (!$cart) {
        return [];
    }

    $ids = array_map('intval', array_keys($cart));
    $list = implode(',', $ids); // integers only, safe to inline
    $fresh = [];
    $result = $conn->query("SELECT id, name, price, photo, availability FROM foods WHERE id IN ($list)");
    while ($row = $result->fetch_assoc()) {
        $fresh[(int)$row['id']] = $row;
    }

    $removed = [];
    foreach ($cart as $id => $item) {
        $id = (int)$id;
        if (!isset($fresh[$id]) || $fresh[$id]['availability'] !== 'available') {
            $removed[] = t($item['name']);
            unset($cart[$id]);
            continue;
        }
        $cart[$id]['name']  = $fresh[$id]['name'];
        $cart[$id]['price'] = (float)$fresh[$id]['price'];
        $cart[$id]['photo'] = $fresh[$id]['photo'];
    }
    $_SESSION['cart'] = $cart;

    if ($removed) {
        $message = count($removed) > 1
            ? '{items} are no longer available and were removed from your cart.'
            : '{items} is no longer available and was removed from your cart.';
        flash('info', t($message, ['{items}' => implode(', ', $removed)]));
    }
    return $cart;
}

/* ------------------------------------------------------------------ */
/* Orders                                                              */
/* ------------------------------------------------------------------ */

function status_label($status)
{
    $labels = [
        'pending'    => 'Pending',
        'processing' => 'Preparing',
        'completed'  => 'Completed',
        'cancelled'  => 'Cancelled',
    ];
    return isset($labels[$status]) ? $labels[$status] : ucfirst((string)$status);
}

/** The orders table stores a time (HH:MM:SS); older data may hold a full date. */
function format_order_time($value)
{
    global $siteLanguage;
    $value = (string)$value;
    if (preg_match('/^\d{2}:\d{2}/', $value)) {
        return substr($value, 0, 5);
    }
    $stamp = strtotime($value);
    return $stamp ? date($siteLanguage === 'ne' ? 'd/m/Y, H:i' : 'd M Y, H:i', $stamp) : $value;
}

/* ------------------------------------------------------------------ */
/* Food photos                                                         */
/* ------------------------------------------------------------------ */

/**
 * URL for a stored photo path such as "menu/momo.jpg".
 * Returns '' when the file is missing so pages can show a fallback.
 */
function photo_src($photo, $fromAdmin = false)
{
    $photo = trim((string)$photo);
    if ($photo === '' || strpos($photo, '..') !== false) {
        return '';
    }
    if (!is_file(__DIR__ . '/../admin/' . $photo)) {
        return '';
    }
    $parts = array_map('rawurlencode', explode('/', $photo));
    return ($fromAdmin ? '' : 'admin/') . implode('/', $parts);
}

/** An <img> for a food photo, or a neutral placeholder if there is none. */
function food_photo($photo, $alt = '', $fromAdmin = false, $eager = false)
{
    $src = photo_src($photo, $fromAdmin);
    if ($src === '') {
        return '<span class="photo-fallback" role="img" aria-label="' . te('No photo available') . '">' . icon('utensils') . '</span>';
    }
    return '<img src="' . e($src) . '" alt="' . e($alt) . '"' . ($eager ? '' : ' loading="lazy"') . '>';
}

/** Category shown for a food row (older rows may have an empty category). */
function food_category($row)
{
    return (isset($row['category']) && $row['category'] !== '') ? $row['category'] : 'Specials';
}

/** How many dishes each category has: ['Starters' => 3, ...] (all categories present). */
function category_counts($conn)
{
    $counts = array_fill_keys(CATEGORIES, 0);
    $result = $conn->query('SELECT category, COUNT(*) AS total FROM foods GROUP BY category');
    while ($row = $result->fetch_assoc()) {
        $name = food_category($row);
        if (isset($counts[$name])) {
            $counts[$name] += (int)$row['total'];
        }
    }
    return $counts;
}

/* ------------------------------------------------------------------ */
/* Icons (inline SVG, so nothing external has to load)                 */
/* ------------------------------------------------------------------ */

function icon($name, $class = '')
{
    static $paths = [
        'cart'     => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
        'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'moon'     => '<path d="M20.9 13.35A9 9 0 0 1 10.65 3.1 9 9 0 1 0 20.9 13.35Z"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'x'        => '<path d="M18 6 6 18M6 6l12 12"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'minus'    => '<path d="M5 12h14"/>',
        'trash'    => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'phone'    => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail'     => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'pin'      => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'utensils' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>',
        'bag'      => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'send'     => '<path d="m22 2-7 20-4-9-9-4 20-7z"/><path d="M22 2 11 13"/>',
        'truck'    => '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'tag'      => '<path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1"/>',
        'chef'     => '<path d="M6 13.87A4 4 0 0 1 7.5 6a5.5 5.5 0 0 1 9 0A4 4 0 0 1 18 13.87V21H6z"/><path d="M6 17h12"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'message'  => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'edit'     => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6"/><path d="M10 14 21 3"/>',
        'arrow-right' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'play'     => '<path d="m8 5 12 7-12 7z"/>',
        'pause'    => '<path d="M9 5v14m6-14v14"/>',
        'home'     => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'image'    => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
    ];
    $inner = isset($paths[$name]) ? $paths[$name] : '';
    return '<svg class="icon' . ($class ? ' ' . e($class) : '') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . $inner . '</svg>';
}
