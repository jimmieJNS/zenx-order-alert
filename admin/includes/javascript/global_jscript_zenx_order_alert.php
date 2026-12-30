<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX Order Alert - admin injection.
 * Loaded in <head> on admin pages for signed-in admins; starts the
 * new-order poller/chime. Skips print-style pages.
 * @license GNU General Public License v2.0
 */
if (!defined('IS_ADMIN_FLAG') || empty($_SESSION['admin_id'])) {
    return;
}
if (defined('ZENX_ORDER_ALERT_ENABLED') && ZENX_ORDER_ALERT_ENABLED !== '1') {
    return;
}
$zenxOaCmd = (string)($_GET['cmd'] ?? '');
if (preg_match('/invoice|packingslip|print/i', $zenxOaCmd)) {
    return;
}
global $db;
$zenxOaInitial = 0;
try {
    $zenxOaQ = $db->Execute("SELECT COALESCE(MAX(orders_id),0) AS mx FROM " . TABLE_ORDERS);
    if (!$zenxOaQ->EOF) {
        $zenxOaInitial = (int)$zenxOaQ->fields['mx'];
    }
} catch (Throwable $e) {
}
$zenxOaConfig = [
    'endpoint' => 'ajax.php?act=ZenxOrderAlert&method=poll',
    'initial' => $zenxOaInitial,
    'context' => 'admin',
    'ordersUrl' => zen_href_link(FILENAME_ORDERS),
    'pollSeconds' => defined('ZENX_ORDER_ALERT_POLL_SECONDS') ? (int)ZENX_ORDER_ALERT_POLL_SECONDS : 20,
    'repeatSeconds' => defined('ZENX_ORDER_ALERT_REPEAT_SECONDS') ? (int)ZENX_ORDER_ALERT_REPEAT_SECONDS : 60,
];
echo '<script>window.ZENX_ORDER_ALERT_CONFIG=' . json_encode($zenxOaConfig) . ';</script>' . "\n";
echo '<script src="' . htmlspecialchars(DIR_WS_CATALOG
    . 'zc_plugins/ZenxOrderAlert/v1.0.4/catalog/includes/templates/template_default/jscript/zenx_order_alert.js?v=20261213',
    ENT_QUOTES, 'UTF-8') . '" defer></script>' . "\n";
unset($zenxOaCmd, $zenxOaInitial, $zenxOaQ, $zenxOaConfig);
