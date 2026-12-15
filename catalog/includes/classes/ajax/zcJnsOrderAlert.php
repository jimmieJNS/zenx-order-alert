<?php
/**
 * zenX Order Alert poll endpoint.
 * Reached via ajax.php?act=JnsOrderAlert&method=poll from both the
 * admin (admin session) and the POS register (catalog session with a
 * signed-in POS staff member). Returns online orders newer than the
 * caller's baseline. POS-created orders, cancelled/refunded orders and
 * quote-only orders never alert.
 * @license GNU General Public License v2.0
 */
class zcJnsOrderAlert extends base
{
    public function poll()
    {
        global $db;
        $isAdmin = !empty($_SESSION['admin_id']);
        $isPos = !empty($_SESSION['POSstaff']);
        if (!$isAdmin && !$isPos) {
            return ['ok' => false, 'error' => 'not_signed_in'];
        }
        if (defined('JNS_ORDER_ALERT_ENABLED') && JNS_ORDER_ALERT_ENABLED !== '1') {
            return ['ok' => false, 'error' => 'disabled'];
        }
        $since = isset($_GET['since']) ? max(0, (int)$_GET['since']) : 0;

        $latest = $since;
        $q = $db->Execute("SELECT COALESCE(MAX(orders_id),0) AS mx FROM " . TABLE_ORDERS);
        if (!$q->EOF) {
            $latest = max($latest, (int)$q->fields['mx']);
        }

        // Exclusions are resolved by status NAME and payment-code prefix,
        // never by hard-coded status ids (those differ per store).
        $excludedStatusIds = [];
        $names = defined('JNS_ORDER_ALERT_EXCLUDED_STATUS_NAMES')
            ? JNS_ORDER_ALERT_EXCLUDED_STATUS_NAMES
            : 'Cancelled,Canceled,Refunded,Quote,Quote Only,Quote-Only';
        $nameList = array_values(array_filter(array_map('trim', explode(',', (string)$names))));
        if ($nameList) {
            $quoted = implode(',', array_map(function ($n) {
                return "'" . zen_db_input(strtolower($n)) . "'";
            }, $nameList));
            $sq = $db->Execute("SELECT DISTINCT orders_status_id FROM " . TABLE_ORDERS_STATUS
                . " WHERE LOWER(orders_status_name) IN (" . $quoted . ")");
            while (!$sq->EOF) {
                $excludedStatusIds[] = (int)$sq->fields['orders_status_id'];
                $sq->MoveNext();
            }
        }
        $where = "orders_id > " . $since;
        if ($excludedStatusIds) {
            $where .= " AND orders_status NOT IN (" . implode(',', $excludedStatusIds) . ")";
        }
        $codes = defined('JNS_ORDER_ALERT_EXCLUDED_PAYMENT_CODES')
            ? JNS_ORDER_ALERT_EXCLUDED_PAYMENT_CODES : 'posinstore';
        foreach (array_filter(array_map('trim', explode(',', (string)$codes))) as $code) {
            $where .= " AND payment_module_code NOT LIKE '" . zen_db_input($code) . "%'";
        }
        $orders = [];
        $q = $db->Execute(
            "SELECT orders_id, customers_name, order_total, date_purchased
               FROM " . TABLE_ORDERS . "
              WHERE " . $where . "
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
