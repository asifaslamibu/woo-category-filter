<?php
/**
 * Frontend rendering — markup, dynamic CSS, and asset enqueueing.
 *
 * @package WooCategoryFilter
 */

defined( 'ABSPATH' ) || exit;

class WCF_Frontend {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_head',            array( $this, 'inline_dynamic_css' ), 99 );
		add_action( 'wp_body_open',       array( $this, 'render_header_search_bar' ) );
	}

	public function enqueue_assets() {
		wp_enqueue_style(
			'wcf-frontend',
			WCF_URL . 'assets/css/frontend.css',
			array(),
			WCF_VERSION
		);

		wp_enqueue_script(
			'wcf-frontend',
			WCF_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			WCF_VERSION,
			true
		);

		$s = WCF_Settings::instance()->get_all();

		wp_localize_script( 'wcf-frontend', 'WCF_DATA', array(
			'ajax_url'      => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'wcf_filter_nonce' ),
			'ajax_filter'   => ( 'yes' === $s['ajax_filter'] ),
			'reload_filter' => ( 'yes' === $s['reload_on_filter'] ),
			'multi_select'  => ( 'yes' === $s['multi_select'] ),
			'shop_url'      => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ),
			'home_url'      => home_url( '/' ),
			'i18n'          => array(
				'loading' => esc_html__( 'Loading...', 'woo-category-filter' ),
			),
		) );
	}

	/**
	 * Inject the dynamic CSS into the head so settings are reflected immediately.
	 */
	public function inline_dynamic_css() {
		$css = WCF_Settings::instance()->build_dynamic_css();
		if ( empty( $css ) ) {
			return;
		}
		echo "<style id='wcf-dynamic-css'>\n" . $css . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Public renderer used by widget + shortcode + blocks.
	 *
	 * @param array $args Optional overrides for settings keys.
	 * @return string HTML.
	 */
	public function render( $args = array() ) {
		$s = WCF_Settings::instance()->get_all();

		// Merge overrides (shortcode/widget can override any setting).
		$cfg = array_merge( $s, array_filter( $args, function ( $v ) {
			return null !== $v && '' !== $v;
		} ) );

		$mode = in_array( $cfg['display_mode'], array( 'list', 'checkbox', 'buttons', 'dropdown' ), true )
			? $cfg['display_mode']
			: 'list';

		$categories = $this->get_categories( $cfg );
		$active_ids = $this->get_active_term_ids();

		$wrapper_class = 'wcf-filter wcf-mode-' . $mode;

		ob_start();
		echo '<div class="' . esc_attr( $wrapper_class ) . '"'
			. ' data-mode="' . esc_attr( $mode ) . '"'
			. ' data-multi="' . esc_attr( 'yes' === $cfg['multi_select'] ? '1' : '0' ) . '"'
			. ' data-ajax="' . esc_attr( 'yes' === $cfg['ajax_filter'] ? '1' : '0' ) . '"'
			. ' data-reload="' . esc_attr( 'yes' === $cfg['reload_on_filter'] ? '1' : '0' ) . '">';

		if ( ! empty( $cfg['title'] ) ) {
			echo '<h4 class="wcf-title">' . esc_html( $cfg['title'] ) . '</h4>';
		}

		if ( empty( $categories ) ) {
			echo '<p class="wcf-empty">' . esc_html__( 'No product categories found.', 'woo-category-filter' ) . '</p>';
		} elseif ( 'dropdown' === $mode ) {
			// Native <select> is already mobile-friendly; render as-is.
			$this->render_dropdown( $categories, $cfg, $active_ids );
		} else {
			// On mobile the list/buttons/checkbox layouts collapse behind this
			// toggle and open as a dropdown panel. It is hidden on desktop via CSS.
			$toggle_label = ! empty( $cfg['title'] )
				? $cfg['title']
				: ( ! empty( $cfg['all_link_text'] ) ? $cfg['all_link_text'] : __( 'Categories', 'woo-category-filter' ) );

			echo '<button type="button" class="wcf-mobile-toggle" aria-expanded="false">';
			echo '<span class="wcf-mobile-toggle-label">' . esc_html( $toggle_label ) . '</span>';
			echo '<span class="wcf-mobile-toggle-icon" aria-hidden="true"></span>';
			echo '</button>';

			echo '<div class="wcf-panel">';
			$this->render_list( $categories, $cfg, $active_ids );
			echo '</div>';
		}

		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Render the live product search box.
	 *
	 * @param array $args { placeholder, min_chars, layout }
	 *                    layout: 'default' (block) | 'header' (compact, inline).
	 * @return string HTML.
	 */
	public function render_search( $args = array() ) {
		$placeholder = ( isset( $args['placeholder'] ) && '' !== $args['placeholder'] )
			? $args['placeholder']
			: __( 'Search products...', 'woo-category-filter' );

		$min = isset( $args['min_chars'] ) ? max( 1, (int) $args['min_chars'] ) : 2;

		$layout = ( isset( $args['layout'] ) && 'header' === $args['layout'] ) ? 'header' : 'default';
		$class  = 'wcf-search' . ( 'header' === $layout ? ' wcf-search--header' : '' );

		ob_start();
		?>
		<div class="<?php echo esc_attr( $class ); ?>" data-min="<?php echo esc_attr( $min ); ?>" data-layout="<?php echo esc_attr( $layout ); ?>">
			<div class="wcf-search-box">
				<input type="search"
					class="wcf-search-input"
					placeholder="<?php echo esc_attr( $placeholder ); ?>"
					autocomplete="off"
					aria-label="<?php echo esc_attr( $placeholder ); ?>" />
				<button type="button" class="wcf-search-btn" aria-label="<?php esc_attr_e( 'Search', 'woo-category-filter' ); ?>">
					<span class="wcf-search-btn-icon" aria-hidden="true"></span>
				</button>
			</div>
			<div class="wcf-search-results" aria-live="polite"></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Auto-inject a desktop header search bar at the top of the <body>.
	 *
	 * Fires on `wp_body_open` only when the "Header search (desktop)" option is
	 * enabled. The bar is hidden on mobile via CSS so it never crowds small
	 * screens — there the existing collapsible search / filter remain the path.
	 */
	public function render_header_search_bar() {
		$s = WCF_Settings::instance()->get_all();

		if ( 'yes' !== $s['header_search_enable'] ) {
			return;
		}

		// Avoid duplicate output if the theme calls wp_body_open more than once.
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		$search = $this->render_search( array(
			'placeholder' => $s['header_search_placeholder'],
			'layout'      => 'header',
		) );

		echo '<div class="wcf-header-search-bar"><div class="wcf-header-search-inner">'
			. $search // phpcs:ignore WordPress.Security.EscapeOutput — already escaped in render_search().
			. '</div></div>';
	}

	/**
	 * Fetch product categories with current settings applied.
	 */
	private function get_categories( $cfg ) {
		$args = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => ( 'yes' === $cfg['hide_empty'] ),
			'orderby'    => $cfg['orderby'],
			'order'      => $cfg['order'],
		);
		if ( 'yes' === $cfg['hierarchical'] ) {
			$args['parent'] = 0;
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}
		return $terms;
	}

	/**
	 * Determine which term IDs are currently selected.
	 */
	private function get_active_term_ids() {
		$ids = array();

		// Archive page: get the queried term.
		if ( is_tax( 'product_cat' ) || is_product_category() ) {
			$obj = get_queried_object();
			if ( $obj && ! empty( $obj->term_id ) ) {
				$ids[] = (int) $obj->term_id;
			}
		}

		// URL filter (e.g. ?product_cat=clothing,shoes).
		if ( isset( $_GET['product_cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$raw  = sanitize_text_field( wp_unslash( $_GET['product_cat'] ) ); // phpcs:ignore
			$slugs = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
			foreach ( $slugs as $slug ) {
				$term = get_term_by( 'slug', $slug, 'product_cat' );
				if ( $term ) {
					$ids[] = (int) $term->term_id;
				}
			}
		}

		return array_unique( $ids );
	}

	/**
	 * Render list/checkbox/buttons output.
	 */
	private function render_list( $categories, $cfg, $active_ids ) {
		echo '<ul class="wcf-list">';

		if ( 'yes' === $cfg['show_all_link'] ) {
			$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
			$is_all_active = empty( $active_ids );
			$li_class = 'wcf-item wcf-all' . ( $is_all_active ? ' is-active' : '' );
			echo '<li class="' . esc_attr( $li_class ) . '">';
			echo '<a href="' . esc_url( $shop ) . '" class="wcf-link" data-term-id="0">';
			if ( 'checkbox' === $cfg['display_mode'] ) {
				echo '<input type="checkbox" class="wcf-checkbox" ' . ( $is_all_active ? 'checked' : '' ) . ' />';
			}
			echo '<span class="wcf-name">' . esc_html( $cfg['all_link_text'] ) . '</span>';
			echo '</a></li>';
		}

		foreach ( $categories as $cat ) {
			$this->render_item( $cat, $cfg, $active_ids );
		}

		echo '</ul>';
	}

	/**
	 * Render a single category list item (recursive if hierarchical).
	 */
	private function render_item( $cat, $cfg, $active_ids, $depth = 0 ) {
		$link      = get_term_link( $cat );
		if ( is_wp_error( $link ) ) {
			return;
		}
		$is_active = in_array( (int) $cat->term_id, array_map( 'intval', $active_ids ), true );
		$li_class  = 'wcf-item' . ( $is_active ? ' is-active' : '' );

		echo '<li class="' . esc_attr( $li_class ) . '" data-term-id="' . esc_attr( $cat->term_id ) . '">';
		echo '<a href="' . esc_url( $link ) . '" class="wcf-link" data-term-id="' . esc_attr( $cat->term_id ) . '" data-slug="' . esc_attr( $cat->slug ) . '">';

		if ( 'checkbox' === $cfg['display_mode'] ) {
			echo '<input type="checkbox" class="wcf-checkbox" value="' . esc_attr( $cat->slug ) . '" ' . ( $is_active ? 'checked' : '' ) . ' />';
		}

		// Thumbnail.
		if ( 'yes' === $cfg['show_thumbnails'] ) {
			$thumb_id = get_term_meta( $cat->term_id, 'thumbnail_id', true );
			if ( $thumb_id ) {
				$img = wp_get_attachment_image_src( $thumb_id, array( $cfg['thumbnail_size'], $cfg['thumbnail_size'] ) );
				if ( $img ) {
					echo '<img class="wcf-thumb" src="' . esc_url( $img[0] ) . '" alt="" />';
				}
			}
		}

		echo '<span class="wcf-name">' . esc_html( $cat->name ) . '</span>';

		if ( 'yes' === $cfg['show_count'] ) {
			echo '<span class="wcf-count">' . intval( $cat->count ) . '</span>';
		}

		echo '</a>';

		// Recurse for children if hierarchical.
		if ( 'yes' === $cfg['hierarchical'] && $depth < 5 ) {
			$children = get_terms( array(
				'taxonomy'   => 'product_cat',
				'parent'     => $cat->term_id,
				'hide_empty' => ( 'yes' === $cfg['hide_empty'] ),
				'orderby'    => $cfg['orderby'],
				'order'      => $cfg['order'],
			) );
			if ( ! is_wp_error( $children ) && ! empty( $children ) ) {
				echo '<ul class="wcf-children">';
				foreach ( $children as $child ) {
					$this->render_item( $child, $cfg, $active_ids, $depth + 1 );
				}
				echo '</ul>';
			}
		}

		echo '</li>';
	}

	/**
	 * Render dropdown.
	 */
	private function render_dropdown( $categories, $cfg, $active_ids ) {
		echo '<select class="wcf-dropdown">';

		if ( 'yes' === $cfg['show_all_link'] ) {
			$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
			echo '<option value="' . esc_url( $shop ) . '" data-term-id="0"' . ( empty( $active_ids ) ? ' selected' : '' ) . '>'
				. esc_html( $cfg['all_link_text'] )
				. '</option>';
		}

		foreach ( $categories as $cat ) {
			$this->render_dropdown_option( $cat, $cfg, $active_ids, 0 );
		}

		echo '</select>';
	}

	private function render_dropdown_option( $cat, $cfg, $active_ids, $depth = 0 ) {
		$link  = get_term_link( $cat );
		if ( is_wp_error( $link ) ) {
			return;
		}
		$selected = in_array( (int) $cat->term_id, array_map( 'intval', $active_ids ), true );
		$prefix   = str_repeat( '— ', $depth );
		$label    = $prefix . $cat->name;
		if ( 'yes' === $cfg['show_count'] ) {
			$label .= ' (' . intval( $cat->count ) . ')';
		}
		echo '<option value="' . esc_url( $link ) . '" data-term-id="' . esc_attr( $cat->term_id ) . '"'
			. ( $selected ? ' selected' : '' ) . '>'
			. esc_html( $label )
			. '</option>';

		if ( 'yes' === $cfg['hierarchical'] && $depth < 5 ) {
			$children = get_terms( array(
				'taxonomy'   => 'product_cat',
				'parent'     => $cat->term_id,
				'hide_empty' => ( 'yes' === $cfg['hide_empty'] ),
				'orderby'    => $cfg['orderby'],
				'order'      => $cfg['order'],
			) );
			if ( ! is_wp_error( $children ) ) {
				foreach ( $children as $child ) {
					$this->render_dropdown_option( $child, $cfg, $active_ids, $depth + 1 );
				}
			}
		}
	}
}
