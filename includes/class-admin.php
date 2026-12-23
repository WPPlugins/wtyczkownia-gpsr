<?php
/**
 * Admin: WooCommerce → GPSR (products missing data, companies).
 *
 * @package Wtyczkownia\Gpsr
 */

namespace Wtyczkownia\Gpsr;

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class Admin {

	const PAGE     = 'wtyczkownia-gpsr';
	const PER_PAGE = 20;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 57 );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wtyg_company_save', array( __CLASS__, 'handle_company_save' ) );
		add_action( 'admin_post_wtyg_company_delete', array( __CLASS__, 'handle_company_delete' ) );
		add_action( 'admin_post_wtyg_refresh', array( __CLASS__, 'handle_refresh' ) );
	}

	/**
	 * URL of a screen.
	 *
	 * @param string $view Screen ('' = products missing data).
	 * @param array  $args More query args.
	 * @return string
	 */
	public static function url( $view = '', $args = array() ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE . ( '' !== $view ? '&view=' . $view : '' ) );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'GPSR', 'wtyczkownia-gpsr' ), __( 'GPSR', 'wtyczkownia-gpsr' ), 'manage_woocommerce', self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Highlight GPSR on our settings tab too.
	 *
	 * @param string|null $file Submenu file.
	 * @return string|null
	 */
	public static function submenu_file( $file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'], $_GET['tab'] ) && 'wc-settings' === $_GET['page'] && Settings::TAB === $_GET['tab'] ) {
			return self::PAGE;
		}
		return $file;
	}

	/**
	 * CSS on our screens.
	 */
	public static function assets() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable
		if ( self::PAGE !== $page && ! ( 'wc-settings' === $page && Settings::TAB === $tab ) ) {
			return;
		}
		foreach ( array( 'settings' => 'assets/css/admin-settings.css', 'admin' => 'assets/css/admin.css' ) as $name => $file ) {
			wp_enqueue_style( 'wtyczkownia-gpsr-' . $name, WTYCZKOWNIA_GPSR_URL . $file, array(), WTYCZKOWNIA_GPSR_VERSION . '.' . filemtime( WTYCZKOWNIA_GPSR_DIR . $file ) );
		}
	}

	/* ------------------------------------------------------------------ header */

	/**
	 * Header with tabs: the same markup and classes as every Wtyczkownia plugin
	 * (styles in assets/css/admin-settings.css).
	 *
	 * @param bool $wide Wider container (lists).
	 */
	public static function header( $wide = false ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$on_settings = isset( $_GET['page'] ) && 'wc-settings' === $_GET['page'];
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugin = get_plugin_data( WTYCZKOWNIA_GPSR_FILE, false, true );
		$is_pro = (bool) apply_filters( 'wtyczkownia_gpsr_is_pro', false );
		$tabs   = (array) apply_filters(
			'wtyczkownia_gpsr_tabs',
			array(
				self::url()            => __( 'Products', 'wtyczkownia-gpsr' ),
				self::url( 'companies' ) => __( 'Companies', 'wtyczkownia-gpsr' ),
				Settings::url()        => __( 'Settings', 'wtyczkownia-gpsr' ),
			)
		);
		/**
		 * Version line (the PRO add-on appends its version).
		 *
		 * @param string $meta Text.
		 */
		/* translators: %s: version */
		$meta = apply_filters( 'wtyczkownia_gpsr_settings_meta', sprintf( __( 'Version %s', 'wtyczkownia-gpsr' ), WTYCZKOWNIA_GPSR_VERSION ) );
		?>
		<div class="wtyczk-wrap<?php echo $wide ? ' wtyczk-wrap--wide' : ''; ?>">
		<div class="wtyczk-head">
			<img class="wtyczk-head__icon" src="<?php echo esc_url( (string) apply_filters( 'wtyczkownia_gpsr_settings_icon', WTYCZKOWNIA_GPSR_URL . 'assets/img/icon.svg?ver=' . filemtime( WTYCZKOWNIA_GPSR_DIR . 'assets/img/icon.svg' ) ) ); ?>" width="48" height="48" alt="">
			<div>
				<h1 class="wtyczk-head__title">
					<?php echo esc_html( $plugin['Name'] ); ?>
					<span class="wtyczk-head__badge<?php echo $is_pro ? ' wtyczk-head__badge--pro' : ''; ?>"><?php echo $is_pro ? 'PRO' : esc_html__( 'Free', 'wtyczkownia-gpsr' ); ?></span>
				</h1>
				<p class="wtyczk-head__meta"><?php echo esc_html( $meta ); ?></p>
			</div>
			<nav class="wtyczk-head__links" aria-label="<?php esc_attr_e( 'Plugin links', 'wtyczkownia-gpsr' ); ?>">
				<a href="<?php echo esc_url( Plugin::SITE_URL . 'kontakt/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Help', 'wtyczkownia-gpsr' ); ?></a>
			</nav>
		</div>
		<nav class="wtyczk-tabs" aria-label="<?php esc_attr_e( 'Sections', 'wtyczkownia-gpsr' ); ?>">
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
			$i    = 0;
			foreach ( $tabs as $url => $label ) :
				if ( $on_settings ) {
					$active = Settings::url() === $url;
				} elseif ( '' !== $view ) {
					$active = (bool) preg_match( '/[?&]view=' . preg_quote( $view, '/' ) . '(&|$)/', $url );
				} else {
					$active = 0 === $i;
				}
				++$i;
				?>
				<a href="<?php echo esc_url( $url ); ?>" class="<?php echo $active ? 'is-active' : ''; ?>" <?php echo $active ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
		if ( ! $on_settings ) {
			// WordPress moves admin notices behind this marker; without it they land inside our header.
			echo '<hr class="wp-header-end">';
		}
	}

	/**
	 * Close the header container.
	 */
	public static function footer() {
		echo '</div>';
	}

	/* ------------------------------------------------------------------ pages */

	/**
	 * WooCommerce → GPSR.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		echo '<div class="wrap">';
		self::header( true );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
		if ( '' !== $view && has_action( 'wtyczkownia_gpsr_admin_view_' . $view ) ) {
			/**
			 * Own screens of the PRO add-on: admin.php?page=wtyczkownia-gpsr&view=...
			 */
			do_action( 'wtyczkownia_gpsr_admin_view_' . $view );
		} elseif ( 'companies' === $view ) {
			self::render_companies();
		} else {
			self::render_products();
		}
		self::footer();
		echo '</div>';
	}

	/**
	 * Result of the last action.
	 */
	protected static function notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$done     = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
		$messages = array(
			'saved'   => array( 'success', __( 'Company saved.', 'wtyczkownia-gpsr' ) ),
			'deleted' => array( 'success', __( 'Company deleted. Its products now show the next value they inherit.', 'wtyczkownia-gpsr' ) ),
		);
		if ( isset( $messages[ $done ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $messages[ $done ][0] ) . ' inline"><p>' . esc_html( $messages[ $done ][1] ) . '</p></div>';
		}
		$error = get_transient( 'wtyg_error_' . get_current_user_id() );
		if ( $error ) {
			delete_transient( 'wtyg_error_' . get_current_user_id() );
			echo '<div class="notice notice-error inline"><p>' . esc_html( (string) $error ) . '</p></div>';
		}
	}

	/**
	 * Products missing data: the ones without required data first.
	 */
	protected static function render_products() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$scan     = Data::scan();
		$labels   = Data::problem_labels();
		$required = array();
		$optional = array();
		foreach ( $scan as $id => $codes ) {
			if ( array_intersect( $codes, Data::REQUIRED ) ) {
				$required[ $id ] = $codes;
			} elseif ( $codes ) {
				$optional[ $id ] = $codes;
			}
		}
		$missing = $required + $optional;
		$total   = count( $missing );
		$pages = (int) ceil( $total / self::PER_PAGE );
		$rows  = array_slice( $missing, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE, true );
		?>
		<div class="wtyg-card">
			<h2 class="wtyg-card__title">
				<?php esc_html_e( 'Products missing data', 'wtyczkownia-gpsr' ); ?>
				<span class="wtyg-status <?php echo $total ? 'wtyg-status--check' : 'wtyg-status--ok'; ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: products missing data, 2: products checked */
							__( '%1$d of %2$d', 'wtyczkownia-gpsr' ),
							$total,
							count( $scan )
						)
					);
					?>
				</span>
				<a class="wtyg-card__link" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wtyg_refresh' ), 'wtyg_refresh' ) ); ?>"><?php esc_html_e( 'Check again', 'wtyczkownia-gpsr' ); ?></a>
			</h2>
			<p class="description"><?php esc_html_e( 'Published products that are not virtual. Fastest way to fill the gaps: set the manufacturer in the brand or the category, or a default for the whole shop in the settings.', 'wtyczkownia-gpsr' ); ?></p>
			<p class="description">
				<mark class="wtyg-status wtyg-status--check"><?php esc_html_e( 'Required', 'wtyczkownia-gpsr' ); ?></mark> <?php esc_html_e( 'Must be on every product page.', 'wtyczkownia-gpsr' ); ?>
				<mark class="wtyg-status"><?php esc_html_e( 'Recommended', 'wtyczkownia-gpsr' ); ?></mark> <?php esc_html_e( 'Warnings and documents: needed when the product has risks or instructions.', 'wtyczkownia-gpsr' ); ?>
			</p>
			<?php if ( ! Companies::all() ) : ?>
				<div class="notice notice-info inline"><p>
					<?php esc_html_e( 'Start with the companies: add the manufacturers, responsible persons and importers of your products.', 'wtyczkownia-gpsr' ); ?>
					<a href="<?php echo esc_url( self::url( 'companies' ) ); ?>"><?php esc_html_e( 'Add a company', 'wtyczkownia-gpsr' ); ?></a>
				</p></div>
			<?php endif; ?>
			<?php if ( ! $rows ) : ?>
				<div class="wtyg-empty"><p><strong><?php esc_html_e( 'No product misses any data.', 'wtyczkownia-gpsr' ); ?></strong></p></div>
			<?php else : ?>
				<div class="wtyg-table-wrap"><table class="widefat striped wtyg-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Product', 'wtyczkownia-gpsr' ); ?></th>
							<th><?php esc_html_e( 'Missing', 'wtyczkownia-gpsr' ); ?></th>
							<th><?php esc_html_e( 'Manufacturer', 'wtyczkownia-gpsr' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $rows as $id => $codes ) :
							$product = wc_get_product( $id );
							if ( ! $product ) {
								continue;
							}
							$resolved = Data::resolve( $product );
							?>
							<tr>
								<td><a class="row-title" href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a><?php echo $product->get_sku() ? '<br><span class="wtyg-muted">' . esc_html( $product->get_sku() ) . '</span>' : ''; ?></td>
								<td>
									<?php foreach ( $codes as $code ) : ?>
										<mark class="wtyg-status<?php echo in_array( $code, Data::REQUIRED, true ) ? ' wtyg-status--check' : ''; ?>"><?php echo esc_html( $labels[ $code ] ?? $code ); ?></mark>
									<?php endforeach; ?>
								</td>
								<td>
									<?php
									$label = Companies::label( $resolved['manufacturer']['value'] );
									echo '' !== $label ? esc_html( $label ) . '<br><span class="wtyg-muted">' . esc_html( $resolved['manufacturer']['from'] ) . '</span>' : '-';
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table></div>
				<?php if ( $pages > 1 ) : ?>
					<div class="wtyg-pages">
						<?php
						echo wp_kses_post(
							(string) paginate_links(
								array(
									'base'    => add_query_arg( 'paged', '%#%' ),
									'format'  => '',
									'current' => $paged,
									'total'   => $pages,
								)
							)
						);
						?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
		/**
		 * Below the list.
		 */
		do_action( 'wtyczkownia_gpsr_admin_products' );
	}

	/**
	 * Companies: list and form.
	 */
	protected static function render_companies() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit    = isset( $_GET['company'] ) ? absint( $_GET['company'] ) : 0;
		$company = $edit ? Companies::get( $edit ) : null;
		$company = $company ? $company : Companies::blank();
		$saved   = get_transient( 'wtyg_form_' . get_current_user_id() );
		if ( is_array( $saved ) ) {
			delete_transient( 'wtyg_form_' . get_current_user_id() );
			$company = array_merge( $company, $saved );
		}
		self::notices();
		$all = Companies::all();
		?>
		<div class="wtyg-card">
			<h2 class="wtyg-card__title"><?php esc_html_e( 'Companies', 'wtyczkownia-gpsr' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Manufacturers, responsible persons in the EU and importers. Enter each one once, then pick it in products, brands, categories or the shop defaults.', 'wtyczkownia-gpsr' ); ?></p>
			<?php if ( ! $all ) : ?>
				<div class="wtyg-empty"><p><strong><?php esc_html_e( 'No companies yet.', 'wtyczkownia-gpsr' ); ?></strong></p></div>
			<?php else : ?>
				<div class="wtyg-table-wrap"><table class="widefat striped wtyg-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'wtyczkownia-gpsr' ); ?></th>
							<th><?php esc_html_e( 'Address', 'wtyczkownia-gpsr' ); ?></th>
							<th><?php esc_html_e( 'Contact', 'wtyczkownia-gpsr' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( array_keys( $all ) as $id ) :
							$c = Companies::get( $id );
							if ( ! $c ) {
								continue;
							}
							?>
							<tr>
								<td>
									<a class="row-title" href="<?php echo esc_url( self::url( 'companies', array( 'company' => $id ) ) ); ?>"><?php echo esc_html( $c['name'] ); ?></a>
									<?php if ( '' !== $c['country'] ) : ?>
										<br><span class="wtyg-muted"><?php echo esc_html( Companies::country_name( $c['country'] ) ); ?></span>
										<?php if ( ! Companies::in_eu( $c ) ) : ?>
											<mark class="wtyg-status wtyg-status--check"><?php esc_html_e( 'Outside the EU', 'wtyczkownia-gpsr' ); ?></mark>
										<?php endif; ?>
									<?php endif; ?>
								</td>
								<td><?php echo nl2br( esc_html( $c['address'] ), false ); ?></td>
								<td><?php echo esc_html( implode( ' · ', array_filter( array( $c['email'], $c['url'], $c['phone'] ) ) ) ); ?></td>
								<td class="wtyg-actions">
									<a href="<?php echo esc_url( self::url( 'companies', array( 'company' => $id ) ) ); ?>"><?php esc_html_e( 'Edit', 'wtyczkownia-gpsr' ); ?></a>
									<a class="wtyg-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wtyg_company_delete&company=' . $id ), 'wtyg_company_delete_' . $id ) ); ?>" onclick="return confirm( this.dataset.confirm );" data-confirm="<?php esc_attr_e( 'Delete this company?', 'wtyczkownia-gpsr' ); ?>"><?php esc_html_e( 'Delete', 'wtyczkownia-gpsr' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table></div>
			<?php endif; ?>
		</div>

		<div class="wtyg-card" id="wtyg-company-form">
			<h2 class="wtyg-card__title"><?php echo $company['id'] ? esc_html__( 'Edit company', 'wtyczkownia-gpsr' ) : esc_html__( 'Add a company', 'wtyczkownia-gpsr' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'wtyg_company_save' ); ?>
				<input type="hidden" name="action" value="wtyg_company_save">
				<input type="hidden" name="company" value="<?php echo esc_attr( (string) $company['id'] ); ?>">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="wtyg-name"><?php esc_html_e( 'Name', 'wtyczkownia-gpsr' ); ?></label></th>
						<td><input type="text" id="wtyg-name" name="name" class="regular-text" required maxlength="200" value="<?php echo esc_attr( $company['name'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wtyg-address"><?php esc_html_e( 'Postal address', 'wtyczkownia-gpsr' ); ?></label></th>
						<td><textarea id="wtyg-address" name="address" class="regular-text" rows="3" required maxlength="500"><?php echo esc_textarea( $company['address'] ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="wtyg-country"><?php esc_html_e( 'Country', 'wtyczkownia-gpsr' ); ?></label></th>
						<td>
							<select id="wtyg-country" name="country" required>
								<option value=""><?php esc_html_e( 'Choose a country', 'wtyczkownia-gpsr' ); ?></option>
								<?php
								$country = '' !== $company['country'] ? $company['country'] : WC()->countries->get_base_country();
								foreach ( WC()->countries->get_countries() as $code => $name ) :
									?>
									<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $country, $code ); ?>><?php echo esc_html( html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Decides whether the company is in the EU.', 'wtyczkownia-gpsr' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wtyg-email"><?php esc_html_e( 'E-mail', 'wtyczkownia-gpsr' ); ?></label></th>
						<td><input type="email" id="wtyg-email" name="email" class="regular-text" value="<?php echo esc_attr( $company['email'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wtyg-url"><?php esc_html_e( 'Website', 'wtyczkownia-gpsr' ); ?></label></th>
						<td><input type="url" id="wtyg-url" name="url" class="regular-text" value="<?php echo esc_attr( $company['url'] ); ?>" placeholder="https://"><p class="description"><?php esc_html_e( 'An e-mail address or a website is needed.', 'wtyczkownia-gpsr' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="wtyg-phone"><?php esc_html_e( 'Phone (optional)', 'wtyczkownia-gpsr' ); ?></label></th>
						<td><input type="text" id="wtyg-phone" name="phone" class="regular-text" maxlength="50" value="<?php echo esc_attr( $company['phone'] ); ?>"></td>
					</tr>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save company', 'wtyczkownia-gpsr' ); ?></button>
					<?php if ( $company['id'] ) : ?>
						<a class="button" href="<?php echo esc_url( self::url( 'companies' ) ); ?>"><?php esc_html_e( 'Cancel', 'wtyczkownia-gpsr' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ actions */

	/**
	 * Stop when the user may not do it.
	 */
	protected static function allowed() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wtyczkownia-gpsr' ), 403 );
		}
	}

	/**
	 * Save a company.
	 */
	public static function handle_company_save() {
		self::allowed();
		check_admin_referer( 'wtyg_company_save' );
		$id     = isset( $_POST['company'] ) ? absint( $_POST['company'] ) : 0;
		$fields = array();
		foreach ( array( 'name', 'address', 'country', 'email', 'url', 'phone' ) as $key ) {
			// Cleaned in Companies::sanitize().
			$fields[ $key ] = isset( $_POST[ $key ] ) ? (string) wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		$result = Companies::save( $fields, $id );
		if ( is_wp_error( $result ) ) {
			set_transient( 'wtyg_error_' . get_current_user_id(), $result->get_error_message(), 60 );
			set_transient( 'wtyg_form_' . get_current_user_id(), Companies::sanitize( $fields ), 60 );
			wp_safe_redirect( self::url( 'companies', $id ? array( 'company' => $id ) : array() ) . '#wtyg-company-form' );
			exit;
		}
		wp_safe_redirect( self::url( 'companies', array( 'done' => 'saved' ) ) );
		exit;
	}

	/**
	 * Delete a company.
	 */
	public static function handle_company_delete() {
		self::allowed();
		$id = isset( $_GET['company'] ) ? absint( $_GET['company'] ) : 0;
		check_admin_referer( 'wtyg_company_delete_' . $id );
		Companies::delete( $id );
		wp_safe_redirect( self::url( 'companies', array( 'done' => 'deleted' ) ) );
		exit;
	}

	/**
	 * Check all products again.
	 */
	public static function handle_refresh() {
		self::allowed();
		check_admin_referer( 'wtyg_refresh' );
		delete_transient( Data::CACHE );
		wp_safe_redirect( self::url() );
		exit;
	}
}
