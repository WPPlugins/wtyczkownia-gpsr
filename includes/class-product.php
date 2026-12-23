<?php
/**
 * Product screen: tab "Product safety" in the product data and fields in every variation.
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Product.
 */
class Product {

	const NONCE = 'wtyg_product';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
		add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'variation_fields' ), 20, 3 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Script and styles of the product screen and of brands and categories.
	 */
	public static function assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! ( 'product' === $screen->id || in_array( $screen->taxonomy, Data::taxonomies(), true ) ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wtyczkownia-gpsr-admin', WTYCZKOWNIA_GPSR_URL . 'assets/css/admin.css', array(), WTYCZKOWNIA_GPSR_VERSION . '.' . filemtime( WTYCZKOWNIA_GPSR_DIR . 'assets/css/admin.css' ) );
		wp_enqueue_script( 'wtyczkownia-gpsr-admin', WTYCZKOWNIA_GPSR_URL . 'assets/js/admin.js', array( 'jquery' ), WTYCZKOWNIA_GPSR_VERSION . '.' . filemtime( WTYCZKOWNIA_GPSR_DIR . 'assets/js/admin.js' ), true );
		wp_localize_script(
			'wtyczkownia-gpsr-admin',
			'wtygAdmin',
			array(
				'title'  => __( 'Documents', 'wtyczkownia-gpsr' ),
				'button' => __( 'Add', 'wtyczkownia-gpsr' ),
				'remove' => __( 'Remove', 'wtyczkownia-gpsr' ),
			)
		);
	}

	/**
	 * Tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['wtyczkownia_gpsr'] = array(
			'label'    => __( 'Product safety', 'wtyczkownia-gpsr' ),
			'target'   => 'wtyczkownia_gpsr_data',
			'class'    => array( 'hide_if_grouped', 'hide_if_external' ),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Problems of a product as a notice.
	 *
	 * @param \WC_Product $product Product.
	 * @return string HTML.
	 */
	public static function problems_html( $product ) {
		if ( ! $product->get_id() || 'auto-draft' === $product->get_status() || ! Data::checked( $product ) ) {
			return '';
		}
		$labels   = Data::problem_labels();
		$problems = array_intersect_key( $labels, array_flip( Data::problems( $product ) ) );
		$required = array_intersect_key( $problems, array_flip( Data::REQUIRED ) );
		$optional = array_diff_key( $problems, $required );
		if ( $required ) {
			$html = '<div class="wtyg-state wtyg-state--check"><strong>' . esc_html__( 'Missing:', 'wtyczkownia-gpsr' ) . '</strong> ' . esc_html( implode( ', ', $required ) ) . '</div>';
		} else {
			$html = '<p class="wtyg-state wtyg-state--ok">' . esc_html__( 'Everything required on every product page is there.', 'wtyczkownia-gpsr' ) . '</p>';
		}
		if ( $optional ) {
			$html .= '<div class="wtyg-state wtyg-state--info"><strong>' . esc_html__( 'Also missing, needed when the product has risks or instructions:', 'wtyczkownia-gpsr' ) . '</strong> ' . esc_html( implode( ', ', $optional ) ) . '</div>';
		}
		return $html;
	}

	/**
	 * Fields of one level, in the markup of the product data panel.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @param string      $level   product or variation.
	 * @param string      $name    Name prefix of the inputs.
	 * @param string      $id      Id prefix.
	 * @return string HTML.
	 */
	public static function fields_html( $product, $level, $name, $id ) {
		$own       = Data::product_values( $product->get_id() );
		$inherited = $product->get_id() ? Data::resolve( $product, true ) : array();
		$html      = '';
		$groups    = array(
			'company'  => array(),
			'text'     => array(),
			'textarea' => array(),
			'other'    => array(),
		);
		foreach ( Data::fields_for( $level ) as $key => $field ) {
			$group                    = isset( $groups[ $field['type'] ] ) ? $field['type'] : 'other';
			$groups[ $group ][ $key ] = $field;
		}
		foreach ( $groups as $fields ) {
			if ( ! $fields ) {
				continue;
			}
			$html .= 'variation' === $level ? '<div class="wtyg-variation-group">' : '<div class="options_group">';
			foreach ( $fields as $key => $field ) {
				$control = Fields::control( $key, $field, $own[ $key ] ?? '', $name . '[' . $key . ']', $id . $key, $inherited[ $key ] ?? array() );
				$desc    = isset( $field['desc'] ) ? '<span class="description">' . esc_html( $field['desc'] ) . '</span>' : '';
				if ( 'variation' === $level ) {
					$html .= '<p class="form-row form-row-full wtyg-field wtyg-field--' . esc_attr( $field['type'] ) . '"><label for="' . esc_attr( $id . $key ) . '">' . esc_html( $field['label'] ) . '</label> ' . $control . '</p>';
				} else {
					$html .= '<p class="form-field wtyg-field wtyg-field--' . esc_attr( $field['type'] ) . '"><label for="' . esc_attr( $id . $key ) . '">' . esc_html( $field['label'] ) . '</label>' . $control . ( 'checkbox' === $field['type'] ? ' ' : '<br>' ) . $desc . '</p>';
				}
			}
			$html .= '</div>';
		}
		return $html;
	}

	/**
	 * Panel.
	 */
	public static function panel() {
		global $product_object;
		$product = $product_object instanceof \WC_Product ? $product_object : new \WC_Product_Simple();
		?>
		<div id="wtyczkownia_gpsr_data" class="panel woocommerce_options_panel hidden wtyg-panel">
			<?php wp_nonce_field( self::NONCE, 'wtyg_product_nonce' ); ?>
			<div class="options_group">
				<?php echo wp_kses_post( self::problems_html( $product ) ); ?>
				<p class="wtyg-intro">
					<?php esc_html_e( 'Empty fields take the value of the brand, then of the category, then the shop default.', 'wtyczkownia-gpsr' ); ?>
					<a href="<?php echo esc_url( Admin::url( 'companies' ) ); ?>" target="_blank"><?php esc_html_e( 'Manage companies', 'wtyczkownia-gpsr' ); ?></a>
				</p>
			</div>
			<?php
			// Built from escaped parts in Fields::control().
			echo self::fields_html( $product, 'product', 'wtyczkownia_gpsr', 'wtyg_' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			/**
			 * End of the panel.
			 *
			 * @param \WC_Product $product Product.
			 */
			do_action( 'wtyczkownia_gpsr_product_panel', $product );
			?>
		</div>
		<?php
	}

	/**
	 * Save the product.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function save( $product ) {
		if ( ! isset( $_POST['wtyg_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wtyg_product_nonce'] ) ), self::NONCE ) || ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field in Fields::from_form().
		$posted = isset( $_POST['wtyczkownia_gpsr'] ) ? (array) wp_unslash( $_POST['wtyczkownia_gpsr'] ) : array();
		$values = array_merge( Data::product_values( $product->get_id() ), Fields::from_form( $posted, 'product' ) );
		$values = array_filter( $values, array( Data::class, 'not_empty' ) );
		if ( $values ) {
			$product->update_meta_data( Data::META, $values );
		} else {
			$product->delete_meta_data( Data::META );
		}
		Data::flush();
	}

	/**
	 * Fields in a variation.
	 *
	 * @param int      $loop      Index.
	 * @param array    $data      Variation data.
	 * @param \WP_Post $variation Variation.
	 */
	public static function variation_fields( $loop, $data, $variation ) {
		$product = wc_get_product( $variation->ID );
		if ( ! $product ) {
			return;
		}
		echo '<div class="wtyg-variation"><p class="form-row form-row-full wtyg-variation__title"><strong>' . esc_html__( 'Product safety', 'wtyczkownia-gpsr' ) . '</strong> <span class="description">' . esc_html__( 'Empty = as in the product.', 'wtyczkownia-gpsr' ) . '</span></p>';
		wp_nonce_field( self::NONCE, 'wtyg_variation_nonce' );
		// Built from escaped parts in Fields::control().
		echo self::fields_html( $product, 'variation', 'wtyczkownia_gpsr_v[' . (int) $loop . ']', 'wtyg_v' . (int) $loop . '_' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
	}

	/**
	 * Save a variation.
	 *
	 * @param int $variation_id Variation.
	 * @param int $loop         Index.
	 */
	public static function save_variation( $variation_id, $loop ) {
		if ( ! isset( $_POST['wtyg_variation_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wtyg_variation_nonce'] ) ), self::NONCE ) || ! current_user_can( 'edit_product', $variation_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field in Fields::from_form().
		$all    = isset( $_POST['wtyczkownia_gpsr_v'] ) ? (array) wp_unslash( $_POST['wtyczkownia_gpsr_v'] ) : array();
		$values = array_merge( Data::product_values( $variation_id ), Fields::from_form( $all[ $loop ] ?? array(), 'variation' ) );
		Data::save_product( $variation_id, $values );
	}
}
