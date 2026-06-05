<?php
/**
 * Admin settings page with live preview and tabbed design controls.
 *
 * @package WooCategoryFilter
 */

defined( 'ABSPATH' ) || exit;

class WCF_Admin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function hooks() {
		add_action( 'admin_menu',          array( $this, 'register_menu' ) );
		add_action( 'admin_init',          array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Category Filter Designer', 'woo-category-filter' ),
			__( 'Category Filter', 'woo-category-filter' ),
			'manage_woocommerce',
			'wcf-settings',
			array( $this, 'render_page' )
		);
	}

	public function register_settings() {
		register_setting(
			'wcf_settings_group',
			WCF_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( WCF_Settings::instance(), 'sanitize' ),
				'default'           => WCF_Settings::defaults(),
			)
		);
	}

	public function enqueue_assets( $hook ) {
		if ( 'woocommerce_page_wcf-settings' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		wp_enqueue_style(
			'wcf-admin',
			WCF_URL . 'assets/css/admin.css',
			array(),
			WCF_VERSION
		);
		wp_enqueue_script(
			'wcf-admin',
			WCF_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			WCF_VERSION,
			true
		);
	}

	public function render_page() {
		$s = WCF_Settings::instance()->get_all();
		?>
		<div class="wrap wcf-admin-wrap">
			<h1 class="wcf-page-title">
				<span class="dashicons dashicons-art"></span>
				<?php esc_html_e( 'WooCommerce Category Filter Designer', 'woo-category-filter' ); ?>
			</h1>
			<p class="wcf-page-subtitle">
				<?php esc_html_e( 'Design how the product category filter looks on your shop. Use the widget, the shortcode', 'woo-category-filter' ); ?>
				<code>[woo_category_filter]</code>
				<?php esc_html_e( 'or the block editor.', 'woo-category-filter' ); ?>
			</p>

			<div class="wcf-admin-layout">
				<form method="post" action="options.php" class="wcf-admin-form" id="wcf-form">
					<?php settings_fields( 'wcf_settings_group' ); ?>

					<div class="wcf-tabs">
						<button type="button" class="wcf-tab active" data-tab="general"><?php esc_html_e( 'General', 'woo-category-filter' ); ?></button>
						<button type="button" class="wcf-tab" data-tab="container"><?php esc_html_e( 'Container', 'woo-category-filter' ); ?></button>
						<button type="button" class="wcf-tab" data-tab="title"><?php esc_html_e( 'Title', 'woo-category-filter' ); ?></button>
						<button type="button" class="wcf-tab" data-tab="items"><?php esc_html_e( 'Items', 'woo-category-filter' ); ?></button>
						<button type="button" class="wcf-tab" data-tab="states"><?php esc_html_e( 'Hover & Active', 'woo-category-filter' ); ?></button>
						<button type="button" class="wcf-tab" data-tab="count"><?php esc_html_e( 'Count Badge', 'woo-category-filter' ); ?></button>
						<button type="button" class="wcf-tab" data-tab="advanced"><?php esc_html_e( 'Advanced', 'woo-category-filter' ); ?></button>
					</div>

					<?php /* ===== General ===== */ ?>
					<div class="wcf-panel active" data-panel="general">
						<h2><?php esc_html_e( 'General Settings', 'woo-category-filter' ); ?></h2>

						<?php $this->field_text( 'title', __( 'Filter Title', 'woo-category-filter' ), $s['title'] ); ?>

						<?php $this->field_select( 'display_mode', __( 'Display Mode', 'woo-category-filter' ), array(
							'list'     => __( 'List (vertical)', 'woo-category-filter' ),
							'checkbox' => __( 'Checkboxes', 'woo-category-filter' ),
							'buttons'  => __( 'Buttons (pill style)', 'woo-category-filter' ),
							'dropdown' => __( 'Dropdown (select)', 'woo-category-filter' ),
						), $s['display_mode'] ); ?>

						<?php $this->field_toggle( 'show_count',      __( 'Show product count next to each category', 'woo-category-filter' ), $s['show_count'] ); ?>
						<?php $this->field_toggle( 'show_all_link',   __( 'Show "All Categories" link at top', 'woo-category-filter' ),       $s['show_all_link'] ); ?>
						<?php $this->field_text  ( 'all_link_text',   __( '"All Categories" label', 'woo-category-filter' ),                   $s['all_link_text'] ); ?>
						<?php $this->field_toggle( 'hide_empty',      __( 'Hide empty categories', 'woo-category-filter' ),                    $s['hide_empty'] ); ?>
						<?php $this->field_toggle( 'hierarchical',    __( 'Show as a hierarchy (parent / child)', 'woo-category-filter' ),    $s['hierarchical'] ); ?>
						<?php $this->field_toggle( 'multi_select',    __( 'Allow multiple categories selected at once', 'woo-category-filter' ), $s['multi_select'] ); ?>
						<?php $this->field_toggle( 'ajax_filter',     __( 'Filter products with AJAX (no page reload)', 'woo-category-filter' ), $s['ajax_filter'] ); ?>
						<?php $this->field_toggle( 'reload_on_filter', __( 'Reload the page when a category is clicked', 'woo-category-filter' ), $s['reload_on_filter'] ); ?>
						<?php $this->field_toggle( 'show_thumbnails', __( 'Show category thumbnail images', 'woo-category-filter' ),           $s['show_thumbnails'] ); ?>

						<?php $this->field_select( 'orderby', __( 'Order categories by', 'woo-category-filter' ), array(
							'name'  => __( 'Name', 'woo-category-filter' ),
							'count' => __( 'Product count', 'woo-category-filter' ),
							'id'    => __( 'ID', 'woo-category-filter' ),
						), $s['orderby'] ); ?>
						<?php $this->field_select( 'order', __( 'Order direction', 'woo-category-filter' ), array(
							'ASC'  => __( 'Ascending', 'woo-category-filter' ),
							'DESC' => __( 'Descending', 'woo-category-filter' ),
						), $s['order'] ); ?>

						<?php $this->field_number( 'thumbnail_size', __( 'Thumbnail size (px)', 'woo-category-filter' ), $s['thumbnail_size'], 12, 96 ); ?>

						<hr class="wcf-field-divider" />
						<h3 class="wcf-subhead"><?php esc_html_e( 'Header Search (desktop)', 'woo-category-filter' ); ?></h3>
						<?php $this->field_toggle( 'header_search_enable', __( 'Show a product search bar in the header on desktop', 'woo-category-filter' ), $s['header_search_enable'] ); ?>
						<?php $this->field_text( 'header_search_placeholder', __( 'Header search placeholder text', 'woo-category-filter' ), $s['header_search_placeholder'] ); ?>
						<p class="description">
							<?php esc_html_e( 'When enabled, a compact live search appears at the top of the page on desktop (hidden on mobile). You can also place it manually with the shortcode', 'woo-category-filter' ); ?>
							<code>[woo_header_search]</code>.
						</p>
					</div>

					<?php /* ===== Container ===== */ ?>
					<div class="wcf-panel" data-panel="container">
						<h2><?php esc_html_e( 'Container Styling', 'woo-category-filter' ); ?></h2>

						<?php $this->field_color ( 'container_bg',           __( 'Background color', 'woo-category-filter' ),  $s['container_bg'] ); ?>
						<?php $this->field_color ( 'container_border_color', __( 'Border color', 'woo-category-filter' ),      $s['container_border_color'] ); ?>
						<?php $this->field_number( 'container_border_width', __( 'Border width (px)', 'woo-category-filter' ), $s['container_border_width'], 0, 20 ); ?>
						<?php $this->field_number( 'container_border_radius',__( 'Border radius (px)', 'woo-category-filter' ),$s['container_border_radius'], 0, 100 ); ?>
						<?php $this->field_number( 'container_padding',      __( 'Inner padding (px)', 'woo-category-filter' ),$s['container_padding'], 0, 100 ); ?>

						<?php $this->field_select( 'container_shadow', __( 'Box shadow', 'woo-category-filter' ), array(
							'none'   => __( 'None', 'woo-category-filter' ),
							'soft'   => __( 'Soft', 'woo-category-filter' ),
							'medium' => __( 'Medium', 'woo-category-filter' ),
							'strong' => __( 'Strong', 'woo-category-filter' ),
						), $s['container_shadow'] ); ?>
					</div>

					<?php /* ===== Title ===== */ ?>
					<div class="wcf-panel" data-panel="title">
						<h2><?php esc_html_e( 'Title Styling', 'woo-category-filter' ); ?></h2>

						<?php $this->field_color ( 'title_color',         __( 'Title text color', 'woo-category-filter' ),  $s['title_color'] ); ?>
						<?php $this->field_number( 'title_font_size',     __( 'Font size (px)', 'woo-category-filter' ),    $s['title_font_size'], 8, 60 ); ?>

						<?php $this->field_select( 'title_font_weight', __( 'Font weight', 'woo-category-filter' ), array(
							'300' => '300 Light',
							'400' => '400 Normal',
							'500' => '500 Medium',
							'600' => '600 Semi-bold',
							'700' => '700 Bold',
							'800' => '800 Extra-bold',
						), $s['title_font_weight'] ); ?>

						<?php $this->field_select( 'title_text_transform', __( 'Text transform', 'woo-category-filter' ), array(
							'none'       => __( 'None', 'woo-category-filter' ),
							'uppercase'  => __( 'UPPERCASE', 'woo-category-filter' ),
							'capitalize' => __( 'Capitalize', 'woo-category-filter' ),
							'lowercase'  => __( 'lowercase', 'woo-category-filter' ),
						), $s['title_text_transform'] ); ?>

						<?php $this->field_select( 'title_align', __( 'Alignment', 'woo-category-filter' ), array(
							'left'   => __( 'Left', 'woo-category-filter' ),
							'center' => __( 'Center', 'woo-category-filter' ),
							'right'  => __( 'Right', 'woo-category-filter' ),
						), $s['title_align'] ); ?>

						<?php $this->field_number( 'title_margin_bottom', __( 'Bottom spacing (px)', 'woo-category-filter' ), $s['title_margin_bottom'], 0, 100 ); ?>
						<?php $this->field_toggle( 'title_border_below',  __( 'Show divider line below title', 'woo-category-filter' ), $s['title_border_below'] ); ?>
						<?php $this->field_color ( 'title_border_color',  __( 'Divider color', 'woo-category-filter' ), $s['title_border_color'] ); ?>
					</div>

					<?php /* ===== Items ===== */ ?>
					<div class="wcf-panel" data-panel="items">
						<h2><?php esc_html_e( 'Category Item Styling', 'woo-category-filter' ); ?></h2>

						<?php $this->field_color ( 'item_text_color', __( 'Text color', 'woo-category-filter' ),       $s['item_text_color'] ); ?>
						<?php $this->field_color ( 'item_bg_color',   __( 'Background color', 'woo-category-filter' ), $s['item_bg_color'] ); ?>
						<?php $this->field_number( 'item_font_size',  __( 'Font size (px)', 'woo-category-filter' ),   $s['item_font_size'], 8, 40 ); ?>

						<?php $this->field_select( 'item_font_weight', __( 'Font weight', 'woo-category-filter' ), array(
							'300' => '300 Light',
							'400' => '400 Normal',
							'500' => '500 Medium',
							'600' => '600 Semi-bold',
							'700' => '700 Bold',
						), $s['item_font_weight'] ); ?>

						<?php $this->field_select( 'item_font_family', __( 'Font family', 'woo-category-filter' ), array(
							'inherit' => __( 'Inherit from theme', 'woo-category-filter' ),
							'system'  => __( 'System sans-serif', 'woo-category-filter' ),
							'serif'   => __( 'Serif (Georgia)', 'woo-category-filter' ),
							'mono'    => __( 'Monospace', 'woo-category-filter' ),
						), $s['item_font_family'] ); ?>

						<?php $this->field_number( 'item_padding_v',     __( 'Vertical padding (px)', 'woo-category-filter' ),   $s['item_padding_v'],     0, 60 ); ?>
						<?php $this->field_number( 'item_padding_h',     __( 'Horizontal padding (px)', 'woo-category-filter' ), $s['item_padding_h'],     0, 60 ); ?>
						<?php $this->field_number( 'item_margin',        __( 'Spacing between items (px)', 'woo-category-filter' ), $s['item_margin'],     0, 40 ); ?>
						<?php $this->field_number( 'item_border_radius', __( 'Border radius (px)', 'woo-category-filter' ),      $s['item_border_radius'], 0, 100 ); ?>

						<?php $this->field_select( 'item_text_align', __( 'Text align', 'woo-category-filter' ), array(
							'left'   => __( 'Left', 'woo-category-filter' ),
							'center' => __( 'Center', 'woo-category-filter' ),
							'right'  => __( 'Right', 'woo-category-filter' ),
						), $s['item_text_align'] ); ?>
					</div>

					<?php /* ===== Hover & Active ===== */ ?>
					<div class="wcf-panel" data-panel="states">
						<h2><?php esc_html_e( 'Hover & Active States', 'woo-category-filter' ); ?></h2>

						<h3><?php esc_html_e( 'Hover (mouse over)', 'woo-category-filter' ); ?></h3>
						<?php $this->field_color( 'hover_text_color', __( 'Text color on hover', 'woo-category-filter' ),       $s['hover_text_color'] ); ?>
						<?php $this->field_color( 'hover_bg_color',   __( 'Background color on hover', 'woo-category-filter' ), $s['hover_bg_color'] ); ?>

						<h3><?php esc_html_e( 'Active (currently selected)', 'woo-category-filter' ); ?></h3>
						<?php $this->field_color( 'active_text_color', __( 'Text color when active', 'woo-category-filter' ),       $s['active_text_color'] ); ?>
						<?php $this->field_color( 'active_bg_color',   __( 'Background color when active', 'woo-category-filter' ), $s['active_bg_color'] ); ?>

						<?php $this->field_select( 'active_font_weight', __( 'Font weight when active', 'woo-category-filter' ), array(
							'300' => '300 Light',
							'400' => '400 Normal',
							'500' => '500 Medium',
							'600' => '600 Semi-bold',
							'700' => '700 Bold',
							'800' => '800 Extra-bold',
						), $s['active_font_weight'] ); ?>

						<h3><?php esc_html_e( 'Animation', 'woo-category-filter' ); ?></h3>
						<?php $this->field_toggle( 'enable_animation', __( 'Animate transitions (color/background fade)', 'woo-category-filter' ), $s['enable_animation'] ); ?>
						<?php $this->field_number( 'animation_speed',  __( 'Animation duration (ms)', 'woo-category-filter' ), $s['animation_speed'], 0, 2000 ); ?>
					</div>

					<?php /* ===== Count Badge ===== */ ?>
					<div class="wcf-panel" data-panel="count">
						<h2><?php esc_html_e( 'Count Badge Styling', 'woo-category-filter' ); ?></h2>
						<p class="description"><?php esc_html_e( 'These styles apply to the small product-count badge shown beside each category (when enabled).', 'woo-category-filter' ); ?></p>

						<?php $this->field_color ( 'count_text_color', __( 'Badge text color', 'woo-category-filter' ),       $s['count_text_color'] ); ?>
						<?php $this->field_color ( 'count_bg_color',   __( 'Badge background color', 'woo-category-filter' ), $s['count_bg_color'] ); ?>
						<?php $this->field_number( 'count_font_size',  __( 'Badge font size (px)', 'woo-category-filter' ),   $s['count_font_size'], 8, 24 ); ?>
						<?php $this->field_number( 'count_padding',    __( 'Badge padding (px)', 'woo-category-filter' ),     $s['count_padding'], 0, 20 ); ?>
						<?php $this->field_number( 'count_radius',     __( 'Badge corner radius (px)', 'woo-category-filter' ),$s['count_radius'], 0, 999 ); ?>
					</div>

					<?php /* ===== Advanced ===== */ ?>
					<div class="wcf-panel" data-panel="advanced">
						<h2><?php esc_html_e( 'Advanced', 'woo-category-filter' ); ?></h2>

						<div class="wcf-field">
							<label for="wcf-custom-css"><strong><?php esc_html_e( 'Custom CSS', 'woo-category-filter' ); ?></strong></label>
							<p class="description"><?php esc_html_e( 'Add any extra CSS to fine-tune the filter. It is appended after the generated styles so it will override them.', 'woo-category-filter' ); ?></p>
							<textarea
								id="wcf-custom-css"
								name="<?php echo esc_attr( WCF_OPTION_KEY ); ?>[custom_css]"
								rows="10"
								class="large-text code"
								spellcheck="false"
								placeholder=".wcf-filter .wcf-link { letter-spacing: 0.02em; }"
							><?php echo esc_textarea( $s['custom_css'] ); ?></textarea>
						</div>

						<div class="wcf-field">
							<label><strong><?php esc_html_e( 'How to use', 'woo-category-filter' ); ?></strong></label>
							<p class="description">
								<?php esc_html_e( 'Shortcode:', 'woo-category-filter' ); ?>
								<code>[woo_category_filter]</code><br>
								<?php esc_html_e( 'Override display mode:', 'woo-category-filter' ); ?>
								<code>[woo_category_filter mode="buttons"]</code><br>
								<?php esc_html_e( 'Hide title:', 'woo-category-filter' ); ?>
								<code>[woo_category_filter title=""]</code><br>
								<?php esc_html_e( 'Product search box:', 'woo-category-filter' ); ?>
								<code>[woo_product_search]</code><br>
								<?php esc_html_e( 'Header search (desktop style):', 'woo-category-filter' ); ?>
								<code>[woo_header_search]</code><br>
								<?php esc_html_e( 'Widget:', 'woo-category-filter' ); ?>
								<?php esc_html_e( 'Appearance → Widgets → "WCF Category Filter".', 'woo-category-filter' ); ?>
							</p>
						</div>
					</div>

					<p class="wcf-submit-row">
						<?php submit_button( __( 'Save Changes', 'woo-category-filter' ), 'primary large', 'submit', false ); ?>
						<button type="button" class="button button-secondary" id="wcf-reset-defaults">
							<?php esc_html_e( 'Reset to defaults', 'woo-category-filter' ); ?>
						</button>
					</p>
				</form>

				<aside class="wcf-preview-pane">
					<h3 class="wcf-preview-heading">
						<span class="dashicons dashicons-visibility"></span>
						<?php esc_html_e( 'Live Preview', 'woo-category-filter' ); ?>
					</h3>
					<div class="wcf-preview-stage">
						<?php echo $this->render_preview_markup( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<style id="wcf-preview-style"><?php
						echo WCF_Settings::instance()->build_dynamic_css(); // phpcs:ignore
					?></style>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a static, representative preview using the same markup as the real filter.
	 */
	private function render_preview_markup( $s ) {
		$mode  = in_array( $s['display_mode'], array( 'list', 'checkbox', 'buttons', 'dropdown' ), true ) ? $s['display_mode'] : 'list';
		$class = 'wcf-filter wcf-mode-' . $mode;

		$samples = array(
			array( 'name' => __( 'Clothing', 'woo-category-filter' ),    'count' => 12, 'active' => true  ),
			array( 'name' => __( 'Shoes', 'woo-category-filter' ),       'count' => 8,  'active' => false ),
			array( 'name' => __( 'Accessories', 'woo-category-filter' ), 'count' => 23, 'active' => false ),
			array( 'name' => __( 'Bags', 'woo-category-filter' ),        'count' => 5,  'active' => false ),
			array( 'name' => __( 'Sale items', 'woo-category-filter' ),  'count' => 17, 'active' => false ),
		);

		ob_start();
		echo '<div class="' . esc_attr( $class ) . '">';

		if ( ! empty( $s['title'] ) ) {
			echo '<h4 class="wcf-title">' . esc_html( $s['title'] ) . '</h4>';
		}

		if ( 'dropdown' === $mode ) {
			echo '<select class="wcf-dropdown">';
			if ( 'yes' === $s['show_all_link'] ) {
				echo '<option>' . esc_html( $s['all_link_text'] ) . '</option>';
			}
			foreach ( $samples as $cat ) {
				echo '<option>' . esc_html( $cat['name'] );
				if ( 'yes' === $s['show_count'] ) {
					echo ' (' . intval( $cat['count'] ) . ')';
				}
				echo '</option>';
			}
			echo '</select>';
		} else {
			echo '<ul class="wcf-list">';

			if ( 'yes' === $s['show_all_link'] ) {
				echo '<li class="wcf-item"><a href="#" class="wcf-link">';
				if ( 'checkbox' === $mode ) {
					echo '<input type="checkbox" class="wcf-checkbox" disabled />';
				}
				echo '<span>' . esc_html( $s['all_link_text'] ) . '</span>';
				echo '</a></li>';
			}

			foreach ( $samples as $cat ) {
				$li_class = 'wcf-item' . ( $cat['active'] ? ' is-active' : '' );
				echo '<li class="' . esc_attr( $li_class ) . '"><a href="#" class="wcf-link">';
				if ( 'checkbox' === $mode ) {
					echo '<input type="checkbox" class="wcf-checkbox" ' . ( $cat['active'] ? 'checked' : '' ) . ' disabled />';
				}
				echo '<span>' . esc_html( $cat['name'] ) . '</span>';
				if ( 'yes' === $s['show_count'] ) {
					echo '<span class="wcf-count">' . intval( $cat['count'] ) . '</span>';
				}
				echo '</a></li>';
			}
			echo '</ul>';
		}
		echo '</div>';
		return ob_get_clean();
	}

	/* ---------- Field helpers ---------- */

	private function name_attr( $key ) {
		return WCF_OPTION_KEY . '[' . $key . ']';
	}

	private function field_text( $key, $label, $value ) {
		?>
		<div class="wcf-field">
			<label for="wcf-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="text"
				id="wcf-<?php echo esc_attr( $key ); ?>"
				name="<?php echo esc_attr( $this->name_attr( $key ) ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				class="regular-text wcf-input" />
		</div>
		<?php
	}

	private function field_number( $key, $label, $value, $min = 0, $max = 100 ) {
		?>
		<div class="wcf-field wcf-field-number">
			<label for="wcf-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="number"
				id="wcf-<?php echo esc_attr( $key ); ?>"
				name="<?php echo esc_attr( $this->name_attr( $key ) ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				min="<?php echo esc_attr( $min ); ?>"
				max="<?php echo esc_attr( $max ); ?>"
				class="small-text wcf-input" />
			<input type="range"
				min="<?php echo esc_attr( $min ); ?>"
				max="<?php echo esc_attr( $max ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				class="wcf-range"
				data-for="wcf-<?php echo esc_attr( $key ); ?>" />
		</div>
		<?php
	}

	private function field_select( $key, $label, $options, $value ) {
		?>
		<div class="wcf-field">
			<label for="wcf-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="wcf-<?php echo esc_attr( $key ); ?>"
				name="<?php echo esc_attr( $this->name_attr( $key ) ); ?>"
				class="wcf-input">
				<?php foreach ( $options as $val => $text ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $value, $val ); ?>>
						<?php echo esc_html( $text ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	private function field_color( $key, $label, $value ) {
		?>
		<div class="wcf-field wcf-field-color">
			<label for="wcf-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="text"
				id="wcf-<?php echo esc_attr( $key ); ?>"
				name="<?php echo esc_attr( $this->name_attr( $key ) ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				class="wcf-color-picker wcf-input"
				data-default-color="<?php echo esc_attr( $value ); ?>" />
		</div>
		<?php
	}

	private function field_toggle( $key, $label, $value ) {
		$checked = ( 'yes' === $value );
		?>
		<div class="wcf-field wcf-field-toggle">
			<label class="wcf-switch">
				<input type="hidden" name="<?php echo esc_attr( $this->name_attr( $key ) ); ?>" value="no" />
				<input type="checkbox"
					id="wcf-<?php echo esc_attr( $key ); ?>"
					name="<?php echo esc_attr( $this->name_attr( $key ) ); ?>"
					value="yes"
					class="wcf-input"
					<?php checked( $checked ); ?> />
				<span class="wcf-slider"></span>
				<span class="wcf-switch-label"><?php echo esc_html( $label ); ?></span>
			</label>
		</div>
		<?php
	}
}
