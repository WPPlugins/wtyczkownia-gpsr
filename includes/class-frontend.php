<?php
/**
 * Shop: GPSR information on the product page (tab, under the add to cart button, block, shortcode).
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Frontend.
 */
class Frontend {

	const BLOCK = 'wtyczkownia/gpsr';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'tabs' ), 40 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'summary' ), 45 );
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'variation_data' ), 20, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_shortcode( Plugin::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	/**
	 * A few lines of CSS (the theme does the rest) and, for variations, the script that switches the data.
	 */
	public static function assets() {
		wp_register_style( 'wtyczkownia-gpsr', false, array(), WTYCZKOWNIA_GPSR_VERSION );
		wp_enqueue_style( 'wtyczkownia-gpsr' );
		wp_add_inline_style( 'wtyczkownia-gpsr', '.wtyg-info{line-height:1.5}.wtyg-info .wtyg-section{margin:0 0 1.2em}.wtyg-info .wtyg-section__title{margin:0 0 .3em;font-size:1em;font-weight:600}.wtyg-info p{margin:0 0 .5em}.wtyg-info dl{display:grid;grid-template-columns:max-content 1fr;gap:.2em 1em;margin:0}.wtyg-info dd{margin:0}.wtyg-info ul.wtyg-files{margin:0;padding:0;list-style:none}.wtyg-summary{margin:1.5em 0}' );
		if ( is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product && $product->is_type( 'variable' ) ) {
				wp_enqueue_script( 'wtyczkownia-gpsr', WTYCZKOWNIA_GPSR_URL . 'assets/js/frontend.js', array( 'jquery' ), WTYCZKOWNIA_GPSR_VERSION, true );
			}
		}
	}

	/**
	 * Sections of the information.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array key => title, html.
	 */
	public static function sections( $product ) {
		$resolved = Data::resolve( $product );
		$fields   = Data::fields();
		$sections = array();

		foreach ( array( 'manufacturer', 'responsible', 'importer' ) as $key ) {
			$company = Companies::get( $resolved[ $key ]['value'] );
			// The same company in two roles is shown once, under its first role.
			if ( $company && ! self::shown( $sections, $company['id'] ) ) {
				$sections[ $key ] = array(
					'title'   => $fields[ $key ]['label'],
					'html'    => '<p>' . Companies::html( $company ) . '</p>',
					'company' => $company['id'],
				);
			}
		}

		if ( 'yes' === Plugin::setting( 'show_id' ) ) {
			$rows = array();
			foreach ( array( 'model', 'batch' ) as $key ) {
				if ( ! Data::is_empty( $resolved[ $key ]['value'] ) ) {
					$rows[ $fields[ $key ]['label'] ] = (string) $resolved[ $key ]['value'];
				}
			}
			if ( '' !== (string) $product->get_sku() ) {
				$rows[ __( 'SKU', 'wtyczkownia-gpsr' ) ] = $product->get_sku();
			}
			$gtin = method_exists( $product, 'get_global_unique_id' ) ? (string) $product->get_global_unique_id() : '';
			if ( '' !== $gtin ) {
				$rows[ __( 'GTIN, EAN, UPC or ISBN', 'wtyczkownia-gpsr' ) ] = $gtin;
			}
			if ( $rows ) {
				$html = '<dl>';
				foreach ( $rows as $label => $value ) {
					$html .= '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd>';
				}
				$sections['id'] = array(
					'title' => __( 'Product identification', 'wtyczkownia-gpsr' ),
					'html'  => $html . '</dl>',
				);
			}
		}

		foreach ( array( 'warnings', 'instructions' ) as $key ) {
			if ( ! Data::is_empty( $resolved[ $key ]['value'] ) ) {
				$sections[ $key ] = array(
					'title' => $fields[ $key ]['label'],
					'html'  => wpautop( esc_html( (string) $resolved[ $key ]['value'] ) ),
				);
			}
		}

		$files = '';
		foreach ( (array) $resolved['files']['value'] as $file_id ) {
			$url = wp_get_attachment_url( (int) $file_id );
			if ( $url ) {
				$files .= '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( (int) $file_id ) ) . '</a></li>';
			}
		}
		if ( '' !== $files ) {
			$sections['files'] = array(
				'title' => $fields['files']['label'],
				'html'  => '<ul class="wtyg-files">' . $files . '</ul>',
			);
		}

		/**
		 * Filter the sections of the GPSR information.
		 *
		 * @param array       $sections key => title, html.
		 * @param \WC_Product $product  Product or variation.
		 * @param array       $resolved Values.
		 */
		return (array) apply_filters( 'wtyczkownia_gpsr_sections', $sections, $product, $resolved );
	}

	/**
	 * Company already shown.
	 *
	 * @param array $sections Sections.
	 * @param int   $id       Company.
	 * @return bool
	 */
	protected static function shown( $sections, $id ) {
		foreach ( $sections as $section ) {
			if ( ( $section['company'] ?? 0 ) === $id ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Sections as HTML (without the box).
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return string
	 */
	public static function inner( $product ) {
		$html = '';
		foreach ( self::sections( $product ) as $key => $section ) {
			$html .= '<div class="wtyg-section wtyg-section--' . esc_attr( (string) $key ) . '">';
			if ( '' !== (string) ( $section['title'] ?? '' ) ) {
				$html .= '<h3 class="wtyg-section__title">' . esc_html( $section['title'] ) . '</h3>';
			}
			$html .= $section['html'] . '</div>';
		}
		return $html;
	}

	/**
	 * The whole information.
	 *
	 * @param \WC_Product $product Product.
	 * @return string HTML, empty when there is nothing to show.
	 */
	public static function html( $product ) {
		$inner = self::inner( $product );
		$html  = '' === $inner ? '' : '<div class="wtyg-info" data-product="' . esc_attr( (string) $product->get_id() ) . '">' . $inner . '</div>';

		/**
		 * Filter the GPSR information of a product.
		 *
		 * @param string      $html    HTML.
		 * @param \WC_Product $product Product.
		 */
		return (string) apply_filters( 'wtyczkownia_gpsr_html', $html, $product );
	}

	/**
	 * Product of the page.
	 *
	 * @return \WC_Product|null
	 */
	protected static function current() {
		global $product;
		if ( $product instanceof \WC_Product ) {
			return $product;
		}
		$found = wc_get_product( is_product() ? get_queried_object_id() : get_the_ID() );
		return $found ? $found : null;
	}

	/**
	 * Tab next to the description.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tabs( $tabs ) {
		$product = self::current();
		if ( ! in_array( Plugin::setting( 'position' ), array( 'tab', 'both' ), true ) || ! $product || '' === self::html( $product ) ) {
			return $tabs;
		}
		$tabs['wtyczkownia_gpsr'] = array(
			'title'    => Plugin::title(),
			'priority' => 35,
			'callback' => array( __CLASS__, 'tab' ),
		);
		return $tabs;
	}

	/**
	 * Tab content.
	 */
	public static function tab() {
		$product = self::current();
		if ( $product ) {
			echo '<h2>' . esc_html( Plugin::title() ) . '</h2>';
			echo wp_kses_post( self::html( $product ) );
		}
	}

	/**
	 * Under the add to cart button (classic themes).
	 */
	public static function summary() {
		$product = self::current();
		if ( $product && in_array( Plugin::setting( 'position' ), array( 'summary', 'both' ), true ) ) {
			$html = self::html( $product );
			if ( '' !== $html ) {
				echo '<details class="wtyg-summary"><summary>' . esc_html( Plugin::title() ) . '</summary>' . wp_kses_post( $html ) . '</details>';
			}
		}
	}

	/**
	 * Information of the chosen variation, when it differs from the product.
	 *
	 * @param array       $data      Variation data.
	 * @param \WC_Product $parent    Product.
	 * @param \WC_Product $variation Variation.
	 * @return array
	 */
	public static function variation_data( $data, $parent, $variation ) {
		if ( ! $variation instanceof \WC_Product ) {
			return $data;
		}
		if ( $parent instanceof \WC_Product && self::signature( $variation ) !== self::signature( $parent ) ) {
			$data['wtyg_html'] = wp_kses_post( self::inner( $variation ) );
		}
		return $data;
	}

	/**
	 * What the information is made of (the HTML itself differs: e-mails are encoded at random).
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return string
	 */
	protected static function signature( $product ) {
		$values = wp_list_pluck( Data::resolve( $product ), 'value' );
		unset( $values['skip'] );
		$values['sku']  = $product->get_sku();
		$values['gtin'] = method_exists( $product, 'get_global_unique_id' ) ? $product->get_global_unique_id() : '';
		/**
		 * Filter what decides whether a variation shows its own information.
		 *
		 * @param array       $values  Values.
		 * @param \WC_Product $product Product or variation.
		 */
		return md5( (string) wp_json_encode( apply_filters( 'wtyczkownia_gpsr_signature', $values, $product ) ) );
	}

	/**
	 * Shortcode for page builders: [wtyczkownia_gpsr] or [wtyczkownia_gpsr id="12"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts, Plugin::SHORTCODE );
		$product = absint( $atts['id'] ) ? wc_get_product( absint( $atts['id'] ) ) : self::current();
		return $product ? wp_kses_post( self::html( $product ) ) : '';
	}

	/**
	 * Block "Product safety (GPSR)" for block themes and the editor.
	 */
	public static function register_block() {
		wp_register_script(
			'wtyczkownia-gpsr-block',
			WTYCZKOWNIA_GPSR_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			WTYCZKOWNIA_GPSR_VERSION,
			true
		);
		wp_set_script_translations( 'wtyczkownia-gpsr-block', 'wtyczkownia-gpsr' );
		register_block_type(
			WTYCZKOWNIA_GPSR_DIR . 'blocks/gpsr',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
	}

	/**
	 * Block on the page.
	 *
	 * @param array          $attributes Attributes.
	 * @param string         $content    Content.
	 * @param \WP_Block|null $block      Block.
	 * @return string
	 */
	public static function render_block( $attributes, $content = '', $block = null ) {
		$id = absint( $attributes['productId'] ?? 0 );
		if ( ! $id && $block instanceof \WP_Block && ! empty( $block->context['postId'] ) ) {
			$id = absint( $block->context['postId'] );
		}
		$product = $id ? wc_get_product( $id ) : self::current();
		$html    = $product ? self::html( $product ) : '';
		if ( '' === $html ) {
			if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
				return '';
			}
			// In the editor: say where the information will be.
			$html = '<p>' . esc_html__( 'Manufacturer, responsible person, warnings and documents of the product appear here.', 'wtyczkownia-gpsr' ) . '</p>';
		}
		$title = ! empty( $attributes['showTitle'] ) ? '<h2 class="wtyg-block__title">' . esc_html( Plugin::title() ) . '</h2>' : '';
		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'wtyg-block' ) ) . '>' . $title . wp_kses_post( $html ) . '</div>';
	}
}
