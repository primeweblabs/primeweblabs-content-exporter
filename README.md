# PWL Export Data

A lightweight, theme-independent WordPress plugin that adds one-click **CSV** and **JSON** **Export** buttons to all Post Types, Custom Post Types, Taxonomies, and the Media Library, paired with a global field inclusion/exclusion settings page under **Tools → PWL Export Data**.

- **Repository:** https://github.com/primeweblabs/pwl-export-data
- **License:** GPLv2 or later (`LICENSE`)
- **Requires WordPress:** 6.0+
- **Requires PHP:** 8.0+

---

## Features

- **Universal Admin Export Buttons:**
  - Automatically discovers all UI-visible (`show_ui => true`) Post Types (Posts, Pages, and any Custom Post Type), Taxonomies, and the Media Library (`upload.php`, both List and Grid views).
  - Places a native **Export** button next to the page heading / *Add New* action.
  - Preserves active list-table filters (search query `s`, `post_status`, date `m`, `author`, `post_mime_type`, and taxonomy filters).
- **Global Export Settings (`Tools → PWL Export Data`):**
  - Choose default export format: **CSV** (UTF-8 BOM for Excel & Google Sheets) or **JSON**.
  - Enable or exclude specific Post Types, Taxonomies, and Media Library export buttons.
  - Toggle individual core fields per entity group (with **Select All / Deselect All** controls):
    - **Posts & CPTs:** `ID`, `post_title`, `post_name`, `post_status`, `post_type`, `post_date`, `post_modified`, `post_author`, `post_parent`, `menu_order`, `post_excerpt`, `post_content`, `permalink`, `featured_image_url`, `taxonomies`.
    - **Media Library:** `ID`, `title`, `filename`, `file_url`, `mime_type`, `alt_text`, `caption`, `description`, `uploaded_date`, `author`, `parent_post_id`, `filesize`, `dimensions`.
    - **Taxonomies:** `term_id`, `name`, `slug`, `taxonomy`, `description`, `parent`, `count`, `term_link`.
  - **Custom / Meta Field Controls:** Choose `none`, `public` (excludes `_` private keys), or `all`, plus **Force Include** and **Exclude** meta-key lists.
  - **Quick Export:** Export any enabled Post Type, Taxonomy, or Media Library directly from the Tools page.
- **Security & Performance:**
  - Nonce verification (`wp_nonce_url` / `check_admin_referer`) and per-entity capability checks (`edit_posts`, `upload_files`, `manage_terms`, `manage_options`).
  - Batched database queries (`200` items per batch) for memory-safe exports.
  - CSV formula-injection neutralization for cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r`.
  - Clean uninstall via `uninstall.php` (`delete_option( 'pwl_export_data_settings' )`).

---

## Installation

1. Clone or download this repository into `wp-content/plugins/pwl-export-data/`:
   ```bash
   git clone https://github.com/primeweblabs/pwl-export-data.git wp-content/plugins/pwl-export-data
   ```
2. Activate **PWL Export Data** under **Plugins → Installed Plugins**.
3. Configure your format and included/excluded fields under **Tools → PWL Export Data**.

---

## Plugin Structure

```text
pwl-export-data/
├── assets/
│   ├── css/admin-export.css
│   └── js/admin-export.js
├── includes/
│   ├── class-pwl-export-buttons.php
│   ├── class-pwl-export-handler.php
│   └── class-pwl-export-settings.php
├── LICENSE
├── pwl-export-data.php
├── README.md
├── readme.txt
└── uninstall.php
```

---

## Contributing & Issues

Bug reports and pull requests are welcome at https://github.com/primeweblabs/pwl-export-data/issues.
