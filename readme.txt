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

A global settings page under **Tools → PrimeWebLabs Content Exporter** gives administrators full control over which fields and metadata are included or excluded in exports.

### Key Features

* **Works with Any Theme or CPT:** Automatically discovers all UI-visible Post Types, Custom Post Types, Taxonomies, and Media Library items.
* **CSV & JSON Formats:** Export UTF-8 BOM-encoded CSV files (ready for Excel and Google Sheets) or structured JSON files.
* **Global Field Controls (Tools → PrimeWebLabs Content Exporter):**
  * Include or exclude individual core fields for Posts/CPTs, Media Library attachments, and Taxonomies.
  * Control custom/meta fields (`none`, `public` only, or `all` including private `_` keys).
  * Force-include or exclude specific meta keys via comma- or newline-separated lists.
  * Enable or disable the Export button per Post Type, Taxonomy, or Media Library.
* **Filter-Aware Exports:** Exporting from a filtered list table exports matching records only.
* **Security & Performance:** Nonce verification, per-entity capability checks, batched querying (`200` items per batch), CSV formula-injection protection, and clean uninstall.

### Source Code & Support

* **GitHub Repository:** [https://github.com/primeweblabs/primeweblabs-content-exporter](https://github.com/primeweblabs/primeweblabs-content-exporter)
* **Issue Tracker:** [https://github.com/primeweblabs/primeweblabs-content-exporter/issues](https://github.com/primeweblabs/primeweblabs-content-exporter/issues)

== Installation ==

1. Upload the `primeweblabs-content-exporter` folder to `/wp-content/plugins/` or install the ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate **PrimeWebLabs Content Exporter** through the **Plugins** menu in WordPress.
3. Go to **Tools → PrimeWebLabs Content Exporter** to configure your default format (`CSV` or `JSON`) and included/excluded fields.
4. Visit any Post Type, Custom Post Type, Taxonomy, or Media Library screen and click the **Export** button next to the page title.

== Frequently Asked Questions ==

= Does this work with Custom Post Types and Custom Taxonomies registered by any theme or plugin? =
Yes. PrimeWebLabs Content Exporter dynamically discovers all post types and taxonomies with `show_ui => true`.

= Can I exclude private meta keys starting with an underscore? =
Yes. Under **Tools → PrimeWebLabs Content Exporter**, set **Custom / Meta Fields** to *Include public meta fields (excludes keys starting with _)* or list specific keys in **Exclude Meta Keys**.

= Does the plugin send any data externally? =
No. All exports are generated locally inside your WordPress admin and streamed directly to your browser.

== Changelog ==

= 1.0.0 =
* Initial release with CSV/JSON exports for all Post Types, Custom Post Types, Taxonomies, and Media Library, plus global field controls under Tools -> PrimeWebLabs Content Exporter.
