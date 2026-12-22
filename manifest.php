<?php
/**
 * @license GNU General Public License v2.0
 */
return [
    'pluginVersion' => 'v1.0.2',
    'pluginName' => 'zenX Order Alert',
    'pluginDescription' => 'Audio alert for new online orders in admin and on the POS register: polls for new orders, plays a chime and shows a dismissible toast with the order number and total. POS-created orders do not chime. Per-browser mute/test bell included.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v220', 'v221', 'v222'],
    'changelog' => 'v1.0.2 2026-12-21: admin page restyled - Overview/Settings/How It Works tabs, sectioned settings, search, sticky save, dark/light. Layout only, no config or alert behavior changes; v1.0.1 2026-12-17: plugin folder and internal names renamed to zenX (ZenxOrderAlert folder, zenx_* classes/functions/admin page/CSS/JS/session/language names), with installer migration from the pre-rename registration, admin page and stored setting helpers - configuration keys, tables, settings and data unchanged, delete the old plugin folder after installing; v1.0.0 2026-12-13: initial release',
    'pluginGroups' => [],
];
