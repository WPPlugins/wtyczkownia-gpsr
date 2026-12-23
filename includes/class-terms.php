<?php
/**
 * GPSR fields of brands and categories: set once, used by all their products.
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Terms.
 */
class Terms {

	const NONCE = 'wtyg_term';

	/**
	 * Hooks (brand taxonomies are registered on init).
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'hooks' ), 99 );
	}

	/**
	 * Hooks of every taxonomy.
	 */
	public static function hooks() {
		foreach ( Data::taxonomies() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'add_fields' ), 20 );
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'edit_fields' ), 20, 2 );
			add_action( 'created_' . $taxonomy, array( __CLASS__, 'save' ) );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save' ) );
		}
	}

	/**
	 * Fields of a term.
	 *
	 * @param int $term_id Term, 0 = new.
	 * @return array label, control, desc.
	 */
	protected static function rows( $term_id ) {
		$own  = $term_id ? Data::term_values( $term_id ) : array();
		$rows = array();
		foreach ( Data::fields_for( 'term' ) as $key => $field ) {
			$rows[ $key ] = array(
				'label'   => $field['label'],
				'control' => Fields::control( $key, $field, $own[ $key ] ?? '', 'wtyczkownia_gpsr[' . $key . ']', 'wtyg_' . $key ),
				'desc'    => $field['desc'] ?? '',
			);
		}
		return $rows;
	}

	/**
	 * Heading text.
	 *
	 * @return string
	 */
	protected static function intro() {
		return __( 'Products of this brand or category use these values when they have none of their own.', 'wtyczkownia-gpsr' );
	}

	/**
	 * New term form.
	 */
	public static function add_fields() {
		wp_nonce_field( self::NONCE, 'wtyg_term_nonce' );
		echo '<h2 class="wtyg-term-title">' . esc_html__( 'Product safety (GPSR)', 'wtyczkownia-gpsr' ) . '</h2><p class="description">' . esc_html( self::intro() ) . '</p>';
		foreach ( self::rows( 0 ) as $key => $row ) {
			// The control is built from escaped parts in Fields::control().
			echo '<div class="form-field wtyg-term-field"><label for="' . esc_attr( 'wtyg_' . $key ) . '">' . esc_html( $row['label'] ) . '</label>' . $row['control'] . ( '' !== $row['desc'] ? '<p class="description">' . esc_html( $row['desc'] ) . '</p>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Edit term form.
	 *
	 * @param \WP_Term $term     Term.
	 * @param string   $taxonomy Taxonomy.
	 */
	public static function edit_fields( $term, $taxonomy ) {
		echo '<tr class="form-field"><th scope="row" colspan="2"><h2 class="wtyg-term-title">' . esc_html__( 'Product safety (GPSR)', 'wtyczkownia-gpsr' ) . '</h2><p class="description">' . esc_html( self::intro() ) . '</p>';
		wp_nonce_field( self::NONCE, 'wtyg_term_nonce' );
		echo '</th></tr>';
		foreach ( self::rows( $term->term_id ) as $key => $row ) {
			// The control is built from escaped parts in Fields::control().
			echo '<tr class="form-field wtyg-term-field"><th scope="row"><label for="' . esc_attr( 'wtyg_' . $key ) . '">' . esc_html( $row['label'] ) . '</label></th><td>' . $row['control'] . ( '' !== $row['desc'] ? '<p class="description">' . esc_html( $row['desc'] ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Save.
	 *
	 * @param int $term_id Term.
	 */
	public static function save( $term_id ) {
		if ( ! isset( $_POST['wtyg_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wtyg_term_nonce'] ) ), self::NONCE ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field in Fields::from_form().
		$posted = isset( $_POST['wtyczkownia_gpsr'] ) ? (array) wp_unslash( $_POST['wtyczkownia_gpsr'] ) : array();
		Data::save_term( $term_id, array_merge( Data::term_values( $term_id ), Fields::from_form( $posted, 'term' ) ) );
	}
}
