# zenX Order Alert

Audio alert for new online orders in Zen Cart admin and on the POS
register. Signed-in admin pages and the POS poll for new orders; a new
online order plays a chime and shows a dismissible toast with the order
number, customer and total. The chime repeats (default every 60s, max
10) until dismissed. POS-created, cancelled, refunded and quote-only
orders never chime.

- Per-computer mute/test bell (bottom-right); browsers require one
  click/keypress on the page before sound can play.
- Settings: Tools > zenX Order Alert (enable, poll seconds, repeat seconds).
- Encapsulated plugin; no core files modified.

License: GNU General Public License v2.0.

## Upgrading from v1.0.0 or earlier (plugin renamed in v1.0.1)

v1.0.1 ships under the new plugin folder `ZenxOrderAlert` (earlier releases used a different folder name). Upload `zc_plugins/ZenxOrderAlert/v1.0.1/`, then install it in Admin > Modules > Plugin Manager. The installer migrates the old registration automatically: the old plugin entry and admin page are removed, admin-profile access moves to the new zenX Order Alert page, and stored setting helpers are rewritten to the new names. Configuration keys, tables, settings and data are unchanged, so no setup is lost. The stored configuration keys are unchanged, so your enabled/poll/repeat choices carry over. After the new version shows as installed and enabled, delete the old plugin folder from `zc_plugins/`.

## Uninstall

Admin > Modules > Plugin Manager > uninstall, then delete
`zc_plugins/ZenxOrderAlert/` to remove the files. Settings are
removed by the uninstaller; no order data is touched.

Requires Zen Cart 2.0.0-2.2.3.

- v1.0.2 (2026-12-21): admin tabs Overview/Settings/How It Works, sectioned settings, search, sticky save, dark/light. Layout only.

## v1.0.3 (2026-12-23)

Compatibility widened to Zen Cart 2.0.0-2.2.3 (PHP 8.0+). Installer configuration key writes/deletes now fall back to direct DB writes on 2.0.0. No settings or data changes; upgrade via Plugin Manager as usual and delete the old version folder afterwards.


## v1.0.4 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
