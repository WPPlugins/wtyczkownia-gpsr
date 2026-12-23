<?php
/**
 * Companies: manufacturers, responsible persons in the EU and importers, entered once and picked in products.
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Companies (a private post type, edited on our own screen).
 */
class Companies {

	const TYPE = 'wtyg_company';
	const META = '_wtyczkownia_gpsr_company';

	/**
	 * Names, cached for the request.
	 *
	 * @var array|null
	 */
	protected static $all = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		if ( did_action( 'init' ) ) {
			self::register();
		}
	}

	/**
	 * Post type (no screens of its own, no URLs).
	 */
	public static function register() {
		if ( post_type_exists( self::TYPE ) ) {
			return;
		}
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Companies', 'wtyczkownia-gpsr' ),
					'singular_name' => __( 'Company', 'wtyczkownia-gpsr' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'can_export'      => true,
				'supports'        => array( 'title' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * Empty company.
	 *
	 * @return array
	 */
	public static function blank() {
		return array(
			'id'      => 0,
			'name'    => '',
			'address' => '',
			'country' => '',
			'email'   => '',
			'url'     => '',
			'phone'   => '',
		);
	}

	/**
	 * All companies: id => name.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$all ) {
			self::$all = array();
			$posts     = get_posts(
				array(
					'post_type'   => self::TYPE,
					'post_status' => 'publish',
					'nopaging'    => true,
					'orderby'     => 'title',
					'order'       => 'ASC',
				)
			);
			foreach ( $posts as $post ) {
				self::$all[ (int) $post->ID ] = $post->post_title;
			}
		}
		return self::$all;
	}

	/**
	 * One company.
	 *
	 * @param int|string $id Id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$id   = absint( $id );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || self::TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}
		$data         = array_merge( self::blank(), array_intersect_key( (array) get_post_meta( $id, self::META, true ), self::blank() ) );
		$data['id']   = $id;
		$data['name'] = $post->post_title;
		return $data;
	}

	/**
	 * Save a company.
	 *
	 * @param array $data Fields (not sanitized).
	 * @param int   $id   Company to change, 0 = new.
	 * @return int|\WP_Error Id.
	 */
	public static function save( $data, $id = 0 ) {
		$clean = self::sanitize( $data );
		if ( '' === $clean['name'] ) {
			return new \WP_Error( 'name', __( 'Enter the name of the company.', 'wtyczkownia-gpsr' ) );
		}
		if ( '' === $clean['address'] ) {
			return new \WP_Error( 'address', __( 'Enter the postal address.', 'wtyczkownia-gpsr' ) );
		}
		if ( '' === $clean['email'] && '' === $clean['url'] ) {
			return new \WP_Error( 'contact', __( 'Enter an e-mail address or a website: the law asks for an electronic contact.', 'wtyczkownia-gpsr' ) );
		}
		if ( $id && ! self::get( $id ) ) {
			return new \WP_Error( 'missing', __( 'This company does not exist any more.', 'wtyczkownia-gpsr' ) );
		}
		$post = array(
			'post_type'   => self::TYPE,
			'post_status' => 'publish',
			'post_title'  => $clean['name'],
		);
		if ( $id ) {
			$post['ID'] = $id;
		}
		$id = $id ? wp_update_post( $post, true ) : wp_insert_post( $post, true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		unset( $clean['id'], $clean['name'] );
		update_post_meta( $id, self::META, $clean );
		self::$all = null;
		Data::flush();
		return (int) $id;
	}

	/**
	 * Clean the fields of a form or a file.
	 *
	 * @param array $data Fields.
	 * @return array
	 */
	public static function sanitize( $data ) {
		$data    = (array) $data;
		$country = strtoupper( sanitize_key( (string) ( $data['country'] ?? '' ) ) );
		$url     = trim( (string) ( $data['url'] ?? '' ) );
		if ( '' !== $url && ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . $url;
		}
		return array(
			'id'      => 0,
			'name'    => mb_substr( sanitize_text_field( (string) ( $data['name'] ?? '' ) ), 0, 200 ),
			'address' => mb_substr( sanitize_textarea_field( (string) ( $data['address'] ?? '' ) ), 0, 500 ),
			'country' => isset( WC()->countries->get_countries()[ $country ] ) ? $country : '',
			'email'   => sanitize_email( (string) ( $data['email'] ?? '' ) ),
			'url'     => esc_url_raw( $url, array( 'http', 'https' ) ),
			'phone'   => mb_substr( sanitize_text_field( (string) ( $data['phone'] ?? '' ) ), 0, 50 ),
		);
	}

	/**
	 * Delete a company (products that used it show the next value they inherit).
	 *
	 * @param int $id Id.
	 * @return bool
	 */
	public static function delete( $id ) {
		if ( ! self::get( $id ) ) {
			return false;
		}
		wp_delete_post( $id, true );
		self::$all = null;
		Data::flush();
		return true;
	}

	/**
	 * Countries where the GPSR applies: the EU and the EEA.
	 *
	 * @return array
	 */
	public static function eu_countries() {
		$countries = array_merge( WC()->countries->get_european_union_countries(), array( 'IS', 'LI', 'NO' ) );
		/**
		 * Filter the countries counted as "in the EU" (the GPSR applies in the EU and the EEA).
		 *
		 * @param array $countries Country codes.
		 */
		return (array) apply_filters( 'wtyczkownia_gpsr_eu_countries', $countries );
	}

	/**
	 * Company based in the EU.
	 *
	 * @param array|null $company Company.
	 * @return bool
	 */
	public static function in_eu( $company ) {
		return $company && '' !== $company['country'] && in_array( $company['country'], self::eu_countries(), true );
	}

	/**
	 * Name, postal address and an electronic contact are there.
	 *
	 * @param array|null $company Company.
	 * @return bool
	 */
	public static function complete( $company ) {
		return $company && '' !== $company['name'] && '' !== $company['address'] && ( '' !== $company['email'] || '' !== $company['url'] );
	}

	/**
	 * Name of a country.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public static function country_name( $code ) {
		$countries = WC()->countries->get_countries();
		return isset( $countries[ $code ] ) ? html_entity_decode( $countries[ $code ], ENT_QUOTES, 'UTF-8' ) : '';
	}

	/**
	 * Company for customers: name, address, contact.
	 *
	 * @param array $company Company.
	 * @return string HTML.
	 */
	public static function html( $company ) {
		$lines = array( '<strong>' . esc_html( $company['name'] ) . '</strong>' );
		if ( '' !== $company['address'] ) {
			$lines[] = nl2br( esc_html( $company['address'] ), false );
		}
		if ( '' !== $company['country'] && WC()->countries->get_base_country() !== $company['country'] ) {
			$lines[] = esc_html( self::country_name( $company['country'] ) );
		}
		if ( '' !== $company['email'] ) {
			$lines[] = '<a href="mailto:' . esc_attr( antispambot( $company['email'] ) ) . '">' . esc_html( antispambot( $company['email'] ) ) . '</a>';
		}
		if ( '' !== $company['url'] ) {
			$lines[] = '<a href="' . esc_url( $company['url'] ) . '" rel="nofollow noopener" target="_blank">' . esc_html( preg_replace( '#^https?://(www\.)?#i', '', untrailingslashit( $company['url'] ) ) ) . '</a>';
		}
		if ( '' !== $company['phone'] ) {
			$lines[] = esc_html( $company['phone'] );
		}
		return implode( '<br>', $lines );
	}

	/**
	 * Name with the country, for selects.
	 *
	 * @param int $id Id.
	 * @return string
	 */
	public static function label( $id ) {
		$company = self::get( $id );
		if ( ! $company ) {
			return '';
		}
		return $company['name'] . ( '' !== $company['country'] ? ' (' . $company['country'] . ')' : '' );
	}

	/**
	 * Options for a select: id => name (country).
	 *
	 * @return array
	 */
	public static function options() {
		$out = array();
		foreach ( array_keys( self::all() ) as $id ) {
			$out[ $id ] = self::label( $id );
		}
		return $out;
	}
}
