<?php
/**
 * WooCommerce settings tab "GPSR".
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Settings page.
 */
class Settings_Page extends \WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = Settings::TAB;
		$this->label = __( 'GPSR', 'wtyczkownia-gpsr' );
		parent::__construct();
		add_action( 'woocommerce_settings_' . $this->id, array( Admin::class, 'header' ), 1 );
		add_action( 'woocommerce_settings_' . $this->id, array( Admin::class, 'footer' ), 999 );
	}

	/**
	 * One section.
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		return array( '' => __( 'Settings', 'wtyczkownia-gpsr' ) );
	}

	/**
	 * Fields.
	 *
	 * @param string $section_id Section.
	 * @return array
	 */
	protected function get_settings_for_section_core( $section_id ) {
		return '' === $section_id ? Settings::fields() : array();
	}

	/**
	 * Our header has the tabs.
	 */
	public function output_sections() {}
}
