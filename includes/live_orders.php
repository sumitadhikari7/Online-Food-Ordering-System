<?php

function live_order_settings()
{
    $path = __DIR__ . '/live-orders-config.php';
    try {
        $local = is_file($path) ? require $path : [];
    } catch (Throwable $error) {
        error_log('Bhokluma live orders: could not read live-orders-config.php.');
        return null;
    }
    if (!is_array($local)) {
        return null;
    }
    $settings = [
        'app_id' => (string)($local['app_id'] ?? getenv('PUSHER_APP_ID')),
        'key' => (string)($local['key'] ?? getenv('PUSHER_KEY')),
        'secret' => (string)($local['secret'] ?? getenv('PUSHER_SECRET')),
        'cluster' => (string)($local['cluster'] ?? getenv('PUSHER_CLUSTER')),
    ];
    if (!ctype_digit($settings['app_id'])
        || !preg_match('/^[a-z0-9]+$/iD', $settings['key'])
        || !preg_match('/^[a-z0-9-]+$/D', $settings['cluster'])
        || $settings['secret'] === '') {
        return null;
    }
    return $settings;
}

function publish_order_change($orderId)
{
    $settings = live_order_settings();
    if (!$settings || !function_exists('curl_init')) {
        return;
    }

    // The event only signals a change. The browser fetches details from Bhokluma.
    $body = json_encode([
        'name' => 'orders-changed',
        'channels' => ['private-admin-orders', 'private-order-' . (int)$orderId],
        'data' => '{}',
    ]);
    $path = '/apps/' . $settings['app_id'] . '/events';
    $query = http_build_query([
        'auth_key' => $settings['key'],
        'auth_timestamp' => time(),
        'auth_version' => '1.0',
        'body_md5' => md5($body),
    ]);
    $signature = hash_hmac('sha256', "POST\n$path\n$query", $settings['secret']);
    $url = 'https://api-' . $settings['cluster'] . '.pusher.com' . $path . '?' . $query . '&auth_signature=' . $signature;
    $request = curl_init($url);
    if ($request === false) {
        return;
    }
    curl_setopt_array($request, [
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 1000,
        CURLOPT_TIMEOUT_MS => 2000,
    ]);
    curl_exec($request);
    $status = (int)curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    if ($status !== 200) {
        error_log('Bhokluma live orders: Pusher publish failed (HTTP ' . $status . ').');
    }
}

function live_order_refresh_request()
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
        && ($_SERVER['HTTP_X_BHOKLUMA_ORDERS'] ?? '') === 'refresh';
}
