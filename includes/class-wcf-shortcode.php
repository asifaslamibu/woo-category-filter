<?php
/**
 * Shortcode: [woo_category_filter]
 *
 * Supported attributes (all optional — each overrides the same global setting):
 *   mode          list | checkbox | buttons | dropdown
 *   title         string (empty string hides the title)
 *   show_count    yes | no
 *   show_all      yes | no
 *   hide_empty    yes | no
 *   hierarchical  yes | no
 *   multi_select  yes | no
 *   ajax_filter   yes | no
 *   orderby       name | count | id
 *   order         ASC | DESC
 *
 * @package WooCategoryFilter
 */

defined( 'ABSPATH' ) || exit;

class WCF_Shortcode {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			add_shortcode( 'woo_category_filter', array( self::$instance, 'render' ) );
			add_shortcode( 'woo_product_search', array( self::$instance, 'render_search' ) );
			add_shortcode( 'woo_header_search', array( self::$instance, 'render_header_search' ) );
		}
		return self::$instance;
	}

	public function render( $atts ) {
		$atts = shortcode_atts( array(
			'mode'         => '',
			'title'        => null, // null means "use default"; '' means "no title"
			'show_count'   => '',
			'show_all'     => '',
			'hide_empty'   => '',
			'hierarchical' => '',
			'multi_select' => '',
			'ajax_filter'  => '',
			'orderby'      => '',
			'order'        => '',
		), $atts, 'woo_category_filter' );

		// Map shortcode atts onto our settings keys.
		$overrides = array(
			'display_mode'  => $atts['mode'],
			'show_count'    => $atts['show_count'],
			'show_all_link' => $atts['show_all'],
			'hide_empty'    => $atts['hide_empty'],
			'hierarchical'  => $atts['hierarchical'],
			'multi_select'  => $atts['multi_select'],
			'ajax_filter'   => $atts['ajax_filter'],
			'orderby'       => $atts['orderby'],
			'order'         => $atts['order'],
		);

		// Title needs special handling because "" means "hide the title".
		if ( null !== $atts['title'] ) {
			$overrides['title'] = sanitize_text_field( $atts['title'] );
		}

		return WCF_Frontend::instance()->render( $overrides );
	}

	/**
	 * [woo_product_search] — live product text search.
	 *
	 * Attributes:
	 *   placeholder  string  Input placeholder text.
	 *   min_chars    int     Minimum characters before searching (default 2).
	 */
	public function render_search( $atts ) {
		$atts = shortcode_atts( array(
			'placeholder' => '',
			'min_chars'   => 2,
			'layout'      => 'default', // default | header
		), $atts, 'woo_product_search' );

		return WCF_Frontend::instance()->render_search( array(
			'placeholder' => sanitize_text_field( $atts['placeholder'] ),
			'min_chars'   => (int) $atts['min_chars'],
			'layout'      => ( 'header' === $atts['layout'] ) ? 'header' : 'default',
		) );
	}

	/**
	 * [woo_header_search] — compact, header-style live product search.
	 *
	 * A convenience wrapper around the search box pre-set to the "header"
	 * layout, ideal for dropping into a desktop header / menu area.
	 *
	 * Attributes:
	 *   placeholder  string  Input placeholder text.
	 *   min_chars    int     Minimum characters before searching (default 2).
	 */
	public function render_header_search( $atts ) {
		$atts = shortcode_atts( array(
			'placeholder' => '',
			'min_chars'   => 2,
		), $atts, 'woo_header_search' );

		return WCF_Frontend::instance()->render_search( array(
			'placeholder' => sanitize_text_field( $atts['placeholder'] ),
			'min_chars'   => (int) $atts['min_chars'],
			'layout'      => 'header',
		) );
	}
}
