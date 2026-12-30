<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX Order Alert - POS register injection.
 * On POS pages with a signed-in staff member, starts the new-order
 * poller/chime. POS-created orders never chime (see the ajax poll).
 * @license GNU General Public License v2.0
 */
class zcObserverZenxOrderAlert extends base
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
        if (defined('ZENX_ORDER_ALERT_ENABLED') && ZENX_ORDER_ALERT_ENABLED !== '1') {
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
            'endpoint' => DIR_WS_CATALOG . 'ajax.php?act=ZenxOrderAlert&method=poll',
            'initial' => $initial,
            'context' => 'pos',
            'ordersUrl' => null,
            'pollSeconds' => defined('ZENX_ORDER_ALERT_POLL_SECONDS') ? (int)ZENX_ORDER_ALERT_POLL_SECONDS : 20,
            'repeatSeconds' => defined('ZENX_ORDER_ALERT_REPEAT_SECONDS') ? (int)ZENX_ORDER_ALERT_REPEAT_SECONDS : 60,
        ];
        echo '<script>window.ZENX_ORDER_ALERT_CONFIG=' . json_encode($config) . ';</script>' . "\n";
        echo '<script src="' . htmlspecialchars(DIR_WS_CATALOG
            . 'zc_plugins/ZenxOrderAlert/v1.0.4/catalog/includes/templates/template_default/jscript/zenx_order_alert.js?v=20261213',
            ENT_QUOTES, 'UTF-8') . '" defer></script>' . "\n";
    }
}
