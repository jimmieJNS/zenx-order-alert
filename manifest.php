<?php
/**
 * @license GNU General Public License v2.0
 */
return [
    'pluginVersion' => 'v1.0.0',
    'pluginName' => 'zenX Order Alert',
    'pluginDescription' => 'Audio alert for new online orders in admin and on the POS register: polls for new orders, plays a chime and shows a dismissible toast with the order number and total. POS-created orders do not chime. Per-browser mute/test bell included.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v2.2.0', 'v2.2.1', 'v2.2.2'],
    'changelog' => 'v1.0.0 2026-12-13: initial release; 2026-12-14 vanilla-stock fix (still v1.0.0, never published): integer pluginId, DB_PREFIX/core-table constants with legacy-table adoption where the plugin owns tables, guarded optional dependencies, complete Install/Upgrade/Uninstall/Purge/External-services documentation',
    'pluginGroups' => [],
];
