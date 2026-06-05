=== WooCommerce Category Filter Designer ===
Contributors: yourname
Tags: woocommerce, category filter, product filter, design, customizer
Requires at least: 5.6
Tested up to: 6.5
Requires PHP: 7.2
Stable tag: 1.0.3
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

A WooCommerce product category filter with a full visual designer — control colors, fonts, spacing, hover effects and more.

== Description ==

WooCommerce Category Filter Designer adds a beautifully customizable product category filter to your store. Unlike basic widgets, every visual aspect is tunable from a single design panel with a live preview.

= Features =

* **Four display modes** — vertical list, checkboxes, pill buttons, or dropdown.
* **Full design control** — background, borders, padding, radius, shadow.
* **Title styling** — color, size, weight, transform, alignment, divider.
* **Per-state colors** — separate styles for normal, hover, and active items.
* **Count badge styling** — color, background, size, radius.
* **AJAX filtering** — switch categories without page reloads.
* **Reload-on-filter mode** — optionally force a full page reload when a category is clicked.
* **Header search (desktop)** — a compact live product search you can show in the header on desktop, or place anywhere with a shortcode.
* **Multi-select mode** — combine categories.
* **Hierarchical display** — show parent and child categories.
* **Custom CSS field** — for power users who need extras.
* **Live preview** — see changes instantly while editing.
* **Widget + Shortcode + Block-friendly** — drop it anywhere.

= Shortcode examples =

`[woo_category_filter]`
`[woo_category_filter mode="buttons" title=""]`
`[woo_category_filter mode="dropdown" show_count="no"]`
`[woo_product_search]`
`[woo_header_search]`
`[woo_header_search placeholder="Search the shop..."]`

== Installation ==

1. Upload the `woo-category-filter` folder to `/wp-content/plugins/`.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Go to **WooCommerce → Category Filter** to configure design.
4. Add the widget under **Appearance → Widgets** or use `[woo_category_filter]`.

== Frequently Asked Questions ==

= Does it require WooCommerce? =
Yes — it filters WooCommerce product categories (`product_cat` taxonomy).

= Will it work with my theme? =
The filter outputs plain HTML scoped with `.wcf-filter`, so it inherits your theme by default and only the styles you set override it.

= Can I have different designs in different places? =
Styling is global, but display mode and title can be overridden per-shortcode and per-widget.

== Changelog ==

= 1.0.3 =
* New: "Reload the page when a category is clicked" option (overrides AJAX so each category click reloads to that category).
* New: Header search for desktop — auto-injected bar (hidden on mobile) plus the `[woo_header_search]` shortcode and a `layout="header"` attribute on `[woo_product_search]`.

= 1.0.0 =
* Initial release.
