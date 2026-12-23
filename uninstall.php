<?php
/**
 * Uninstall: settings always; companies and the GPSR data of products, brands and categories only when the shop asked for it.
 *
 * @package Wtyczkownia\Gpsr
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wtyczkownia_gpsr_settings = (array) get_option( 'wtyczkownia_gpsr', array() );
if ( 'yes' === ( $wtyczkownia_gpsr_settings['delete_data'] ?? 'no' ) ) {
	delete_post_meta_by_key( '_wtyczkownia_gpsr' );
	delete_metadata( 'term', 0, '_wtyczkownia_gpsr', '', true );
	$wtyczkownia_gpsr_companies = get_posts(
		array(
			'post_type'   => 'wtyg_company',
			'post_status' => 'any',
			'fields'      => 'ids',
			'nopaging'    => true,
		)
	);
	foreach ( $wtyczkownia_gpsr_companies as $wtyczkownia_gpsr_company ) {
		wp_delete_post( $wtyczkownia_gpsr_company, true );
	}
	delete_option( 'wtyczkownia_gpsr_defaults' );
}
delete_option( 'wtyczkownia_gpsr' );
delete_transient( 'wtyczkownia_gpsr_scan' );
