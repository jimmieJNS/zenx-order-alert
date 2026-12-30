<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
define('FILENAME_ZENX_ORDER_ALERT', 'zenx_order_alert');
// Preserved configuration keys (see installer): expose zenx_ constant
// names aliasing the stored values so code reads the new names.
if (!defined('ZENX_ORDER_ALERT_ENABLED') && defined('JNS_ORDER_ALERT_ENABLED')) define('ZENX_ORDER_ALERT_ENABLED', JNS_ORDER_ALERT_ENABLED);
if (!defined('ZENX_ORDER_ALERT_POLL_SECONDS') && defined('JNS_ORDER_ALERT_POLL_SECONDS')) define('ZENX_ORDER_ALERT_POLL_SECONDS', JNS_ORDER_ALERT_POLL_SECONDS);
if (!defined('ZENX_ORDER_ALERT_REPEAT_SECONDS') && defined('JNS_ORDER_ALERT_REPEAT_SECONDS')) define('ZENX_ORDER_ALERT_REPEAT_SECONDS', JNS_ORDER_ALERT_REPEAT_SECONDS);
