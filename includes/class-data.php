<?php
/**
 * GPSR data of products: fields, where they are saved, inheritance and what is missing.
 *
 * Every field is taken from the first place that has it:
 * variation > product > brand > category > shop default.
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Data.
 */
class Data {

	const META  = '_wtyczkownia_gpsr';
	const CACHE = 'wtyczkownia_gpsr_scan';

	/**
	 * Required on every product page. The other codes (warnings, files) are needed when the product has risks or
	 * instructions: shown in the same places, marked as recommended.
	 */
	const REQUIRED = array( 'manufacturer', 'eu', 'id', 'image' );

	/**
	 * Resolved products of this request.
	 *
	 * @var array
	 */
	protected static $resolved = array();

	/**
	 * The scan cache was already deleted in this request.
	 *
	 * @var bool
	 */
	protected static $flushed = false;

	/**
	 * Hooks: anything that can change the result empties the cache of the list.
	 */
	public static function init() {
		foreach ( array( 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation', 'woocommerce_new_product_variation', 'deleted_post', 'trashed_post', 'untrashed_post', 'set_object_terms', 'created_term', 'edited_term', 'delete_term', 'update_option_' . Plugin::DEFAULTS_OPTION, 'add_option_' . Plugin::DEFAULTS_OPTION ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush' ) );
		}
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta', 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'meta_changed' ), 10, 3 );
		}
	}

	/**
	 * Our meta changed (also by an import or another plugin).
	 *
	 * @param mixed  $meta_id   Meta id.
	 * @param int    $object_id Object.
	 * @param string $key       Key.
	 */
	public static function meta_changed( $meta_id, $object_id, $key ) {
		if ( in_array( $key, array( self::META, '_thumbnail_id', '_sku', '_global_unique_id', '_virtual', Companies::META ), true ) ) {
			self::flush();
		}
	}

	/**
	 * Forget cached results.
	 */
	public static function flush() {
		self::$resolved = array();
		if ( ! self::$flushed ) {
			delete_transient( self::CACHE );
			self::$flushed = true;
		}
	}

	/**
	 * Fields.
	 *
	 * Levels: variation, product, term (brand and category), default (settings).
	 *
	 * @return array key => type, label, levels, desc.
	 */
	public static function fields() {
		$all    = array( 'variation', 'product', 'term', 'default' );
		$fields = array(
			'manufacturer' => array(
				'type'   => 'company',
				'label'  => __( 'Manufacturer', 'wtyczkownia-gpsr' ),
				'levels' => $all,
			),
			'responsible'  => array(
				'type'   => 'company',
				'label'  => __( 'Responsible person in the EU', 'wtyczkownia-gpsr' ),
				'desc'   => __( 'Needed when the manufacturer is outside the EU.', 'wtyczkownia-gpsr' ),
				'levels' => $all,
			),
			'importer'     => array(
				'type'   => 'company',
				'label'  => __( 'Importer', 'wtyczkownia-gpsr' ),
				'desc'   => __( 'The company that brings the product into the EU, if there is one.', 'wtyczkownia-gpsr' ),
				'levels' => $all,
			),
			'model'        => array(
				'type'   => 'text',
				'label'  => __( 'Type or model', 'wtyczkownia-gpsr' ),
				'levels' => array( 'variation', 'product' ),
			),
			'batch'        => array(
				'type'   => 'text',
				'label'  => __( 'Batch or serial number', 'wtyczkownia-gpsr' ),
				'levels' => array( 'variation', 'product' ),
			),
			'warnings'     => array(
				'type'   => 'textarea',
				'label'  => __( 'Safety warnings', 'wtyczkownia-gpsr' ),
				'desc'   => __( 'In the language of the shop, e.g. "Not suitable for children under 3 years. Small parts."', 'wtyczkownia-gpsr' ),
				'levels' => $all,
			),
			'instructions' => array(
				'type'   => 'textarea',
				'label'  => __( 'Safety information', 'wtyczkownia-gpsr' ),
				'desc'   => __( 'How to use, store and dispose of the product safely.', 'wtyczkownia-gpsr' ),
				'levels' => $all,
			),
			'files'        => array(
				'type'   => 'files',
				'label'  => __( 'Documents', 'wtyczkownia-gpsr' ),
				'desc'   => __( 'Manual, safety sheet, declaration of conformity (PDF).', 'wtyczkownia-gpsr' ),
				'levels' => array( 'product', 'term' ),
			),
			'skip'         => array(
				'type'   => 'checkbox',
				'label'  => __( 'Leave out of the checks', 'wtyczkownia-gpsr' ),
				'desc'   => __( 'Not a consumer product, e.g. a service, a gift card or an antique.', 'wtyczkownia-gpsr' ),
				'levels' => array( 'product' ),
			),
		);

		/**
		 * Filter the GPSR fields (add-ons can add their own).
		 *
		 * @param array $fields key => type, label, levels, desc, options.
		 */
		return (array) apply_filters( 'wtyczkownia_gpsr_fields', $fields );
	}

	/**
	 * Fields of one level.
	 *
	 * @param string $level variation, product, term or default.
	 * @return array
	 */
	public static function fields_for( $level ) {
		return array_filter(
			self::fields(),
			static function ( $field ) use ( $level ) {
				return in_array( $level, (array) $field['levels'], true );
			}
		);
	}

	/**
	 * Nothing entered.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_empty( $value ) {
		return null === $value || '' === $value || 0 === $value || '0' === $value || array() === $value || false === $value;
	}

	/**
	 * Own values of a product or variation.
	 *
	 * @param int $id Product or variation.
	 * @return array
	 */
	public static function product_values( $id ) {
		$values = get_post_meta( $id, self::META, true );
		return is_array( $values ) ? $values : array();
	}

	/**
	 * Own values of a brand or category.
	 *
	 * @param int $term_id Term.
	 * @return array
	 */
	public static function term_values( $term_id ) {
		$values = get_term_meta( $term_id, self::META, true );
		return is_array( $values ) ? $values : array();
	}

	/**
	 * Shop defaults.
	 *
	 * @return array
	 */
	public static function default_values() {
		return (array) get_option( Plugin::DEFAULTS_OPTION, array() );
	}

	/**
	 * Save own values: empty ones are removed, so the product inherits them again.
	 *
	 * @param int   $id     Product or variation.
	 * @param array $values Values (already sanitized).
	 */
	public static function save_product( $id, $values ) {
		$values = array_filter( (array) $values, array( __CLASS__, 'not_empty' ) );
		if ( $values ) {
			update_post_meta( $id, self::META, $values );
		} else {
			delete_post_meta( $id, self::META );
		}
		self::flush();
	}

	/**
	 * Save own values of a term.
	 *
	 * @param int   $term_id Term.
	 * @param array $values  Values (already sanitized).
	 */
	public static function save_term( $term_id, $values ) {
		$values = array_filter( (array) $values, array( __CLASS__, 'not_empty' ) );
		if ( $values ) {
			update_term_meta( $term_id, self::META, $values );
		} else {
			delete_term_meta( $term_id, self::META );
		}
		self::flush();
	}

	/**
	 * For array_filter.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function not_empty( $value ) {
		return ! self::is_empty( $value );
	}

	/**
	 * Taxonomies of brands: WooCommerce Brands and the popular brand plugins.
	 *
	 * @return array
	 */
	public static function brand_taxonomies() {
		/**
		 * Filter the taxonomies used as brands (in this order).
		 *
		 * @param array $taxonomies Taxonomies.
		 */
		$taxonomies = (array) apply_filters( 'wtyczkownia_gpsr_brand_taxonomies', array( 'product_brand', 'pwb-brand', 'yith_product_brand' ) );
		return array_values( array_filter( $taxonomies, 'taxonomy_exists' ) );
	}

	/**
	 * Taxonomies with GPSR fields: brands first, then categories.
	 *
	 * @return array
	 */
	public static function taxonomies() {
		return array_merge( self::brand_taxonomies(), array( 'product_cat' ) );
	}

	/**
	 * Brands and categories of a product, the most specific first, then their parents.
	 *
	 * @param int $product_id Product (not a variation).
	 * @return \WP_Term[]
	 */
	public static function terms( $product_id ) {
		$out = array();
		foreach ( self::taxonomies() as $taxonomy ) {
			$terms = get_the_terms( $product_id, $taxonomy );
			if ( ! is_array( $terms ) ) {
				continue;
			}
			$depth = array();
			foreach ( $terms as $term ) {
				$depth[ $term->term_id ] = count( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) );
			}
			usort(
				$terms,
				static function ( $a, $b ) use ( $depth ) {
					return array( $depth[ $b->term_id ], $a->term_id ) <=> array( $depth[ $a->term_id ], $b->term_id );
				}
			);
			$level = array();
			foreach ( $terms as $term ) {
				$level[ $term->term_id ] = $term;
			}
			foreach ( $terms as $term ) {
				foreach ( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) as $parent_id ) {
					$parent = get_term( $parent_id, $taxonomy );
					if ( $parent instanceof \WP_Term && ! isset( $level[ $parent_id ] ) ) {
						$level[ $parent_id ] = $parent;
					}
				}
			}
			$out = array_merge( $out, array_values( $level ) );
		}
		return $out;
	}

	/**
	 * Places a product takes values from, in order.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array level, label, values.
	 */
	public static function chain( $product ) {
		$chain     = array();
		$parent_id = $product->get_parent_id();
		if ( $product->is_type( 'variation' ) ) {
			$chain[] = array(
				'level'  => 'variation',
				'label'  => __( 'variation', 'wtyczkownia-gpsr' ),
				'values' => self::product_values( $product->get_id() ),
			);
		} else {
			$parent_id = $product->get_id();
		}
		$chain[] = array(
			'level'  => 'product',
			'label'  => __( 'product', 'wtyczkownia-gpsr' ),
			'values' => self::product_values( $parent_id ),
		);
		$brands = self::brand_taxonomies();
		foreach ( self::terms( $parent_id ) as $term ) {
			$chain[] = array(
				'level'  => 'term',
				'label'  => in_array( $term->taxonomy, $brands, true )
					/* translators: %s: name of the brand */
					? sprintf( __( 'brand %s', 'wtyczkownia-gpsr' ), $term->name )
					/* translators: %s: name of the category */
					: sprintf( __( 'category %s', 'wtyczkownia-gpsr' ), $term->name ),
				'values' => self::term_values( $term->term_id ),
				'term'   => $term,
			);
		}
		$chain[] = array(
			'level'  => 'default',
			'label'  => __( 'shop default', 'wtyczkownia-gpsr' ),
			'values' => self::default_values(),
		);
		return $chain;
	}

	/**
	 * Values a product shows, with where each comes from.
	 *
	 * @param \WC_Product $product  Product or variation.
	 * @param bool        $skip_own Leave out the product's own level (variation: only the variation): what it would inherit.
	 * @return array key => value, level, from.
	 */
	public static function resolve( $product, $skip_own = false ) {
		$cache = $product->get_id() . ( $skip_own ? '-i' : '' );
		if ( $product->get_id() && isset( self::$resolved[ $cache ] ) ) {
			return self::$resolved[ $cache ];
		}
		$fields = self::fields();
		$chain  = self::chain( $product );
		if ( $skip_own ) {
			array_shift( $chain );
		}
		$out = array();
		foreach ( $fields as $key => $field ) {
			$out[ $key ] = array(
				'value' => '',
				'level' => '',
				'from'  => '',
			);
			if ( 'checkbox' === $field['type'] && ! $skip_own ) {
				// Not inherited: only the product itself (or its parent) says it.
				$own = $product->is_type( 'variation' ) ? self::product_values( $product->get_parent_id() ) : self::product_values( $product->get_id() );
				$out[ $key ]['value'] = 'yes' === ( $own[ $key ] ?? '' ) ? 'yes' : '';
				continue;
			}
			foreach ( $chain as $place ) {
				if ( ! in_array( $place['level'], (array) $field['levels'], true ) ) {
					continue;
				}
				/**
				 * Filter one value at one place of the inheritance.
				 *
				 * @param mixed       $value   Value.
				 * @param string      $key     Field.
				 * @param array       $place   level, label, values (term: also term).
				 * @param \WC_Product $product Product or variation.
				 */
				$value = apply_filters( 'wtyczkownia_gpsr_value', $place['values'][ $key ] ?? '', $key, $place, $product );
				if ( 'company' === $field['type'] && ! Companies::get( $value ) ) {
					$value = 0;
				}
				if ( ! self::is_empty( $value ) ) {
					$out[ $key ] = array(
						'value' => $value,
						'level' => $place['level'],
						'from'  => $place['label'],
					);
					break;
				}
			}
		}
		if ( $product->get_id() ) {
			self::$resolved[ $cache ] = $out;
		}
		return $out;
	}

	/**
	 * Value of one field.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @param string      $key     Field.
	 * @return mixed
	 */
	public static function value( $product, $key ) {
		$resolved = self::resolve( $product );
		return $resolved[ $key ]['value'] ?? '';
	}

	/**
	 * Products the GPSR checks look at: physical, not left out.
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function checked( $product ) {
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( ! $parent || ! self::checked( $parent ) ) {
				return false;
			}
		}
		$check = ! $product->is_virtual() && ! $product->is_type( array( 'grouped', 'external' ) ) && 'yes' !== self::value( $product, 'skip' );
		/**
		 * Filter whether the GPSR checks look at a product.
		 *
		 * @param bool        $check   Checked.
		 * @param \WC_Product $product Product.
		 */
		return (bool) apply_filters( 'wtyczkownia_gpsr_checked', $check, $product );
	}

	/**
	 * Some operator responsible for the product is in the EU: the manufacturer, the importer
	 * or the responsible person (GPSR article 16).
	 *
	 * @param array $resolved Result of resolve().
	 * @return bool
	 */
	public static function eu_ok( $resolved ) {
		foreach ( array( 'manufacturer', 'importer', 'responsible' ) as $key ) {
			if ( Companies::in_eu( Companies::get( $resolved[ $key ]['value'] ?? 0 ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * What is missing.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array Codes: manufacturer, eu, id, image, warnings, files.
	 */
	public static function problems( $product ) {
		$resolved     = self::resolve( $product );
		$manufacturer = Companies::get( $resolved['manufacturer']['value'] );
		$codes        = array();
		if ( ! Companies::complete( $manufacturer ) ) {
			$codes[] = 'manufacturer';
		} elseif ( ! self::eu_ok( $resolved ) ) {
			$codes[] = 'eu';
		}
		$gtin = method_exists( $product, 'get_global_unique_id' ) ? $product->get_global_unique_id() : '';
		if ( self::is_empty( $resolved['model']['value'] ?? '' ) && self::is_empty( $resolved['batch']['value'] ?? '' ) && '' === (string) $product->get_sku() && '' === (string) $gtin ) {
			$codes[] = 'id';
		}
		if ( ! $product->get_image_id() ) {
			$codes[] = 'image';
		}
		if ( self::is_empty( $resolved['warnings']['value'] ?? '' ) && self::is_empty( $resolved['instructions']['value'] ?? '' ) ) {
			$codes[] = 'warnings';
		}
		if ( self::is_empty( $resolved['files']['value'] ?? '' ) ) {
			$codes[] = 'files';
		}

		/**
		 * Filter what a product misses.
		 *
		 * @param array       $codes    Codes.
		 * @param \WC_Product $product  Product or variation.
		 * @param array       $resolved Values.
		 */
		return array_values( (array) apply_filters( 'wtyczkownia_gpsr_problems', $codes, $product, $resolved ) );
	}

	/**
	 * Texts of the problems.
	 *
	 * @return array code => text.
	 */
	public static function problem_labels() {
		return array(
			'manufacturer' => __( 'No manufacturer', 'wtyczkownia-gpsr' ),
			'eu'           => __( 'Manufacturer outside the EU: no responsible person in the EU', 'wtyczkownia-gpsr' ),
			'id'           => __( 'No type, model, batch, SKU or GTIN', 'wtyczkownia-gpsr' ),
			'image'        => __( 'No product image', 'wtyczkownia-gpsr' ),
			'warnings'     => __( 'No safety warnings or information', 'wtyczkownia-gpsr' ),
			'files'        => __( 'No documents', 'wtyczkownia-gpsr' ),
		);
	}

	/**
	 * Problems of all published products, cached for a day (or until something changes).
	 *
	 * @return array product id => codes.
	 */
	public static function scan() {
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$out  = array();
		$page = 1;
		do {
			$ids = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'posts_per_page' => 200,
					'paged'          => $page,
					'orderby'        => 'ID',
					'order'          => 'DESC',
				)
			);
			_prime_post_caches( $ids, true, true );
			update_object_term_cache( $ids, 'product' );
			foreach ( $ids as $id ) {
				$product = wc_get_product( $id );
				if ( $product && self::checked( $product ) ) {
					$out[ (int) $id ] = self::problems( $product );
				}
			}
			self::$resolved = array();
			++$page;
		} while ( count( $ids ) === 200 );
		set_transient( self::CACHE, $out, DAY_IN_SECONDS );
		self::$flushed = false;
		return $out;
	}
}
