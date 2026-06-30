# WooCommerce Category Filter Designer

A WordPress/WooCommerce plugin that adds a fully customizable product category filter to your store. Every visual aspect — colors, fonts, spacing, borders, hover and active states — is controlled from a single admin design panel with a live preview, and the filter can be dropped anywhere via a widget, shortcode, or block.

## Tech Stack

- **PHP** (object-oriented WordPress plugin architecture)
- **WordPress** 5.6+ / **WooCommerce** 4.0+
- **JavaScript / jQuery** (admin designer and AJAX frontend filtering)
- **CSS** (admin and frontend stylesheets)

## Features

- **Four display modes** — vertical list, checkboxes, pill buttons, or dropdown.
- **Full visual designer** — background, borders, padding, radius and shadow controls.
- **Title styling** — color, size, weight, transform, alignment, and divider.
- **Per-state colors** — separate styling for normal, hover, and active items.
- **Count badge styling** — color, background, size, and radius.
- **AJAX filtering** — switch categories without a full page reload.
- **Reload-on-filter mode** — optionally force a page reload when a category is clicked.
- **Header live search** — compact product search for the header (desktop) or anywhere via shortcode.
- **Multi-select mode** — combine multiple categories.
- **Hierarchical display** — show parent and child categories.
- **Custom CSS field** and **live preview** in the admin panel.
- **Widget + Shortcode + Block-friendly** placement.

## Requirements

- WordPress 5.6 or higher
- WooCommerce 4.0 or higher
- PHP 7.2 or higher

## Installation

1. Upload the `woo-category-filter` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **WooCommerce → Category Filter** to configure the design.
4. Add the widget under **Appearance → Widgets**, or place the shortcode in any page/post.

## Usage

Use any of the available shortcodes:

```text
[woo_category_filter]
[woo_category_filter mode="buttons" title=""]
[woo_category_filter mode="dropdown" show_count="no"]
[woo_product_search]
[woo_header_search]
[woo_header_search placeholder="Search the shop..."]
```

The filter is also available as a WordPress widget and works inside the block editor.

## Project Structure

```
woo-category-filter.php   Main plugin bootstrap, constants, and class loader
includes/                 Admin, AJAX, frontend, settings, shortcode and widget classes
assets/css/               Admin and frontend stylesheets
assets/js/                Admin designer and frontend filtering scripts
languages/                Translation files
uninstall.php             Cleanup on uninstall
readme.txt                WordPress.org-style plugin readme
```

## License

GPL-2.0+ (as declared in the plugin header).
