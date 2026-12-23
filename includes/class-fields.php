<?php
/**
 * Form controls of the GPSR fields (product, variation, brand, category) and cleaning of what is sent.
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Fields.
 */
class Fields {

	/**
	 * Text that says what is inherited.
	 *
	 * @param array $field     Field.
	 * @param array $inherited value, from (result of resolve()).
	 * @return string Plain text, empty when nothing is inherited.
	 */
	public static function inherited_text( $field, $inherited ) {
		if ( ! $inherited || Data::is_empty( $inherited['value'] ) ) {
			return '';
		}
		switch ( $field['type'] ) {
			case 'company':
				$value = Companies::label( $inherited['value'] );
				break;
			case 'files':
				/* translators: %d: number of documents */
				$value = sprintf( _n( '%d document', '%d documents', count( (array) $inherited['value'] ), 'wtyczkownia-gpsr' ), count( (array) $inherited['value'] ) );
				break;
			case 'multi':
				$options = (array) ( $field['options'] ?? array() );
				$value   = implode( ', ', array_intersect_key( $options, array_flip( (array) $inherited['value'] ) ) );
				break;
			case 'checkbox':
				return '';
			default:
				$value = wp_html_excerpt( (string) $inherited['value'], 120, '…' );
		}
		/* translators: 1: value, 2: where it comes from, e.g. "category Toys" */
		return sprintf( __( '%1$s (from %2$s)', 'wtyczkownia-gpsr' ), $value, $inherited['from'] );
	}

	/**
	 * The control alone.
	 *
	 * @param string $key       Field key.
	 * @param array  $field     Field.
	 * @param mixed  $value     Own value.
	 * @param string $name      Name of the input.
	 * @param string $id        Id of the input.
	 * @param array  $inherited What the place would inherit (value, from), or empty.
	 * @return string HTML.
	 */
	public static function control( $key, $field, $value, $name, $id, $inherited = array() ) {
		$text = self::inherited_text( $field, $inherited );
		switch ( $field['type'] ) {
			case 'company':
				$html  = '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" class="wtyg-company">';
				$html .= '<option value="">' . esc_html( '' !== $text ? sprintf( /* translators: %s: inherited value */ __( 'Inherited: %s', 'wtyczkownia-gpsr' ), $text ) : __( 'None', 'wtyczkownia-gpsr' ) ) . '</option>';
				foreach ( Companies::options() as $company_id => $label ) {
					$html .= '<option value="' . esc_attr( (string) $company_id ) . '"' . selected( (int) $value, $company_id, false ) . '>' . esc_html( $label ) . '</option>';
				}
				return $html . '</select>';

			case 'text':
				return '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" maxlength="200" placeholder="' . esc_attr( $text ) . '">';

			case 'textarea':
				return '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" placeholder="' . esc_attr( $text ) . '">' . esc_textarea( (string) $value ) . '</textarea>';

			case 'checkbox':
				return '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="yes"' . checked( 'yes', $value, false ) . '>';

			case 'files':
				$html = '<div class="wtyg-files" data-name="' . esc_attr( $name ) . '[]"><ul class="wtyg-files__list">';
				foreach ( (array) $value as $file_id ) {
					$html .= self::file_item( $name . '[]', (int) $file_id );
				}
				$html .= '</ul><button type="button" class="button wtyg-files__add">' . esc_html__( 'Add document', 'wtyczkownia-gpsr' ) . '</button>';
				if ( '' !== $text && Data::is_empty( $value ) ) {
					/* translators: %s: inherited documents */
					$html .= ' <span class="wtyg-inherited">' . esc_html( sprintf( __( 'Inherited: %s', 'wtyczkownia-gpsr' ), $text ) ) . '</span>';
				}
				return $html . '</div>';

			case 'multi':
				$html  = '<span class="wtyg-multi" id="' . esc_attr( $id ) . '">';
				$icons = (array) ( $field['icons'] ?? array() );
				foreach ( (array) ( $field['options'] ?? array() ) as $option => $label ) {
					$html .= '<label class="wtyg-multi__item"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( (string) $option ) . '"' . checked( in_array( (string) $option, array_map( 'strval', (array) $value ), true ), true, false ) . '> ';
					if ( isset( $icons[ $option ] ) ) {
						$html .= '<img src="' . esc_url( $icons[ $option ] ) . '" width="24" height="24" alt=""> ';
					}
					$html .= esc_html( $label ) . '</label>';
				}
				if ( '' !== $text && Data::is_empty( $value ) ) {
					/* translators: %s: inherited values */
					$html .= '<span class="wtyg-inherited">' . esc_html( sprintf( __( 'Inherited: %s', 'wtyczkownia-gpsr' ), $text ) ) . '</span>';
				}
				return $html . '</span>';
		}
		return '';
	}

	/**
	 * One document in the list.
	 *
	 * @param string $name    Name of the input.
	 * @param int    $file_id Attachment.
	 * @return string HTML.
	 */
	public static function file_item( $name, $file_id ) {
		$url = wp_get_attachment_url( $file_id );
		if ( ! $url ) {
			return '';
		}
		return '<li><input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $file_id ) . '"><span class="dashicons dashicons-media-document" aria-hidden="true"></span> <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $file_id ) ) . '</a> <button type="button" class="button-link wtyg-files__remove">' . esc_html__( 'Remove', 'wtyczkownia-gpsr' ) . '</button></li>';
	}

	/**
	 * Clean one sent value.
	 *
	 * @param array $field Field.
	 * @param mixed $raw   Sent value (unslashed).
	 * @return mixed
	 */
	public static function sanitize( $field, $raw ) {
		switch ( $field['type'] ) {
			case 'company':
				$id = absint( $raw );
				return Companies::get( $id ) ? $id : 0;
			case 'text':
				return mb_substr( sanitize_text_field( (string) $raw ), 0, 200 );
			case 'textarea':
				return sanitize_textarea_field( (string) $raw );
			case 'checkbox':
				return 'yes' === $raw ? 'yes' : '';
			case 'files':
				$ids = array();
				foreach ( (array) $raw as $file_id ) {
					$file_id = absint( $file_id );
					if ( $file_id && 'attachment' === get_post_type( $file_id ) ) {
						$ids[] = $file_id;
					}
				}
				return array_values( array_unique( $ids ) );
			case 'multi':
				$options = array_map( 'strval', array_keys( (array) ( $field['options'] ?? array() ) ) );
				return array_values( array_intersect( $options, array_map( 'strval', (array) $raw ) ) );
		}
		return '';
	}

	/**
	 * Clean the values of a form for one level.
	 *
	 * @param array  $posted Sent values (unslashed), key => value.
	 * @param string $level  variation, product or term.
	 * @return array
	 */
	public static function from_form( $posted, $level ) {
		$posted = is_array( $posted ) ? $posted : array();
		$values = array();
		foreach ( Data::fields_for( $level ) as $key => $field ) {
			$values[ $key ] = self::sanitize( $field, $posted[ $key ] ?? '' );
		}
		return $values;
	}
}
