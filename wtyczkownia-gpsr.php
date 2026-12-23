<?php
/**
 * Plugin Name:          Wtyczkownia - Product Safety (GPSR) for WooCommerce
 * Plugin URI:           https://wtyczkownia.pl/wtyczki/gpsr-woocommerce/
 * Description:          EU General Product Safety Regulation (GPSR) for WooCommerce: manufacturer, responsible person in the EU, importer, product identification, safety warnings and documents on every product page. Set them once for a brand, a category or the whole shop.
 * Version:              1.0.1
 * Requires at least:    6.4
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Wtyczkownia
 * Author URI:           https://wtyczkownia.pl/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          wtyczkownia-gpsr
 * Domain Path:          /languages
 * WC requires at least: 8.0
 * WC tested up to:      11.4
 *
 * @package Wtyczkownia\Gpsr
 */

defined( 'ABSPATH' ) || exit;

define( 'WTYCZKOWNIA_GPSR_VERSION', '1.0.1' );
define( 'WTYCZKOWNIA_GPSR_FILE', __FILE__ );
define( 'WTYCZKOWNIA_GPSR_DIR', plugin_dir_path( __FILE__ ) );
define( 'WTYCZKOWNIA_GPSR_URL', plugin_dir_url( __FILE__ ) );

require_once WTYCZKOWNIA_GPSR_DIR . 'includes/class-plugin.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action( 'plugins_loaded', array( \Wtyczkownia\Gpsr\Plugin::class, 'boot' ), 20 );
