=== Interactive Polish Map  ===
Contributors: iworks
Donate link: https://ko-fi.com/iworks?utm_source=interactive-polish-map&utm_medium=readme-donate
Tags: block, map, poland, svg, interactive
Requires at least: PLUGIN_REQUIRES_WORDPRESS
Tested up to: PLUGIN_TESTED_WORDPRESS
Stable tag: PLUGIN_VERSION
Requires PHP: PLUGIN_REQUIRES_PHP
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

PLUGIN_DESCRIPTION

== Description ==

The best way to convert a list of Polish regions into a stylish clickable SVG map.

Each map is a separate post: set a URL for any province you want to be clickable, adjust size, colors and the voivodeships list position — all per map. Voivodeships without a link can stay visible (not clickable) or be hidden on the map, and the list shows only the linked voivodeships. One map can be marked as the Default Map and used by the shortcode or the block without any extra configuration.

The map is fully responsive — no action from you is required.

== Installation ==

There are 3 ways to install this plugin:

= The super easy way =

1. **Log in** to your WordPress Admin panel.
1. **Go to: Plugins > Add New.**
1. **Type** ‘Interactive Polish Map’ into the Search Plugins field and hit Enter. Once found, you can view details such as the point release, rating and description.
1. **Click** Install Now. After clicking the link, you’ll be asked if you’re sure you want to install the plugin.
1. **Click** Yes, and WordPress completes the installation.
1. **Activate** the plugin.
1. A new menu `Interactive Polish Map` in `Settings` will appear in your Admin Menu.
1. Create a map under **Maps > Add New**, set province links, and place the **Interactive Polish Map** block or the **[interactive-polish-map]** shortcode in your post or page.

***

= The easy way =

1. Download the plugin (.zip file) on the right column of this page
1. In your Admin, go to menu Plugins > Add
1. Select button `Upload Plugin`
1. Upload the .zip file you just downloaded
1. Activate the plugin
1. A new menu `Interactive Polish Map` in `Settings` will appear in your Admin Menu.
1. Create a map under **Maps > Add New**, set province links, and place the **Interactive Polish Map** block or the **[interactive-polish-map]** shortcode in your post or page.

***

= The old and reliable way (FTP) =

1. Upload `interactive-polish-map` folder to the `/wp-content/plugins/` directory
1. Activate the plugin through the 'Plugins' menu in WordPress
1. A new menu `Interactive Polish Map` in `Settings` will appear in your Admin Menu.
1. Create a map under **Maps > Add New**, set province links, and place the **Interactive Polish Map** block or the **[interactive-polish-map]** shortcode in your post or page.

== Changelog ==

= 2.0.0 - 2026-12-04 =
* NEW: Maps are now posts (post type `iworks_map`) — each map has its own Voivodeships metabox with 16 province URL fields and a Settings metabox (size, list position, color style, colors, hide empty voivodeships) stored per map.
* NEW: Shortcode accepts the map post: `[interactive-polish-map id="X"]` uses that map's links and settings; without `id` it falls back to the Default Map. Invalid ids fall back too.
* NEW: One-click import of the previous configuration into a "Default Map" post — old options are migrated and removed.
* NEW: Shortcode column on the Maps list table — copy `[interactive-polish-map id="X"]` with one click.
* NEW: Voivodeship URLs accept full `https?://` URLs, in-page `#fragment` anchors, and site-relative `/path` values.
* NEW: "Hide voivodeships without link" option — hides empty voivodeships on the map; when off, empty voivodeships keep their background but are not clickable.
* NEW: The list shows only voivodeships that have a link.
* NEW: Picking a map in the block editor copies the map's settings (size, list position, hide empty) into the block.
* NEW: Custom REST endpoint `/interactive-polish-map/v1/maps` feeds the block editor map selector.
* The [iWorks Options](https://github.com/iworks/wordpress-options-class) module has been updated to 3.1.2.
* The [iWorks Rate](https://github.com/iworks/iworks-rate) module has been updated to 2.3.3.
* The build process has been migrated from Grunt to Bun (`bun run build`).
* SECURITY: Added nonce and capability checks (`edit_post`) when saving Map meta fields.
* SECURITY: Meta values are sanitized on save (dates stored as integers, strings via `sanitize_text_field()`).
* SECURITY: Meta values are escaped in the admin list table (`esc_html()`).
* SECURITY: Options sanitization improved — colors use `sanitize_hex_color()`, radio options are validated against allowlists.
* SECURITY: Widget output is sanitized and escaped; removed broken cache and `extract()` usage.
* SECURITY: Voivodeship URLs are strictly validated on save (only `http(s)`, `#fragment`, or site-relative paths; anything else is dropped).
* FIXED: Widget translations were using a wrong text domain (`interactive_polish_map` instead of `interactive-polish-map`).

= 1.2.1 - 2025-01-18 =
* The [iWorks Options](https://github.com/iworks/wordpress-options-class) module has been updated to 2.9.6.
* The [iWorks Rate](https://github.com/iworks/iworks-rate) module has been updated to 2.2.3.
* The function `strip_tags()` has been replaced by the function `wp_strip_all_tags()`.
* The function `rand()` has been replaced by the function `wp_rand()`.

= 1.1 - 2015-08-08 =
* IMPROVEMENT: Update method of WP_Widget - remove deprecated constructor.
* BUGFIX: Handle some notices about undefined variables.

= 1.0.2 - 2012-03-03 =
* BUGFIX: Shortcode always place map on top of entry (echo was used instead of return)

= 1.0.1 - 2011-02-04 =
* BUGFIX: Shortcode always place map on top of entry (echo was used instead of return)

= 1.0 - 2011-02-04 =
* NEW: Added widget.
* NEW: Added option to choose list.
* NEW: Added Polish translation.
* NEW: Created POT file.
* Changed: js files was merged to one.
* Changed: css files was merged to one.

= 0.1 - 2011-01-29 =
* NEW : Init revision.

