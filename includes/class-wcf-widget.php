<?php
/**
 * WP_Widget implementation.
 *
 * @package WooCategoryFilter
 */

defined( 'ABSPATH' ) || exit;

class WCF_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'wcf_widget',
			__( 'WCF Category Filter', 'woo-category-filter' ),
			array(
				'description' => __( 'WooCommerce product category filter with full design control.', 'woo-category-filter' ),
				'classname'   => 'wcf-widget',
			)
		);
	}

	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore

		$overrides = array();
		if ( isset( $instance['title'] ) ) {
			$overrides['title'] = $instance['title'];
		}
		if ( ! empty( $instance['mode'] ) ) {
			$overrides['display_mode'] = $instance['mode'];
		}

		echo WCF_Frontend::instance()->render( $overrides ); // phpcs:ignore

		echo $args['after_widget']; // phpcs:ignore
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? esc_attr( $instance['title'] ) : '';
		$mode  = isset( $instance['mode'] )  ? esc_attr( $instance['mode'] )  : '';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
				<?php esc_html_e( 'Title (leave blank to hide):', 'woo-category-filter' ); ?>
			</label>
			<input class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				type="text"
				value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>">
				<?php esc_html_e( 'Display mode (override):', 'woo-category-filter' ); ?>
			</label>
			<select class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'mode' ) ); ?>">
				<option value=""         <?php selected( $mode, '' ); ?>><?php esc_html_e( 'Use plugin default', 'woo-category-filter' ); ?></option>
				<option value="list"     <?php selected( $mode, 'list' ); ?>><?php esc_html_e( 'List', 'woo-category-filter' ); ?></option>
				<option value="checkbox" <?php selected( $mode, 'checkbox' ); ?>><?php esc_html_e( 'Checkboxes', 'woo-category-filter' ); ?></option>
				<option value="buttons"  <?php selected( $mode, 'buttons' ); ?>><?php esc_html_e( 'Buttons', 'woo-category-filter' ); ?></option>
				<option value="dropdown" <?php selected( $mode, 'dropdown' ); ?>><?php esc_html_e( 'Dropdown', 'woo-category-filter' ); ?></option>
			</select>
		</p>
		<p class="description">
			<?php esc_html_e( 'Styling (colors, fonts, spacing) is controlled globally in WooCommerce → Category Filter.', 'woo-category-filter' ); ?>
		</p>
		<?php
	}

	public function update( $new, $old ) {
		$instance          = array();
		$instance['title'] = isset( $new['title'] ) ? sanitize_text_field( $new['title'] ) : '';
		$allowed_modes     = array( '', 'list', 'checkbox', 'buttons', 'dropdown' );
		$mode              = isset( $new['mode'] ) ? sanitize_text_field( $new['mode'] ) : '';
		$instance['mode']  = in_array( $mode, $allowed_modes, true ) ? $mode : '';
		return $instance;
	}
}
