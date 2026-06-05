<?php
/**
 * AJAX endpoints for live product filtering.
 *
 * @package WooCategoryFilter
 */

defined( 'ABSPATH' ) || exit;

class WCF_Ajax {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function hooks() {
		add_action( 'wp_ajax_wcf_filter_products',        array( $this, 'filter_products' ) );
		add_action( 'wp_ajax_nopriv_wcf_filter_products', array( $this, 'filter_products' ) );

		add_action( 'wp_ajax_wcf_search_products',        array( $this, 'search_products' ) );
		add_action( 'wp_ajax_nopriv_wcf_search_products', array( $this, 'search_products' ) );
	}

	/**
	 * Returns a fragment of product HTML matching the requested category slugs.
	 */
	public function filter_products() {
		check_ajax_referer( 'wcf_filter_nonce', 'nonce' );

		$slugs_raw = isset( $_POST['slugs'] ) ? sanitize_text_field( wp_unslash( $_POST['slugs'] ) ) : '';
		$slugs     = array_filter( array_map( 'sanitize_title', explode( ',', $slugs_raw ) ) );
		$paged     = isset( $_POST['paged'] ) ? max( 1, intval( $_POST['paged'] ) ) : 1;
		$per_page  = (int) apply_filters( 'wcf_products_per_page', get_option( 'posts_per_page', 12 ) );

		$tax_query = array();
		if ( ! empty( $slugs ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $slugs,
				'operator' => 'IN',
			);
		}

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		);

		$query = new WP_Query( $args );

		ob_start();

		if ( $query->have_posts() ) {
			woocommerce_product_loop_start();
			while ( $query->have_posts() ) {
				$query->the_post();
				wc_get_template_part( 'content', 'product' );
			}
			woocommerce_product_loop_end();
		} else {
			echo '<p class="woocommerce-info wcf-no-products">'
				. esc_html__( 'No products found in the selected categories.', 'woo-category-filter' )
				. '</p>';
		}

		wp_reset_postdata();
		$html = ob_get_clean();

		wp_send_json_success( array(
			'html'        => $html,
			'found_posts' => (int) $query->found_posts,
			'max_pages'   => (int) $query->max_num_pages,
			'paged'       => $paged,
		) );
	}

	/**
	 * Live text search: returns a small list of matching products as a
	 * clickable dropdown (thumbnail + title + price).
	 */
	public function search_products() {
		check_ajax_referer( 'wcf_filter_nonce', 'nonce' );

		$term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
		$term = trim( $term );
		$min  = isset( $_POST['min'] ) ? max( 1, intval( $_POST['min'] ) ) : 2;

		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $term ) : strlen( $term );
		if ( '' === $term || $len < $min ) {
			wp_send_json_success( array( 'html' => '', 'count' => 0 ) );
		}

		$limit = (int) apply_filters( 'wcf_search_results_limit', 10 );

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			's'                   => $term,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		);

		// Hide products explicitly excluded from search results.
		if ( taxonomy_exists( 'product_visibility' ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'slug',
					'terms'    => array( 'exclude-from-search' ),
					'operator' => 'NOT IN',
				),
			);
		}

		$query = new WP_Query( $args );

		ob_start();

		if ( $query->have_posts() ) {
			echo '<ul class="wcf-search-results-list">';
			while ( $query->have_posts() ) {
				$query->the_post();
				$pid     = get_the_ID();
				$product = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
				$link    = get_permalink( $pid );

				echo '<li class="wcf-search-item">';
				echo '<a href="' . esc_url( $link ) . '" class="wcf-search-link">';

				if ( has_post_thumbnail( $pid ) ) {
					echo get_the_post_thumbnail( $pid, array( 48, 48 ), array( 'class' => 'wcf-search-thumb', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				} else {
					echo '<span class="wcf-search-thumb wcf-search-thumb--empty" aria-hidden="true"></span>';
				}

				echo '<span class="wcf-search-info">';
				echo '<span class="wcf-search-title">' . esc_html( get_the_title() ) . '</span>';
				if ( $product ) {
					echo '<span class="wcf-search-price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
				}
				echo '</span>';

				echo '</a></li>';
			}
			echo '</ul>';
		} else {
			echo '<p class="wcf-search-empty">'
				. esc_html__( 'No products found.', 'woo-category-filter' )
				. '</p>';
		}

		wp_reset_postdata();
		$html = ob_get_clean();

		wp_send_json_success( array(
			'html'  => $html,
			'count' => (int) $query->post_count,
		) );
	}
}
