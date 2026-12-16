=== PrimeWebLabs Content Exporter ===
Contributors: primeweblabs
Tags: export, csv, json, custom post types, taxonomy
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds CSV and JSON Export buttons to all Post Types, Custom Post Types, Taxonomies, and Media Library with global field controls under Tools.

== Description ==

**PrimeWebLabs Content Exporter** adds one-click **Export** buttons to all WordPress admin list screens—including Posts, Pages, any Custom Post Type, all Taxonomies, and the Media Library—while respecting your active list-table filters (search, status, date, author, MIME type, and taxonomy filters).

A global settings page under **Tools -> PrimeWebLabs Content Exporter** gives administrators full control over export format, enabled post types and taxonomies, and which core or custom meta fields are included or excluded in exports.

= How It Works =

1. **Automatic Discovery:** The plugin dynamically detects all UI-visible (`show_ui => true`) Post Types, Taxonomies, and the Media Library (`upload.php` in both List and Grid views).
2. **Filter-Aware Export URLs:** Clicking **Export** next to the page heading sends a nonce-verified request to `admin-post.php` carrying any active search, status, date, author, MIME type, or taxonomy filters.
3. **Batched Querying & Streaming:** Records are fetched in batches of `200` and streamed directly to your browser as a UTF-8 BOM-encoded CSV file or structured JSON file.
4. **Global Field Rules:** Every export follows your configured inclusion/exclusion rules under **Tools -> PrimeWebLabs Content Exporter**.

= Key Features =

* **Universal Admin Export Buttons:** Works automatically with Posts, Pages, Custom Post Types, Categories, Tags, Custom Taxonomies, and the Media Library.
* **CSV & JSON Formats:** Export UTF-8 BOM-encoded CSV files (ready for Microsoft Excel and Google Sheets) or pretty-printed JSON files.
* **Global Field Controls (Tools -> PrimeWebLabs Content Exporter):**
  * Toggle individual core fields for Posts/CPTs, Media Library attachments, and Taxonomies with **Select All / Deselect All** helpers.
  * Control custom/meta fields (`none`, `public` only excluding `_` keys, or `all` including private `_` keys).
  * Force-include or exclude specific meta keys via comma- or newline-separated lists.
  * Enable or exclude specific Post Types, Taxonomies, or Media Library export buttons.
* **Quick Export:** Trigger an export for any enabled Post Type, Taxonomy, or Media Library directly from the Tools settings page.

= Performance & Security =

* **Zero Frontend Overhead:** Assets are enqueued strictly on admin list screens (`edit.php`, `upload.php`, `edit-tags.php`) and the plugin's Tools page (`tools_page_primeweblabs-content-exporter`). Nothing loads on the public frontend.
* **Memory-Safe Batching:** Queries posts and attachments in batches of `200` items to reduce memory pressure on large sites.
* **Strict Access & Nonce Checks:** Every export request verifies a WordPress nonce (`check_admin_referer`) and checks entity-level capabilities (`edit_posts`, `upload_files`, `manage_terms`, `manage_options`).
* **CSV Formula-Injection Protection:** Neutralizes spreadsheet formula prefixes (`=`, `+`, `-`, `@`, tab, carriage return) in CSV output.

= Compatibility with WordPress Core Modules =

* **Block Editor (Gutenberg) & Classic Editor:** Exports raw `post_content` cleanly—preserving Gutenberg block markup (`<!-- wp:... -->`) as well as Classic Editor content—with zero editor conflicts.
* **Custom Post Types & Taxonomies:** Automatically supports any CPT or taxonomy registered with `show_ui => true`.
* **Media Library List & Grid Views:** Injects the Export button cleanly in both `upload.php` view modes.
* **Clean Uninstall:** Deactivating keeps your settings intact; deleting the plugin runs `uninstall.php` to remove `pwl_export_data_settings` from `wp_options`.

= Support & Source Code =

* **Developer Website:** [Prime Web Labs](https://primeweblabs.com)
* **GitHub Repository:** [primeweblabs/primeweblabs-content-exporter](https://github.com/primeweblabs/primeweblabs-content-exporter)
* **Issue Tracker:** [GitHub Issues](https://github.com/primeweblabs/primeweblabs-content-exporter/issues)

== Installation ==

1. Upload the `primeweblabs-content-exporter` folder to `/wp-content/plugins/`, or install the ZIP via **Plugins -> Add New -> Upload Plugin**.
2. Activate **PrimeWebLabs Content Exporter** through the **Plugins** menu in WordPress.
3. Go to **Tools -> PrimeWebLabs Content Exporter** to choose your default format (`CSV` or `JSON`), enabled post types/taxonomies, and included/excluded fields.
4. Visit any Post Type, Custom Post Type, Taxonomy, or Media Library screen and click **Export** next to the page heading.

== Frequently Asked Questions ==

= Does this work with Custom Post Types and Custom Taxonomies registered by any theme or plugin? =

Yes. PrimeWebLabs Content Exporter dynamically discovers all post types and taxonomies registered with `show_ui => true`, and lets you disable specific ones under **Tools -> PrimeWebLabs Content Exporter**.

= Does exporting respect my active list-table filters? =

Yes. If you filter a list table by search keyword, status, date, author, MIME type, or taxonomy before clicking **Export**, only matching records are exported.

= Can I exclude private meta keys starting with an underscore? =

Yes. Under **Tools -> PrimeWebLabs Content Exporter**, set **Custom / Meta Fields** to *Include public meta fields (excludes keys starting with _)* or list specific keys in **Exclude Meta Keys**.

= Is the plugin compatible with the Block Editor (Gutenberg)? =

Yes. It does not load scripts on post editing screens and exports `post_content` with Gutenberg block comments intact.

= Does the plugin send any data externally? =

No. All exports are generated locally inside your WordPress admin and streamed directly to your browser.

= What happens when I deactivate or delete the plugin? =

Deactivating the plugin preserves your export settings. Deleting the plugin from the **Plugins** screen runs `uninstall.php` to remove `pwl_export_data_settings` from `wp_options`.

== Screenshots ==

1. Global export settings under Tools -> PrimeWebLabs Content Exporter with format, entity, and field controls.
2. Post list screen showing the native Export button next to the page heading.
3. Exported UTF-8 CSV and JSON output respecting active filters and field rules.

== Changelog ==

= 1.0.0 =
* Initial release of PrimeWebLabs Content Exporter.
* Added CSV (UTF-8 BOM with formula-injection protection) and JSON export buttons for all Post Types, Custom Post Types, Taxonomies, and Media Library (List & Grid views).
* Added filter-aware querying, batched exports (200 records per batch), and global field/meta controls under Tools -> PrimeWebLabs Content Exporter.
