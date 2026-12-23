<?php
/**
 * Settings: WooCommerce → GPSR → Settings (a WooCommerce settings tab).
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class Settings {

	const TAB = 'wtyczkownia-gpsr';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_settings_pages', array( __CLASS__, 'add_page' ) );
		foreach ( array( 'manufacturer', 'responsible', 'importer' ) as $key ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . Plugin::DEFAULTS_OPTION . '[' . $key . ']', array( __CLASS__, 'sanitize_company' ) );
		}
		foreach ( array( 'warnings', 'instructions' ) as $key ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . Plugin::DEFAULTS_OPTION . '[' . $key . ']', array( __CLASS__, 'sanitize_text' ) );
		}
	}

	/**
	 * URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=wc-settings&tab=' . self::TAB );
	}

	/**
	 * Register the tab.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function add_page( $pages ) {
		require_once WTYCZKOWNIA_GPSR_DIR . 'includes/class-settings-page.php';
		$pages[] = new Settings_Page();
		return $pages;
	}

	/**
	 * Fields.
	 *
	 * @return array
	 */
	public static function fields() {
		$o     = Plugin::OPTION;
		$d     = Plugin::defaults();
		$field = static function ( $key, $args ) use ( $o, $d ) {
			return array_merge(
				array(
					'id'      => $o . '[' . $key . ']',
					'default' => $d[ $key ] ?? '',
				),
				$args
			);
		};
		$default = static function ( $key, $args ) {
			return array_merge( array( 'id' => Plugin::DEFAULTS_OPTION . '[' . $key . ']' ), $args );
		};
		$companies = array( '' => __( 'None', 'wtyczkownia-gpsr' ) ) + Companies::options();
		$labels    = Data::fields();

		$fields = array(
			array(
				'type'  => 'title',
				'id'    => 'wtyg_show',
				'title' => __( 'Product page', 'wtyczkownia-gpsr' ),
				'desc'  => __( 'Customers must see the manufacturer, the responsible person in the EU, the product identification and the warnings before they buy.', 'wtyczkownia-gpsr' ),
			),
			$field(
				'position',
				array(
					'title'   => __( 'Show', 'wtyczkownia-gpsr' ),
					'type'    => 'select',
					'options' => array(
						'tab'     => __( 'In a tab next to the description', 'wtyczkownia-gpsr' ),
						'summary' => __( 'Under the add to cart button (classic themes)', 'wtyczkownia-gpsr' ),
						'both'    => __( 'In both places', 'wtyczkownia-gpsr' ),
						'none'    => __( 'Only where I put the block or the shortcode', 'wtyczkownia-gpsr' ),
					),
					'desc'    => sprintf(
						/* translators: %s: shortcode */
						__( 'Block themes show the tab in the "Product Details" block. You can also add the block "Product safety (GPSR)" to the product template, or the shortcode %s in a page builder.', 'wtyczkownia-gpsr' ),
						'<code>[' . Plugin::SHORTCODE . ']</code>'
					),
				)
			),
			$field( 'tab_title', array( 'title' => __( 'Title', 'wtyczkownia-gpsr' ), 'type' => 'text', 'placeholder' => __( 'Product safety', 'wtyczkownia-gpsr' ) ) ),
			$field( 'show_id', array( 'title' => __( 'Product identification', 'wtyczkownia-gpsr' ), 'type' => 'checkbox', 'desc' => __( 'Show the type or model, batch, SKU and GTIN', 'wtyczkownia-gpsr' ) ) ),
			array( 'type' => 'sectionend', 'id' => 'wtyg_show' ),

			array(
				'type'  => 'title',
				'id'    => 'wtyg_defaults',
				'title' => __( 'Shop defaults', 'wtyczkownia-gpsr' ),
				'desc'  => sprintf(
					/* translators: %s: link to the companies */
					__( 'For all products that have no value of their own, from their brand or from their category. Add companies first in %s.', 'wtyczkownia-gpsr' ),
					'<a href="' . esc_url( Admin::url( 'companies' ) ) . '">' . esc_html__( 'Companies', 'wtyczkownia-gpsr' ) . '</a>'
				),
			),
			$default( 'manufacturer', array( 'title' => $labels['manufacturer']['label'], 'type' => 'select', 'options' => $companies ) ),
			$default( 'responsible', array( 'title' => $labels['responsible']['label'], 'type' => 'select', 'options' => $companies, 'desc_tip' => __( 'Needed when the manufacturer is outside the EU.', 'wtyczkownia-gpsr' ) ) ),
			$default( 'importer', array( 'title' => $labels['importer']['label'], 'type' => 'select', 'options' => $companies ) ),
			$default( 'warnings', array( 'title' => $labels['warnings']['label'], 'type' => 'textarea', 'css' => 'min-height:80px' ) ),
			$default( 'instructions', array( 'title' => $labels['instructions']['label'], 'type' => 'textarea', 'css' => 'min-height:80px' ) ),
			array( 'type' => 'sectionend', 'id' => 'wtyg_defaults' ),

			array(
				'type'  => 'title',
				'id'    => 'wtyg_other',
				'title' => __( 'Other', 'wtyczkownia-gpsr' ),
			),
			$field( 'delete_data', array( 'title' => __( 'When deleting the plugin', 'wtyczkownia-gpsr' ), 'type' => 'checkbox', 'desc' => __( 'Also delete the companies and the GPSR data of all products, brands and categories', 'wtyczkownia-gpsr' ) ) ),
			array( 'type' => 'sectionend', 'id' => 'wtyg_other' ),
		);

		/**
		 * Filter the settings (add-ons can add their own).
		 *
		 * @param array $fields Fields.
		 */
		return apply_filters( 'wtyczkownia_gpsr_settings', $fields );
	}

	/**
	 * Only an existing company.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_company( $value ) {
		$id = absint( $value );
		return Companies::get( $id ) ? (string) $id : '';
	}

	/**
	 * Plain text.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_text( $value ) {
		return sanitize_textarea_field( (string) $value );
	}
}
