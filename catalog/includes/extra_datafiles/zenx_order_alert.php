<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** zenX Order Alert catalog constants. GPL v2.0 */
if (!defined('FILENAME_ZENX_ORDER_ALERT')) define('FILENAME_ZENX_ORDER_ALERT', 'zenx_order_alert');
// Preserved configuration keys (see installer): zenx_ aliases.
if (!defined('ZENX_ORDER_ALERT_ENABLED') && defined('JNS_ORDER_ALERT_ENABLED')) define('ZENX_ORDER_ALERT_ENABLED', JNS_ORDER_ALERT_ENABLED);
if (!defined('ZENX_ORDER_ALERT_POLL_SECONDS') && defined('JNS_ORDER_ALERT_POLL_SECONDS')) define('ZENX_ORDER_ALERT_POLL_SECONDS', JNS_ORDER_ALERT_POLL_SECONDS);
if (!defined('ZENX_ORDER_ALERT_REPEAT_SECONDS') && defined('JNS_ORDER_ALERT_REPEAT_SECONDS')) define('ZENX_ORDER_ALERT_REPEAT_SECONDS', JNS_ORDER_ALERT_REPEAT_SECONDS);
