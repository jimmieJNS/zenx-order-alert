<?php
/**
 * zenX Order Alert - admin injection.
 * Loaded in <head> on admin pages for signed-in admins; starts the
 * new-order poller/chime. Skips print-style pages.
 * @license GNU General Public License v2.0
 */
if (!defined('IS_ADMIN_FLAG') || empty($_SESSION['admin_id'])) {
    return;
}
if (defined('JNS_ORDER_ALERT_ENABLED') && JNS_ORDER_ALERT_ENABLED !== '1') {
    return;
}
$jnsOaCmd = (string)($_GET['cmd'] ?? '');
if (preg_match('/invoice|packingslip|print/i', $jnsOaCmd)) {
    return;
}
global $db;
$jnsOaInitial = 0;
try {
    $jnsOaQ = $db->Execute("SELECT COALESCE(MAX(orders_id),0) AS mx FROM " . TABLE_ORDERS);
    if (!$jnsOaQ->EOF) {
        $jnsOaInitial = (int)$jnsOaQ->fields['mx'];
    }
} catch (Throwable $e) {
}
$jnsOaConfig = [
    'endpoint' => 'ajax.php?act=JnsOrderAlert&method=poll',
    'initial' => $jnsOaInitial,
    'context' => 'admin',
    'ordersUrl' => zen_href_link(FILENAME_ORDERS),
    'pollSeconds' => defined('JNS_ORDER_ALERT_POLL_SECONDS') ? (int)JNS_ORDER_ALERT_POLL_SECONDS : 20,
    'repeatSeconds' => defined('JNS_ORDER_ALERT_REPEAT_SECONDS') ? (int)JNS_ORDER_ALERT_REPEAT_SECONDS : 60,
];
echo '<script>window.JNS_ORDER_ALERT_CONFIG=' . json_encode($jnsOaConfig) . ';</script>' . "\n";
echo '<script src="' . htmlspecialchars(DIR_WS_CATALOG
    . 'zc_plugins/JnsOrderAlert/v1.0.0/catalog/includes/templates/template_default/jscript/jns_order_alert.js?v=20261213',
    ENT_QUOTES, 'UTF-8') . '" defer></script>' . "\n";
unset($jnsOaCmd, $jnsOaInitial, $jnsOaQ, $jnsOaConfig);
