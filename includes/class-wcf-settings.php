<?php
/**
 * Settings storage, defaults and sanitization.
 *
 * @package WooCategoryFilter
 */

defined( 'ABSPATH' ) || exit;

class WCF_Settings {

	private static $instance = null;
	private $cache = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Default settings — used on activation and as fallback.
	 */
	public static function defaults() {
		return array(
			/* General */
			'title'              => __( 'Product Categories', 'woo-category-filter' ),
			'display_mode'       => 'list',   // list | checkbox | buttons | dropdown
			'show_count'         => 'yes',
			'show_all_link'      => 'yes',
			'all_link_text'      => __( 'All Categories', 'woo-category-filter' ),
			'hide_empty'         => 'yes',
			'hierarchical'       => 'yes',
			'orderby'            => 'name',   // name | count | id
			'order'              => 'ASC',
			'multi_select'       => 'no',
			'ajax_filter'        => 'yes',
			'reload_on_filter'   => 'yes',  // Full page reload when a category is clicked.
			'show_thumbnails'    => 'no',
			'thumbnail_size'     => 32,

			/* Header search (desktop) */
			'header_search_enable'      => 'no',
			'header_search_placeholder' => __( 'Search products...', 'woo-category-filter' ),

			/* Container styling */
			'container_bg'           => '#ffffff',
			'container_border_color' => '#e5e7eb',
			'container_border_width' => 1,
			'container_border_radius'=> 8,
			'container_padding'      => 20,
			'container_shadow'       => 'soft', // none | soft | medium | strong

			/* Title styling */
			'title_color'        => '#111827',
			'title_font_size'    => 18,
			'title_font_weight'  => '600',
			'title_text_transform' => 'none', // none | uppercase | capitalize | lowercase
			'title_align'        => 'left',
			'title_margin_bottom'=> 16,
			'title_border_below' => 'yes',
			'title_border_color' => '#e5e7eb',

			/* Item — normal */
			'item_text_color'    => '#374151',
			'item_bg_color'      => 'transparent',
			'item_font_size'     => 14,
			'item_font_weight'   => '400',
			'item_font_family'   => 'inherit', // inherit | system | serif | mono | <custom>
			'item_padding_v'     => 8,
			'item_padding_h'     => 12,
			'item_margin'        => 4,
			'item_border_radius' => 6,
			'item_text_align'    => 'left',

			/* Item — hover */
			'hover_text_color'   => '#ffffff',
			'hover_bg_color'     => '#2563eb',

			/* Item — active */
			'active_text_color'  => '#ffffff',
			'active_bg_color'    => '#1d4ed8',
			'active_font_weight' => '600',

			/* Count badge */
			'count_text_color'   => '#6b7280',
			'count_bg_color'     => '#f3f4f6',
			'count_font_size'    => 12,
			'count_padding'      => 2,
			'count_radius'       => 999,

			/* Animations */
			'enable_animation'   => 'yes',
			'animation_speed'    => 200, // ms

			/* Custom CSS */
			'custom_css'         => '',
		);
	}

	/**
	 * Get all settings, merged with defaults.
	 */
	public function get_all() {
		if ( null !== $this->cache ) {
			return $this->cache;
		}
		$saved = get_option( WCF_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$this->cache = wp_parse_args( $saved, self::defaults() );
		return $this->cache;
	}

	/**
	 * Get a single setting.
	 */
	public function get( $key, $fallback = '' ) {
		$all = $this->get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Sanitize and save submitted settings.
	 */
	public function sanitize( $input ) {
		$defaults = self::defaults();
		$clean    = array();

		// Text fields.
		$text_fields = array( 'title', 'all_link_text', 'header_search_placeholder' );
		foreach ( $text_fields as $f ) {
			$clean[ $f ] = isset( $input[ $f ] ) ? sanitize_text_field( $input[ $f ] ) : $defaults[ $f ];
		}

		// Enum / select fields.
		$enums = array(
			'display_mode'         => array( 'list', 'checkbox', 'buttons', 'dropdown' ),
			'show_count'           => array( 'yes', 'no' ),
			'show_all_link'        => array( 'yes', 'no' ),
			'hide_empty'           => array( 'yes', 'no' ),
			'hierarchical'         => array( 'yes', 'no' ),
			'orderby'              => array( 'name', 'count', 'id' ),
			'order'                => array( 'ASC', 'DESC' ),
			'multi_select'         => array( 'yes', 'no' ),
			'ajax_filter'          => array( 'yes', 'no' ),
			'reload_on_filter'     => array( 'yes', 'no' ),
			'header_search_enable' => array( 'yes', 'no' ),
			'show_thumbnails'      => array( 'yes', 'no' ),
			'container_shadow'     => array( 'none', 'soft', 'medium', 'strong' ),
			'title_text_transform' => array( 'none', 'uppercase', 'capitalize', 'lowercase' ),
			'title_align'          => array( 'left', 'center', 'right' ),
			'title_border_below'   => array( 'yes', 'no' ),
			'item_text_align'      => array( 'left', 'center', 'right' ),
			'item_font_family'     => array( 'inherit', 'system', 'serif', 'mono' ),
			'enable_animation'     => array( 'yes', 'no' ),
			'title_font_weight'    => array( '300', '400', '500', '600', '700', '800' ),
			'item_font_weight'     => array( '300', '400', '500', '600', '700' ),
			'active_font_weight'   => array( '300', '400', '500', '600', '700', '800' ),
		);
		foreach ( $enums as $key => $allowed ) {
			$val = isset( $input[ $key ] ) ? (string) $input[ $key ] : $defaults[ $key ];
			$clean[ $key ] = in_array( $val, $allowed, true ) ? $val : $defaults[ $key ];
		}

		// Color fields.
		$color_fields = array(
			'container_bg', 'container_border_color',
			'title_color', 'title_border_color',
			'item_text_color', 'item_bg_color',
			'hover_text_color', 'hover_bg_color',
			'active_text_color', 'active_bg_color',
			'count_text_color', 'count_bg_color',
		);
		foreach ( $color_fields as $f ) {
			$val = isset( $input[ $f ] ) ? trim( $input[ $f ] ) : $defaults[ $f ];
			$clean[ $f ] = $this->sanitize_color( $val, $defaults[ $f ] );
		}

		// Integer fields with min/max guardrails.
		$int_fields = array(
			'container_border_width'  => array( 0, 20 ),
			'container_border_radius' => array( 0, 100 ),
			'container_padding'       => array( 0, 100 ),
			'title_font_size'         => array( 8, 60 ),
			'title_margin_bottom'     => array( 0, 100 ),
			'item_font_size'          => array( 8, 40 ),
			'item_padding_v'          => array( 0, 60 ),
			'item_padding_h'          => array( 0, 60 ),
			'item_margin'             => array( 0, 40 ),
			'item_border_radius'      => array( 0, 100 ),
			'count_font_size'         => array( 8, 24 ),
			'count_padding'           => array( 0, 20 ),
			'count_radius'            => array( 0, 999 ),
			'animation_speed'         => array( 0, 2000 ),
			'thumbnail_size'          => array( 12, 96 ),
		);
		foreach ( $int_fields as $key => $bounds ) {
			$val = isset( $input[ $key ] ) ? intval( $input[ $key ] ) : $defaults[ $key ];
			$clean[ $key ] = max( $bounds[0], min( $bounds[1], $val ) );
		}

		// Custom CSS — strip script tags, keep CSS.
		$clean['custom_css'] = isset( $input['custom_css'] )
			? wp_strip_all_tags( $input['custom_css'] )
			: '';

		// Clear local cache.
		$this->cache = null;
		return $clean;
	}

	/**
	 * Accept #hex, rgba(...), or the literal "transparent".
	 */
	private function sanitize_color( $value, $fallback ) {
		$value = trim( (string) $value );
		if ( 'transparent' === strtolower( $value ) ) {
			return 'transparent';
		}
		// #hex (3, 4, 6, or 8 digits).
		if ( preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{4}|[A-Fa-f0-9]{6}|[A-Fa-f0-9]{8})$/', $value ) ) {
			return $value;
		}
		// rgba()/rgb().
		if ( preg_match( '/^rgba?\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*(?:,\s*[\d.]+\s*)?\)$/i', $value ) ) {
			return $value;
		}
		return $fallback;
	}

	/**
	 * Build the dynamic CSS string from current settings.
	 * Scoped to .wcf-filter so it never leaks into theme styles.
	 */
	public function build_dynamic_css() {
		$s = $this->get_all();

		$shadow_map = array(
			'none'   => 'none',
			'soft'   => '0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.04)',
			'medium' => '0 4px 6px rgba(0,0,0,0.07), 0 2px 4px rgba(0,0,0,0.05)',
			'strong' => '0 10px 25px rgba(0,0,0,0.1), 0 4px 10px rgba(0,0,0,0.05)',
		);
		$shadow = isset( $shadow_map[ $s['container_shadow'] ] ) ? $shadow_map[ $s['container_shadow'] ] : 'none';

		$font_family_map = array(
			'inherit' => 'inherit',
			'system'  => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
			'serif'   => 'Georgia, "Times New Roman", serif',
			'mono'    => '"SF Mono", Monaco, Consolas, monospace',
		);
		$font_family = isset( $font_family_map[ $s['item_font_family'] ] ) ? $font_family_map[ $s['item_font_family'] ] : 'inherit';

		$animate    = ( 'yes' === $s['enable_animation'] ) ? "all {$s['animation_speed']}ms ease" : 'none';
		$title_bb   = ( 'yes' === $s['title_border_below'] ) ? "1px solid {$s['title_border_color']}" : 'none';
		$title_pb   = ( 'yes' === $s['title_border_below'] ) ? '12px' : '0';

		$css  = ".wcf-filter{";
		$css .= "background:{$s['container_bg']};";
		$css .= "border:{$s['container_border_width']}px solid {$s['container_border_color']};";
		$css .= "border-radius:{$s['container_border_radius']}px;";
		$css .= "padding:{$s['container_padding']}px;";
		$css .= "box-shadow:{$shadow};";
		$css .= "}";

		$css .= ".wcf-filter .wcf-title{";
		$css .= "color:{$s['title_color']};";
		$css .= "font-size:{$s['title_font_size']}px;";
		$css .= "font-weight:{$s['title_font_weight']};";
		$css .= "text-transform:{$s['title_text_transform']};";
		$css .= "text-align:{$s['title_align']};";
		$css .= "margin:0 0 {$s['title_margin_bottom']}px;";
		$css .= "padding-bottom:{$title_pb};";
		$css .= "border-bottom:{$title_bb};";
		$css .= "}";

		$css .= ".wcf-filter .wcf-list{list-style:none;margin:0;padding:0;}";

		// Item (link).
		$css .= ".wcf-filter .wcf-item{margin:{$s['item_margin']}px 0;}";
		$css .= ".wcf-filter .wcf-link{";
		$css .= "display:flex;align-items:center;justify-content:space-between;gap:8px;";
		$css .= "color:{$s['item_text_color']};";
		$css .= "background:{$s['item_bg_color']};";
		$css .= "font-size:{$s['item_font_size']}px;";
		$css .= "font-weight:{$s['item_font_weight']};";
		$css .= "font-family:{$font_family};";
		$css .= "padding:{$s['item_padding_v']}px {$s['item_padding_h']}px;";
		$css .= "border-radius:{$s['item_border_radius']}px;";
		$css .= "text-align:{$s['item_text_align']};";
		$css .= "text-decoration:none;cursor:pointer;";
		$css .= "transition:{$animate};";
		$css .= "}";

		// Hover.
		$css .= ".wcf-filter .wcf-link:hover{";
		$css .= "color:{$s['hover_text_color']};";
		$css .= "background:{$s['hover_bg_color']};";
		$css .= "}";

		// Active / current.
		$css .= ".wcf-filter .wcf-item.is-active > .wcf-link,";
		$css .= ".wcf-filter .wcf-item.current-cat > .wcf-link{";
		$css .= "color:{$s['active_text_color']};";
		$css .= "background:{$s['active_bg_color']};";
		$css .= "font-weight:{$s['active_font_weight']};";
		$css .= "}";

		// Count badge.
		$css .= ".wcf-filter .wcf-count{";
		$css .= "color:{$s['count_text_color']};";
		$css .= "background:{$s['count_bg_color']};";
		$css .= "font-size:{$s['count_font_size']}px;";
		$css .= "padding:{$s['count_padding']}px {$s['count_padding']}px;";
		$css .= "min-width:1.6em;text-align:center;";
		$css .= "border-radius:{$s['count_radius']}px;";
		$css .= "line-height:1;";
		$css .= "}";

		// Children (hierarchical).
		$css .= ".wcf-filter .wcf-children{list-style:none;margin:4px 0 4px 16px;padding-left:8px;border-left:1px dashed {$s['container_border_color']};}";

		// Dropdown mode.
		$css .= ".wcf-filter select.wcf-dropdown{";
		$css .= "width:100%;";
		$css .= "color:{$s['item_text_color']};";
		$css .= "background:{$s['item_bg_color']};";
		$css .= "font-size:{$s['item_font_size']}px;";
		$css .= "padding:{$s['item_padding_v']}px {$s['item_padding_h']}px;";
		$css .= "border:1px solid {$s['container_border_color']};";
		$css .= "border-radius:{$s['item_border_radius']}px;";
		$css .= "}";

		// Buttons mode.
		$css .= ".wcf-filter.wcf-mode-buttons .wcf-list{display:flex;flex-wrap:wrap;gap:{$s['item_margin']}px;}";
		$css .= ".wcf-filter.wcf-mode-buttons .wcf-item{margin:0;}";

		// Checkbox mode.
		$css .= ".wcf-filter.wcf-mode-checkbox .wcf-link{justify-content:flex-start;}";
		$css .= ".wcf-filter.wcf-mode-checkbox .wcf-checkbox{margin-right:8px;}";

		// Thumbnail.
		$css .= ".wcf-filter .wcf-thumb{width:{$s['thumbnail_size']}px;height:{$s['thumbnail_size']}px;border-radius:4px;object-fit:cover;margin-right:8px;}";

		// Loading state.
		$css .= ".wcf-filter.is-loading{opacity:.6;pointer-events:none;}";

		// Mobile toggle bar — match the user's configured colors/radius.
		$css .= ".wcf-filter .wcf-mobile-toggle{";
		$css .= "color:{$s['item_text_color']};";
		$css .= "border-color:{$s['container_border_color']};";
		$css .= "border-radius:{$s['item_border_radius']}px;";
		$css .= "font-size:{$s['item_font_size']}px;";
		$css .= "font-weight:{$s['title_font_weight']};";
		$css .= "}";
		$css .= ".wcf-filter .wcf-mobile-toggle:hover{";
		$css .= "color:{$s['hover_text_color']};";
		$css .= "background:{$s['hover_bg_color']};";
		$css .= "border-color:{$s['hover_bg_color']};";
		$css .= "}";

		// Live search box — match the user's configured colors/radius.
		$css .= ".wcf-search-input{";
		$css .= "color:{$s['item_text_color']};";
		$css .= "background:{$s['container_bg']};";
		$css .= "font-size:{$s['item_font_size']}px;";
		$css .= "padding:{$s['item_padding_v']}px {$s['item_padding_h']}px;";
		$css .= "border:1px solid {$s['container_border_color']};";
		$css .= "border-radius:{$s['item_border_radius']}px;";
		$css .= "}";
		$css .= ".wcf-search-btn{";
		$css .= "color:{$s['item_text_color']};";
		$css .= "background:{$s['item_bg_color']};";
		$css .= "border:1px solid {$s['container_border_color']};";
		$css .= "border-radius:{$s['item_border_radius']}px;";
		$css .= "padding:{$s['item_padding_v']}px;";
		$css .= "min-width:42px;";
		$css .= "}";
		$css .= ".wcf-search-btn:hover{";
		$css .= "color:{$s['hover_text_color']};";
		$css .= "background:{$s['hover_bg_color']};";
		$css .= "border-color:{$s['hover_bg_color']};";
		$css .= "}";
		$css .= ".wcf-search-results{";
		$css .= "background:{$s['container_bg']};";
		$css .= "border:1px solid {$s['container_border_color']};";
		$css .= "border-radius:{$s['item_border_radius']}px;";
		$css .= "box-shadow:{$shadow};";
		$css .= "}";
		$css .= ".wcf-search-link{color:{$s['item_text_color']};transition:{$animate};}";
		$css .= ".wcf-search-link:hover{background:{$s['hover_bg_color']};color:{$s['hover_text_color']};}";
		$css .= ".wcf-search-link:hover .wcf-search-price{color:inherit;}";
		$css .= ".wcf-search-price{color:{$s['count_text_color']};}";
		$css .= ".wcf-search-item + .wcf-search-item{border-top:1px solid {$s['container_border_color']};}";

		// Header search bar (desktop) — inherits the configured palette.
		$css .= ".wcf-header-search-bar{";
		$css .= "background:{$s['container_bg']};";
		$css .= "border-bottom:1px solid {$s['container_border_color']};";
		$css .= "}";
		$css .= ".wcf-search--header .wcf-search-input{";
		$css .= "border-radius:{$s['item_border_radius']}px;";
		$css .= "}";

		// User custom CSS — appended at the end so it can override everything above.
		if ( ! empty( $s['custom_css'] ) ) {
			$css .= "\n/* user custom css */\n" . $s['custom_css'];
		}

		return $css;
	}
}
