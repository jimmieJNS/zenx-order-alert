<?php
/**
 * zenX Order Alert - POS register injection.
 * On POS pages with a signed-in staff member, starts the new-order
 * poller/chime. POS-created orders never chime (see the ajax poll).
 * @license GNU General Public License v2.0
 */
class zcObserverJnsOrderAlert extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_HTML_HEAD_END']);
    }

    public function updateNotifyHtmlHeadEnd(&$class, $eventID, $paramsArray)
    {
        if (($_GET['main_page'] ?? '') !== 'zxpos') {
            return;
        }
        if (empty($_SESSION['POSstaff'])) {
            return;
        }
        if (defined('JNS_ORDER_ALERT_ENABLED') && JNS_ORDER_ALERT_ENABLED !== '1') {
            return;
        }
        global $db;
        $initial = 0;
        try {
            $q = $db->Execute("SELECT COALESCE(MAX(orders_id),0) AS mx FROM " . TABLE_ORDERS);
            if (!$q->EOF) {
                $initial = (int)$q->fields['mx'];
            }
        } catch (Throwable $e) {
        }
        $config = [
            'endpoint' => DIR_WS_CATALOG . 'ajax.php?act=JnsOrderAlert&method=poll',
            'initial' => $initial,
            'context' => 'pos',
            'ordersUrl' => null,
            'pollSeconds' => defined('JNS_ORDER_ALERT_POLL_SECONDS') ? (int)JNS_ORDER_ALERT_POLL_SECONDS : 20,
            'repeatSeconds' => defined('JNS_ORDER_ALERT_REPEAT_SECONDS') ? (int)JNS_ORDER_ALERT_REPEAT_SECONDS : 60,
        ];
        echo '<script>window.JNS_ORDER_ALERT_CONFIG=' . json_encode($config) . ';</script>' . "\n";
        echo '<script src="' . htmlspecialchars(DIR_WS_CATALOG
            . 'zc_plugins/JnsOrderAlert/v1.0.0/catalog/includes/templates/template_default/jscript/jns_order_alert.js?v=20261213',
            ENT_QUOTES, 'UTF-8') . '" defer></script>' . "\n";
    }
}
