<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/** Tools > Order Alert settings.
 * @license GNU General Public License v2.0
 */
require 'includes/application_top.php';
global $db, $messageStack;

function zenx_oa_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function zenx_oa_current($key, $default = '') { return defined($key) ? constant($key) : $default; }
function zenx_oa_save($key, $value) {
    global $db;
    $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
        . zen_db_input($value) . "' WHERE configuration_key = '" . zen_db_input($key) . "'");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_ORDER_ALERT));
    }
    zenx_oa_save('JNS_ORDER_ALERT_ENABLED', !empty($_POST['enabled']) ? '1' : '0');
    $poll = max(5, min(300, (int)($_POST['poll_seconds'] ?? 20)));
    $repeat = max(15, min(900, (int)($_POST['repeat_seconds'] ?? 60)));
    zenx_oa_save('JNS_ORDER_ALERT_POLL_SECONDS', (string)$poll);
    zenx_oa_save('JNS_ORDER_ALERT_REPEAT_SECONDS', (string)$repeat);
    $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
    $messageStack->add_session('Order Alert settings saved.', 'success');
    zen_redirect(zen_href_link(FILENAME_ZENX_ORDER_ALERT));
}

$enabled = zenx_oa_current('JNS_ORDER_ALERT_ENABLED', '1') === '1';
$poll = (int)zenx_oa_current('JNS_ORDER_ALERT_POLL_SECONDS', '20');
$repeat = (int)zenx_oa_current('JNS_ORDER_ALERT_REPEAT_SECONDS', '60');
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Order Alert</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zenx-oa-tabs{position:sticky;top:0;z-index:30;display:flex;flex-wrap:wrap;gap:6px;padding:10px 0;margin:14px 0;background:inherit}
.zenx-oa-tab{appearance:none;border:1px solid #337ab7;background:#fff;color:#23527c;border-radius:999px;padding:8px 18px;font-weight:600;cursor:pointer}
.zenx-oa-tab:hover{background:#eaf2fb}.zenx-oa-tab.active{background:#337ab7;color:#fff}
.zenx-oa-pane{display:none}.zenx-oa-pane.active{display:block}
.zenx-oa-toolbar{position:sticky;top:52px;z-index:25;display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px;border:1px solid #ddd;border-radius:8px;margin-bottom:14px;background:#f7f7f7}
.zenx-oa-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px}
.zenx-oa-card{border:1px solid #ddd;border-radius:8px;padding:14px 16px;background:#fff}
.zenx-oa-card h3{margin:0 0 6px;font-size:14px;text-transform:uppercase;letter-spacing:.04em;color:#666}
.zenx-oa-card .zenx-oa-big{font-size:22px;font-weight:700}
.zenx-oa-row{display:grid;grid-template-columns:minmax(220px,1fr) minmax(240px,1.4fr);gap:8px 24px;align-items:center;padding:12px 0;border-bottom:1px solid #e5e5e5}
.zenx-oa-row label{margin:0}.zenx-oa-help{display:block;font-weight:400;color:#666;margin-top:3px}
.zenx-oa-section{border:1px solid #ddd;border-radius:8px;padding:6px 18px 14px;margin-bottom:16px;background:#fff}
.zenx-oa-section>summary{cursor:pointer;font-size:18px;font-weight:600;padding:12px 0}
.zenx-oa-savebar{position:sticky;bottom:0;z-index:25;display:flex;gap:12px;align-items:center;padding:12px 0;background:inherit}
.zenx-oa-unsaved{display:none;color:#8a6d3b;font-weight:600}.zenx-oa-unsaved.show{display:inline}
.zenx-oa-badge{display:inline-block;border-radius:999px;padding:2px 10px;font-weight:600;background:#eaf2fb;color:#23527c}
.zenx-oa-badge.ok{background:#dff0d8;color:#2d662d}.zenx-oa-badge.bad{background:#f2dede;color:#8b2e2e}
@media(max-width:700px){.zenx-oa-row{grid-template-columns:1fr}}
@media(prefers-color-scheme:dark){
 .zenx-oa-tab{background:#2b3440;color:#cfe3f7;border-color:#5b8dc0}.zenx-oa-tab:hover{background:#364454}.zenx-oa-tab.active{background:#2f6fb3;color:#fff}
 .zenx-oa-toolbar{background:#232b35;border-color:#44515f}.zenx-oa-section,.zenx-oa-card{background:#232b35;border-color:#44515f}
 .zenx-oa-row{border-color:#3a4653}.zenx-oa-help,.zenx-oa-card h3{color:#aeb9c4}
 .zenx-oa-badge{background:#2b3440;color:#cfe3f7}.zenx-oa-badge.ok{background:#24402a;color:#b7e1b7}.zenx-oa-badge.bad{background:#4a2b2b;color:#f0c0c0}.zenx-oa-unsaved{color:#f0c36d}
}
html[data-theme="dark"] .zenx-oa-tab,body.dark .zenx-oa-tab{background:#2b3440;color:#cfe3f7;border-color:#5b8dc0}
html[data-theme="dark"] .zenx-oa-tab.active,body.dark .zenx-oa-tab.active{background:#2f6fb3;color:#fff}
html[data-theme="dark"] .zenx-oa-toolbar,body.dark .zenx-oa-toolbar{background:#232b35;border-color:#44515f}
html[data-theme="dark"] .zenx-oa-section,body.dark .zenx-oa-section,html[data-theme="dark"] .zenx-oa-card,body.dark .zenx-oa-card{background:#232b35;border-color:#44515f}
html[data-theme="dark"] .zenx-oa-row,body.dark .zenx-oa-row{border-color:#3a4653}
html[data-theme="dark"] .zenx-oa-help,body.dark .zenx-oa-help,html[data-theme="dark"] .zenx-oa-card h3,body.dark .zenx-oa-card h3{color:#aeb9c4}
html[data-theme="dark"] .zenx-oa-badge.ok,body.dark .zenx-oa-badge.ok{background:#24402a;color:#b7e1b7}
html[data-theme="dark"] .zenx-oa-badge.bad,body.dark .zenx-oa-badge.bad{background:#4a2b2b;color:#f0c0c0}
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>zenX Order Alert
<?php if ($enabled) { ?><span class="zenx-oa-badge ok">On</span><?php } else { ?><span class="zenx-oa-badge bad">Off</span><?php } ?>
</h1>
<p>When a new <strong>online</strong> order comes in, every signed-in admin
page and the POS register play a chime and show a green toast with the order
number, customer and total.</p>

<nav class="zenx-oa-tabs" role="tablist" aria-label="Order Alert sections">
<button type="button" class="zenx-oa-tab" role="tab" data-oa-tab="overview">Overview</button>
<button type="button" class="zenx-oa-tab" role="tab" data-oa-tab="settings">Settings</button>
<button type="button" class="zenx-oa-tab" role="tab" data-oa-tab="how-it-works">How It Works</button>
</nav>

<section class="zenx-oa-pane" id="overview" role="tabpanel">
<h2>Overview</h2>
<?php if ($enabled) { ?>
<div class="alert alert-success">Order Alert is on.</div>
<?php } else { ?>
<div class="alert alert-info">Order Alert is off everywhere.</div>
<?php } ?>
<div class="zenx-oa-cards">
<div class="zenx-oa-card"><h3>Status</h3><div class="zenx-oa-big"><?php echo $enabled ? 'On' : 'Off'; ?></div>
<p><?php echo $enabled ? 'Admin and POS chime on new online orders.' : 'No chime anywhere until turned back on in Settings.'; ?></p></div>
<div class="zenx-oa-card"><h3>Check for new orders</h3><div class="zenx-oa-big"><?php echo $poll; ?>s</div>
<p>How often admin and POS look for a new online order.</p></div>
<div class="zenx-oa-card"><h3>Repeat the chime</h3><div class="zenx-oa-big"><?php echo $repeat; ?>s</div>
<p>Repeats until dismissed, max 10 repeats.</p></div>
</div>
<p><button type="button" class="btn btn-primary" data-oa-goto="settings">Change settings</button>
<button type="button" class="btn btn-default" data-oa-goto="how-it-works">How it works</button></p>
</section>

<section class="zenx-oa-pane" id="settings" role="tabpanel">
<h2>Settings</h2>
<div class="zenx-oa-toolbar"><input type="search" class="form-control" id="zenx-oa-settings-search" placeholder="Search settings" style="max-width:320px"><button type="button" class="btn btn-default" id="zenx-oa-expand">Expand all</button><button type="button" class="btn btn-default" id="zenx-oa-collapse">Collapse all</button></div>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_ORDER_ALERT); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_oa_e($_SESSION['securityToken'] ?? ''); ?>">
<details class="zenx-oa-section" open><summary>Alert</summary>
<div class="zenx-oa-row" data-search="enable order alert chime admin pos on off"><label for="zenx-oa-enabled">Enable order alert chime in admin and POS<span class="zenx-oa-help">Turns the chime and toast on or off everywhere. A single computer can still be muted with its own bell button.</span></label><div><input type="checkbox" id="zenx-oa-enabled" name="enabled" value="1"<?php echo $enabled ? ' checked' : ''; ?>> <span class="zenx-oa-badge <?php echo $enabled ? 'ok' : 'bad'; ?>"><?php echo $enabled ? 'On' : 'Off'; ?></span></div></div>
</details>
<details class="zenx-oa-section" open><summary>Timing</summary>
<div class="zenx-oa-row" data-search="check for new orders every poll seconds"><label for="zenx-oa-poll">Check for new orders every (seconds)<span class="zenx-oa-help">How often signed-in admin pages and the POS look for a new online order. 5 to 300 seconds.</span></label><div><input type="number" id="zenx-oa-poll" name="poll_seconds" class="form-control" style="max-width:140px" min="5" max="300" value="<?php echo $poll; ?>"></div></div>
<div class="zenx-oa-row" data-search="repeat chime every seconds until dismissed"><label for="zenx-oa-repeat">Repeat the chime every (seconds)<span class="zenx-oa-help">The chime repeats at this interval until someone clicks the toast to dismiss it, max 10 repeats. 15 to 900 seconds.</span></label><div><input type="number" id="zenx-oa-repeat" name="repeat_seconds" class="form-control" style="max-width:140px" min="15" max="900" value="<?php echo $repeat; ?>"></div></div>
</details>
<div class="zenx-oa-savebar"><button type="submit" class="btn btn-primary">Save</button><span class="zenx-oa-unsaved" id="zenx-oa-unsaved">Unsaved changes</span></div>
</form>
</section>

<section class="zenx-oa-pane" id="how-it-works" role="tabpanel">
<h2>How It Works</h2>
<details class="zenx-oa-section" open><summary>New online orders</summary>
<p>When a new <strong>online</strong> order comes in, every signed-in admin
page and the POS register play a chime and show a green toast with the order
number, customer and total. The chime repeats until someone clicks the toast
to dismiss it. Orders rung up on the POS itself do not chime, and neither do
cancelled, refunded or quote-only orders.</p>
</details>
<details class="zenx-oa-section" open><summary>Sound and the bell button</summary>
<p>Browsers only allow sound after someone has clicked or typed on the page,
so click anywhere once after opening admin or the register. The
<strong>🔔 Order alerts</strong> button at the bottom-right of each screen
mutes/unmutes that computer only; unmuting plays a test chime.</p>
</details>
</section>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
<script>
(function(){
 var tabs=[].slice.call(document.querySelectorAll('.zenx-oa-tab'));
 var panes=[].slice.call(document.querySelectorAll('.zenx-oa-pane'));
 function show(id){ if(!document.getElementById(id)) id='overview';
  tabs.forEach(function(t){var on=t.getAttribute('data-oa-tab')===id;t.classList.toggle('active',on);t.setAttribute('aria-selected',on?'true':'false');});
  panes.forEach(function(p){p.classList.toggle('active',p.id===id);});
  if(location.hash!=='#'+id) history.replaceState(null,'','#'+id);
 }
 tabs.forEach(function(t){t.addEventListener('click',function(){show(t.getAttribute('data-oa-tab'));});});
 document.querySelectorAll('[data-oa-goto]').forEach(function(b){b.addEventListener('click',function(){show(b.getAttribute('data-oa-goto'));});});
 show((location.hash||'#overview').slice(1));
 window.addEventListener('hashchange',function(){show((location.hash||'#overview').slice(1));});
 var ss=document.getElementById('zenx-oa-settings-search');
 if(ss) ss.addEventListener('input',function(){var q=ss.value.toLowerCase();
  document.querySelectorAll('.zenx-oa-row[data-search]').forEach(function(r){r.style.display=r.getAttribute('data-search').indexOf(q)>-1?'':'none';});
  document.querySelectorAll('#settings .zenx-oa-section').forEach(function(d){if(q)d.open=true;});
 });
 var ex=document.getElementById('zenx-oa-expand'),co=document.getElementById('zenx-oa-collapse');
 if(ex)ex.addEventListener('click',function(){document.querySelectorAll('.zenx-oa-section').forEach(function(d){d.open=true;});});
 if(co)co.addEventListener('click',function(){document.querySelectorAll('.zenx-oa-section').forEach(function(d){d.open=false;});});
 var form=document.querySelector('#settings form'),warn=document.getElementById('zenx-oa-unsaved');
 if(form&&warn){form.addEventListener('input',function(){warn.classList.add('show');});
  form.addEventListener('change',function(){warn.classList.add('show');});
  form.addEventListener('submit',function(){warn.classList.remove('show');});
  window.addEventListener('beforeunload',function(e){if(warn.classList.contains('show')){e.preventDefault();e.returnValue='';}});}
})();
</script>
</body>
</html>
