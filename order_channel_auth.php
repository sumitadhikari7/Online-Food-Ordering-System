<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/live_orders.php';

header('Cache-Control: no-store');
header('Content-Type: application/json');

$settings = live_order_settings();
$channel = post_text('channel_name');
$socket = post_text('socket_id');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$settings || !csrf_valid()
    || !preg_match('/^[0-9]{1,20}\.[0-9]{1,20}$/D', $socket)) {
    http_response_code(403);
    exit;
}

$authorized = $channel === 'private-admin-orders' && !empty($_SESSION['username']);
if (preg_match('/^private-order-([1-9][0-9]{0,9})$/D', $channel, $match)) {
    $authorized = in_array((int)$match[1], $_SESSION['tracked_order_ids'] ?? [], true);
}
if (!$authorized) {
    http_response_code(403);
    exit;
}

$signature = hash_hmac('sha256', $socket . ':' . $channel, $settings['secret']);
echo json_encode(['auth' => $settings['key'] . ':' . $signature]);
