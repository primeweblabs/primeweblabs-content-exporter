# PrimeWebLabs Content Exporter

A lightweight, theme-independent WordPress plugin that adds one-click **CSV** and **JSON** **Export** buttons to all Post Types, Custom Post Types, Taxonomies, and the Media Library, paired with a global field inclusion/exclusion settings page under **Tools → PrimeWebLabs Content Exporter**.

- **Author:** [Prime Web Labs](https://primeweblabs.com)
- **Repository:** https://github.com/primeweblabs/primeweblabs-content-exporter
- **Issues:** https://github.com/primeweblabs/primeweblabs-content-exporter/issues
- **License:** GPLv2 or later (`LICENSE`)
- **Requires WordPress:** 6.0+
- **Requires PHP:** 8.0+

---

## How It Works

1. **Automatic Discovery:** Dynamically detects all UI-visible (`show_ui => true`) Post Types, Taxonomies, and the Media Library (`upload.php` in both List and Grid views).
2. **Filter-Aware Export URLs:** Clicking **Export** sends a nonce-verified request to `admin-post.php` with any active search, status, date, author, MIME type, or taxonomy filters.
3. **Batched Querying & Streaming:** Fetches records in batches of `200` and streams UTF-8 BOM-encoded CSV or pretty-printed JSON directly to your browser.
4. **Global Field Rules:** Every export honors the field and meta inclusion/exclusion rules configured under **Tools → PrimeWebLabs Content Exporter**.

---

## Key Features

- **Universal Admin Export Buttons:**
  - Automatically discovers all UI-visible (`show_ui => true`) Post Types (Posts, Pages, and any Custom Post Type), Taxonomies, and the Media Library (`upload.php`, both List and Grid views).
  - Places a native **Export** button next to the page heading / *Add New* action.
  - Preserves active list-table filters (`s`, `post_status`, `m`, `author`, `post_mime_type`, and taxonomy query vars).
- **Global Export Settings (`Tools → PrimeWebLabs Content Exporter`):**
  - Choose default export format: **CSV** (UTF-8 BOM for Excel & Google Sheets) or **JSON**.
  - Enable or exclude specific Post Types, Taxonomies, and Media Library export buttons.
  - Toggle individual core fields per entity group (with **Select All / Deselect All** controls):
    - **Posts & CPTs:** `ID`, `post_title`, `post_name`, `post_status`, `post_type`, `post_date`, `post_modified`, `post_author`, `post_parent`, `menu_order`, `post_excerpt`, `post_content`, `permalink`, `featured_image_url`, `taxonomies`.
    - **Media Library:** `ID`, `title`, `filename`, `file_url`, `mime_type`, `alt_text`, `caption`, `description`, `uploaded_date`, `author`, `parent_post_id`, `filesize`, `dimensions`.
    - **Taxonomies:** `term_id`, `name`, `slug`, `taxonomy`, `description`, `parent`, `count`, `term_link`.
  - **Custom / Meta Field Controls:** Choose `none`, `public` (excludes `_` private keys), or `all`, plus **Force Include** and **Exclude** meta-key lists.
  - **Quick Export:** Export any enabled Post Type, Taxonomy, or Media Library directly from the Tools page.
- **Performance, Security & Compatibility:**
  - Zero frontend overhead—assets load strictly on `edit.php`, `upload.php`, `edit-tags.php`, and `tools_page_primeweblabs-content-exporter`.
  - Nonce verification (`wp_nonce_url` / `check_admin_referer`) and per-entity capability checks (`edit_posts`, `upload_files`, `manage_terms`, `manage_options`).
  - Batched database queries (`200` items per batch) for memory-safe exports.
  - CSV formula-injection neutralization for cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r`.
  - Block Editor (Gutenberg) and Classic Editor compatible (`post_content` preserves block markup).
  - Clean uninstall via `uninstall.php` (`delete_option( 'pwl_export_data_settings' )`).

---

## Installation

1. Clone or download this repository into `wp-content/plugins/primeweblabs-content-exporter/`:
   ```bash
   git clone https://github.com/primeweblabs/primeweblabs-content-exporter.git wp-content/plugins/primeweblabs-content-exporter
   ```
2. Activate **PrimeWebLabs Content Exporter** under **Plugins → Installed Plugins**.
3. Configure your format and included/excluded fields under **Tools → PrimeWebLabs Content Exporter**.

---

## Plugin Structure

```text
primeweblabs-content-exporter/
├── assets/
│   ├── css/admin-export.css
│   └── js/admin-export.js
├── includes/
│   ├── class-pwl-export-buttons.php
│   ├── class-pwl-export-handler.php
│   └── class-pwl-export-settings.php
├── LICENSE
├── primeweblabs-content-exporter.php
├── README.md
├── readme.txt
└── uninstall.php
```

---

## Support & Contributing

- **Developer Website:** [Prime Web Labs](https://primeweblabs.com)
- **GitHub Repository:** https://github.com/primeweblabs/primeweblabs-content-exporter
- **Issue Tracker:** https://github.com/primeweblabs/primeweblabs-content-exporter/issues
