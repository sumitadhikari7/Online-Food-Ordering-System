<?php
if (!isset($liveOrderChannels) || live_order_refresh_request()) {
    return;
}
$settings = live_order_settings();
$prefix = $liveOrderPrefix ?? '';
?>
<?php if ($settings): ?>
<script src="https://js.pusher.com/8.3.0/pusher.min.js" defer></script>
<?php endif; ?>
<script src="<?= e($prefix) ?>assets/js/live-orders.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/live-orders.js') ?>"
        data-key="<?= e($settings['key'] ?? '') ?>"
        data-cluster="<?= e($settings['cluster'] ?? '') ?>"
        data-auth="<?= e($prefix) ?>order_channel_auth.php"
        data-csrf="<?= e(csrf_token()) ?>" defer></script>
