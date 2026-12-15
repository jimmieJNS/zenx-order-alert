# zenX Order Alert

Audio alert for new online orders in Zen Cart admin and on the POS
register. Signed-in admin pages and the POS poll for new orders; a new
online order plays a chime and shows a dismissible toast with the order
number, customer and total. The chime repeats (default every 60s, max
10) until dismissed. POS-created, cancelled, refunded and quote-only
orders never chime.

- Per-computer mute/test bell (bottom-right); browsers require one
  click/keypress on the page before sound can play.
- Settings: Tools > Order Alert (enable, poll seconds, repeat seconds).
- Encapsulated plugin; no core files modified.

License: GNU General Public License v2.0.

## Install

1. Back up your store files and database first, and test on a copy of your store if you can.
2. Unzip the package and upload the `JnsOrderAlert` folder into your Zen Cart `zc_plugins/` directory so the plugin files sit at exactly `zc_plugins/JnsOrderAlert/v1.0.0/` (with `manifest.php` inside that `v1.0.0` folder). Do not copy its `admin/` or `catalog/` files into your store's core folders — this is an encapsulated plugin and no core files are edited.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find **zenX Order Alert**, and click **Install**.
4. If your admin profile does not see the new menu item, go to **Admin > Admins > Admin Profiles**, edit your profile, and tick the new page (the Superuser profile is granted automatically).
5. Open **Tools > Order Alert** to check timings. Browsers only allow sound after a click/keypress on the page, so click once on each admin/POS screen; the bell button mutes that computer only.

## Upgrade

1. Back up files and database.
2. Replace the contents of `zc_plugins/JnsOrderAlert/v1.0.0/` with the new package's `v1.0.0` contents (or, for a future version, upload the new version folder beside the old one, e.g. `zc_plugins/JnsOrderAlert/v1.1.0/`).
3. In **Modules > Plugin Manager**, run **Upgrade** if offered, otherwise **Install** again. The installer is idempotent: existing tables, settings and data are kept, and only missing pieces are created.
- Excluded orders are now matched by order-status **name** and payment-module code, never by hard-coded status ids. New settings (Tools > Order Alert): excluded status names (default `Cancelled,Canceled,Refunded,Quote,Quote Only,Quote-Only`) and excluded payment codes (default `posinstore`, for POS-rung orders). Adjust them to your store's status names and POS payment code.

## Uninstall

In **Modules > Plugin Manager**, select **zenX Order Alert** and click **Uninstall**, then delete the `zc_plugins/JnsOrderAlert/` folder if Plugin Manager leaves it behind. Uninstalling removes the admin page registration and deletes the `JNS_ORDER_ALERT_*` configuration keys. The shared `zenX` configuration group row is left in place because other zenX plugins may use it.

## Purge / data retention

Retained after uninstall: no plugin tables are created and no files are written. The only residue is the shared `zenX` row in `prefix_configuration_group` (harmless, and possibly used by other zenX plugins) and each browser's mute preference in that browser's local storage.

To purge completely, uninstall first, then optionally run (only if no other zenX plugin uses the group):

```sql
DELETE FROM prefix_configuration WHERE configuration_key LIKE 'JNS\_ORDER\_ALERT\_%';
DELETE FROM prefix_configuration_group WHERE configuration_group_title = 'zenX';
```

In the SQL below, replace `prefix_` with your store's actual `DB_PREFIX` value from `includes/configure.php` (on many stores it is empty, in which case delete `prefix_` entirely). Take a database backup before running any purge SQL; purging is permanent and cannot be undone by reinstalling.

## External services

None. No external service is contacted. Admin and POS pages poll your own store (`ajax.php?act=JnsOrderAlert&method=poll`, signed-in admin/POS sessions only) for new orders; order numbers, customer names and totals are shown only in that signed-in browser. The chime is generated in the browser; no audio or data leaves the store.
