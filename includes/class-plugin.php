<?php
/**
 * Bootstrap and shared helpers.
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Main class.
 */
final class Plugin {

	const OPTION          = 'wtyczkownia_gpsr';
	const DEFAULTS_OPTION = 'wtyczkownia_gpsr_defaults';
	const SHORTCODE       = 'wtyczkownia_gpsr';
	const SITE_URL        = 'https://wtyczkownia.pl/';

	/**
	 * Load everything once WooCommerce is there.
	 */
	public static function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Product Safety (GPSR) needs WooCommerce.', 'wtyczkownia-gpsr' ) . '</p></div>';
				}
			);
			return;
		}

		foreach ( array( 'companies', 'data', 'fields', 'product', 'terms', 'frontend', 'settings', 'admin' ) as $file ) {
			require_once WTYCZKOWNIA_GPSR_DIR . 'includes/class-' . $file . '.php';
		}

		Companies::init();
		Data::init();
		Product::init();
		Terms::init();
		Frontend::init();
		Settings::init();
		Admin::init();

		add_filter( 'plugin_action_links_' . plugin_basename( WTYCZKOWNIA_GPSR_FILE ), array( __CLASS__, 'action_links' ) );

		/**
		 * The plugin is loaded (the PRO add-on hooks in here).
		 */
		do_action( 'wtyczkownia_gpsr_loaded' );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// tab = own tab next to the description, summary = under the add to cart button, both, none = only the block and shortcode.
			'position'    => 'tab',
			'tab_title'   => '',
			'show_id'     => 'yes',
			'delete_data' => 'no',
		);
	}

	/**
	 * A setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function setting( $key ) {
		$options  = (array) get_option( self::OPTION, array() );
		$defaults = self::defaults();
		return array_key_exists( $key, $options ) ? $options[ $key ] : ( $defaults[ $key ] ?? '' );
	}

	/**
	 * Title of the tab and of the section.
	 *
	 * @return string
	 */
	public static function title() {
		$title = trim( (string) self::setting( 'tab_title' ) );
		return '' !== $title ? $title : __( 'Product safety', 'wtyczkownia-gpsr' );
	}

	/**
	 * Plugins screen link.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( Settings::url() ) . '">' . esc_html__( 'Settings', 'wtyczkownia-gpsr' ) . '</a>' );
		return $links;
	}
}
