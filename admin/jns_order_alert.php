<?php
/** Tools > Order Alert settings.
 * @license GNU General Public License v2.0
 */
require 'includes/application_top.php';
global $db, $messageStack;

function jns_oa_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function jns_oa_current($key, $default = '') { return defined($key) ? constant($key) : $default; }
function jns_oa_save($key, $value) {
    global $db;
    $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
        . zen_db_input($value) . "' WHERE configuration_key = '" . zen_db_input($key) . "'");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_JNS_ORDER_ALERT));
    }
    jns_oa_save('JNS_ORDER_ALERT_ENABLED', !empty($_POST['enabled']) ? '1' : '0');
    $poll = max(5, min(300, (int)($_POST['poll_seconds'] ?? 20)));
    $repeat = max(15, min(900, (int)($_POST['repeat_seconds'] ?? 60)));
    jns_oa_save('JNS_ORDER_ALERT_POLL_SECONDS', (string)$poll);
    jns_oa_save('JNS_ORDER_ALERT_REPEAT_SECONDS', (string)$repeat);
    jns_oa_save('JNS_ORDER_ALERT_EXCLUDED_STATUS_NAMES', trim((string)($_POST['excluded_status_names'] ?? '')));
    jns_oa_save('JNS_ORDER_ALERT_EXCLUDED_PAYMENT_CODES', trim((string)($_POST['excluded_payment_codes'] ?? '')));
    $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
    $messageStack->add_session('Order Alert settings saved.', 'success');
    zen_redirect(zen_href_link(FILENAME_JNS_ORDER_ALERT));
}

$enabled = jns_oa_current('JNS_ORDER_ALERT_ENABLED', '1') === '1';
$poll = (int)jns_oa_current('JNS_ORDER_ALERT_POLL_SECONDS', '20');
$repeat = (int)jns_oa_current('JNS_ORDER_ALERT_REPEAT_SECONDS', '60');
$excludedNames = jns_oa_current('JNS_ORDER_ALERT_EXCLUDED_STATUS_NAMES', 'Cancelled,Canceled,Refunded,Quote,Quote Only,Quote-Only');
$excludedCodes = jns_oa_current('JNS_ORDER_ALERT_EXCLUDED_PAYMENT_CODES', 'posinstore');
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Order Alert</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>Order Alert</h1>
<p>When a new <strong>online</strong> order comes in, every signed-in admin
page and the POS register play a chime and show a green toast with the order
number, customer and total. The chime repeats until someone clicks the toast
to dismiss it. Orders rung up on the POS itself do not chime, and neither do
cancelled, refunded or quote-only orders.</p>
<p>Browsers only allow sound after someone has clicked or typed on the page,
so click anywhere once after opening admin or the register. The
<strong>🔔 Order alerts</strong> button at the bottom-right of each screen
mutes/unmutes that computer only; unmuting plays a test chime.</p>
<?php if ($enabled) { ?>
<div class="alert alert-success">Order Alert is on.</div>
<?php } else { ?>
<div class="alert alert-info">Order Alert is off everywhere.</div>
<?php } ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_JNS_ORDER_ALERT); ?>">
<input type="hidden" name="securityToken" value="<?php echo jns_oa_e($_SESSION['securityToken'] ?? ''); ?>">
<div class="form-group">
<label><input type="checkbox" name="enabled" value="1"<?php echo $enabled ? ' checked' : ''; ?>>
 Enable order alert chime in admin and POS</label>
</div>
<div class="form-group">
<label>Check for new orders every
<input type="number" name="poll_seconds" class="form-control" style="max-width:120px;display:inline-block;"
 min="5" max="300" value="<?php echo $poll; ?>"> seconds</label>
</div>
<div class="form-group">
<label>Repeat the chime every
<input type="number" name="repeat_seconds" class="form-control" style="max-width:120px;display:inline-block;"
 min="15" max="900" value="<?php echo $repeat; ?>"> seconds until dismissed (max 10 repeats)</label>
</div>
<div class="form-group">
<label>Never chime for orders in these statuses (status names, comma-separated; matched by name, not id)<br>
<input type="text" name="excluded_status_names" class="form-control" style="max-width:560px"
 value="<?php echo jns_oa_e($excludedNames); ?>"></label>
</div>
<div class="form-group">
<label>Never chime for these payment module codes (comma-separated, prefix match; e.g. a POS code)<br>
<input type="text" name="excluded_payment_codes" class="form-control" style="max-width:560px"
 value="<?php echo jns_oa_e($excludedCodes); ?>"></label>
</div>
<button type="submit" class="btn btn-primary">Save</button>
</form>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
