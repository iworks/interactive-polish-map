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

**Main features:**

* Multiple maps — each map is a post with its own links and appearance settings.
* **Interactive Polish Map** block, **[interactive-polish-map]** shortcode and a widget.
* Per-map settings: size, voivodeships list position, color style, custom colors.
* 16 voivodeships, each with an optional link (URL, `#fragment` or site-relative path).
* Option to hide voivodeships without a link; the list shows only linked ones.
* One-click import of the legacy (pre-2.0) configuration into a Default Map.

== Frequently Asked Questions ==

= How do I display a map? =

There are three ways:

1. **Block** — in the block editor, add the "Interactive Polish Map" block and pick a map.
2. **Shortcode** — place `[interactive-polish-map]` (uses the Default Map) or `[interactive-polish-map id="X"]` where `X` is the map's ID. You can copy the shortcode with one click from the Maps list.
3. **Widget** — Appearance > Widgets, add the "Interactive Polish Map" widget.

= How do I link a voivodeship to a page or URL? =

Edit the map (Maps > Edit), and in the **Voivodeships** metabox enter a URL for each province. Accepted values are:

* full URLs: `https://example.com/page/`
* in-page fragments: `#offers`
* site-relative paths: `/about-us/`

Voivodeships left empty are not clickable. With the "Hide voivodeships without link" option they disappear from the map; otherwise they keep their background but are not clickable, and the list shows only the linked voivodeships.

= How do I mark a map as the default one? =

Edit the map and enable the **Default Map** checkbox. A map marked as default is used by the shortcode and the block when no specific map is selected. There can be only one default map.

= Can I have more than one map? =

Yes. Every map is a separate post (Maps > Add New) with its own links and settings. Use the block, the shortcode with an `id`, or the widget to choose which map to display.

= How do I change colors and size? =

Go to **Settings > Interactive Polish Map** for global defaults, or edit a single map and use its **Settings** metabox: map size, voivodeships list position, color style (default, auto-adjust, or your own foreground/border colors).

= Is the map responsive? =

Yes. The map scales to the width of its container. No extra configuration is needed.

= Does the plugin work with the block editor (Gutenberg)? =

Yes. The "Interactive Polish Map" block is a native block; picking a map copies its settings into the block.

= I used an older version of the plugin. Where did my settings go? =

Nothing is lost. After the update, an admin notice will offer one-click import: your old options are converted into a "Default Map" post and the legacy options are removed. Every map is then editable separately.

= Where can I report a bug or contribute code? =

The plugin is developed on GitHub: [iworks/interactive-polish-map](https://github.com/iworks/interactive-polish-map). Bug reports and pull requests are welcome. The plugin's text domain is also ready for translation on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/interactive-polish-map/).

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

= 2.0.2 - 2026-xx-xx =
* Fix: `skills-lock.json` (skills CLI lockfile, machine-local agent tooling) is no longer shipped in release ZIPs.
* Fix: local `.po`/`.mo` files are no longer shipped in the WordPress.org ZIP — translations come from `translate.wordpress.org`; only the `.pot` template ships.

= 2.0.1 - 2026-12-16 =
* Fix: `etc/options.php` was missing from release ZIPs (excluded by build copy rules), causing a fatal error on activation — it now ships with every release.
* Fix: output escaping in the assistance metaboxes (Plugin Check errors) — dynamic content, strings, and URL translations are now escaped.
* New: release verification step (`bun run verify-release`, also part of every build) — checks versioning rules, require targets, and `php -l` over staged files.

= 2.0.0 - 2026-12-04 =
* New: maps are now posts (post type `iworks_map`) — each map has its own Voivodeships metabox with 16 province URL fields and a Settings metabox (size, list position, color style, colors, hide empty voivodeships) stored per map.
* New: the shortcode accepts the map post: `[interactive-polish-map id="X"]` uses that map's links and settings; without `id` it falls back to the Default Map. Invalid ids fall back too.
* New: one-click import of the previous configuration into a "Default Map" post — old options are migrated and removed.
* New: the shortcode column on the Maps list table — copy `[interactive-polish-map id="X"]` with one click.
* New: voivodeship URLs accept full `https?://` URLs, in-page `#fragment` anchors, and site-relative `/path` values.
* New: the "Hide voivodeships without link" option — hides empty voivodeships on the map; when off, empty voivodeships keep their background but are not clickable.
* New: the list shows only voivodeships that have a link.
* New: picking a map in the block editor copies the map's settings (size, list position, hide empty) into the block.
* New: custom REST endpoint `/interactive-polish-map/v1/maps` feeds the block editor map selector.
* The [iWorks Options](https://github.com/iworks/wordpress-options-class) module has been updated to 3.1.2.
* The [iWorks Rate](https://github.com/iworks/iworks-rate) module has been updated to 2.3.3.
* The build process has been migrated from Grunt to Bun (`bun run build`).
* Security: added nonce and capability checks (`edit_post`) when saving Map meta fields.
* Security: meta values are sanitized on save (dates stored as integers, strings via `sanitize_text_field()`).
* Security: meta values are escaped in the admin list table (`esc_html()`).
* Security: options sanitization improved — colors use `sanitize_hex_color()`, radio options are validated against allowlists.
* Security: widget output is sanitized and escaped; removed broken cache and `extract()` usage.
* Security: voivodeship URLs are strictly validated on save (only `http(s)`, `#fragment`, or site-relative paths; anything else is dropped).
* Fixed: widget translations were using a wrong text domain (`interactive_polish_map` instead of `interactive-polish-map`).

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

