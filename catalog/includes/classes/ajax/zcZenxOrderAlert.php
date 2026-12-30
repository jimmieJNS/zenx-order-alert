<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX Order Alert poll endpoint.
 * Reached via ajax.php?act=ZenxOrderAlert&method=poll from both the
 * admin (admin session) and the POS register (catalog session with a
 * signed-in POS staff member). Returns online orders newer than the
 * caller's baseline. POS-created orders, cancelled/refunded orders and
 * quote-only orders never alert.
 * @license GNU General Public License v2.0
 */
class zcZenxOrderAlert extends base
{
    public function poll()
    {
        global $db;
        $isAdmin = !empty($_SESSION['admin_id']);
        $isPos = !empty($_SESSION['POSstaff']);
        if (!$isAdmin && !$isPos) {
            return ['ok' => false, 'error' => 'not_signed_in'];
        }
        if (defined('ZENX_ORDER_ALERT_ENABLED') && ZENX_ORDER_ALERT_ENABLED !== '1') {
            return ['ok' => false, 'error' => 'disabled'];
        }
        $since = isset($_GET['since']) ? max(0, (int)$_GET['since']) : 0;

        $latest = $since;
        $q = $db->Execute("SELECT COALESCE(MAX(orders_id),0) AS mx FROM " . TABLE_ORDERS);
        if (!$q->EOF) {
            $latest = max($latest, (int)$q->fields['mx']);
        }

        $orders = [];
        $q = $db->Execute(
            "SELECT orders_id, customers_name, order_total, date_purchased
               FROM " . TABLE_ORDERS . "
              WHERE orders_id > " . $since . "
                AND payment_module_code NOT LIKE 'posinstore%'
                AND orders_status NOT IN (8, 9, 12)
              ORDER BY orders_id ASC
              LIMIT 20"
        );
        while (!$q->EOF) {
            $orders[] = [
                'id' => (int)$q->fields['orders_id'],
                'name' => (string)$q->fields['customers_name'],
                'total' => round((float)$q->fields['order_total'], 2),
                'date' => (string)$q->fields['date_purchased'],
            ];
            $q->MoveNext();
        }
        return ['ok' => true, 'latest' => $latest, 'orders' => $orders];
    }
}
