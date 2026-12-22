<?php
/**
 * WordPress Admin Dashboard — Live Connected to Central Backend API.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UPS_Shield_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = wp_kses_post(
			'<p>' . __( 'Unboxing Proof Shield generates a unique QR code per order and sends minimal order metadata to your configured central cloud backend so customers can upload a voluntary unboxing proof video.', 'unboxing-proof-shield' ) . '</p>'
			. '<p>' . __( 'Videos are never stored on this WordPress site. Customers accept GDPR consent before recording. Videos auto-delete after the plan retention window (7 days Free, 90 days Pro, 365 days Pro+).', 'unboxing-proof-shield' ) . '</p>'
		);
		wp_add_privacy_policy_content( __( 'Unboxing Proof Shield', 'unboxing-proof-shield' ), $content );
	}

	public static function enqueue_assets() {
		wp_enqueue_style(
			'ups-shield-admin',
			UPS_SHIELD_PLUGIN_URL . 'assets/admin.css',
			array(),
			UPS_SHIELD_VERSION
		);
	}

	public static function register_menu() {
		add_menu_page(
			__( 'Proof Shield', 'unboxing-proof-shield' ),
			__( 'Proof Shield', 'unboxing-proof-shield' ),
			'manage_woocommerce',
			'unboxing-proof-shield',
			array( __CLASS__, 'render_settings_page' ),
			'dashicons-shield',
			56
		);
	}

	public static function register_settings() {
		register_setting(
			'ups_shield_settings_group',
			'ups_shield_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	public static function sanitize_settings( $input ) {
		$clean = array(
			'api_base_url'   => esc_url_raw( $input['api_base_url'] ?? 'https://unboxing-proof-shield.onrender.com' ),
			'api_key'        => sanitize_text_field( $input['api_key'] ?? '' ),
			'brand_color'    => sanitize_hex_color( $input['brand_color'] ?? '#0b6b53' ) ?: '#0b6b53',
			'slip_text'      => sanitize_textarea_field( $input['slip_text'] ?? '' ),
			'page_text'      => sanitize_textarea_field( $input['page_text'] ?? '' ),
			'notify_email'   => sanitize_email( $input['notify_email'] ?? get_option( 'admin_email' ) ),
			'plan_tier'      => sanitize_text_field( $input['plan_tier'] ?? 'free' ),
			'retention_days' => absint( $input['retention_days'] ?? 7 ),
		);
		update_option( 'ups_shield_settings', $clean );
		if ( ! empty( $clean['api_key'] ) ) {
			UPS_Shield_API::push_settings( $clean );
		}
		return $clean;
	}

	public static function render_settings_page() {
		$s        = UPS_Shield_API::get_settings();
		$base_url = untrailingslashit( esc_url_raw( $s['api_base_url'] ) );
		$conn     = ! empty( $s['api_key'] ) ? UPS_Shield_API::verify_connection() : new WP_Error( 'no_key', __( 'Enter your Store API Key below to connect.', 'unboxing-proof-shield' ) );
		$is_live  = ! is_wp_error( $conn ) && ! empty( $conn['ok'] );
		$orders   = $is_live ? UPS_Shield_API::get_orders() : array();
		?>
		<div class="wrap ups-wrap">
			<div class="ups-hero">
				<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
					<div>
						<h1>🛡️ <?php esc_html_e( 'Unboxing Proof Shield', 'unboxing-proof-shield' ); ?></h1>
						<p><?php esc_html_e( 'All videos are stored privately in the central cloud — never on your WordPress server.', 'unboxing-proof-shield' ); ?></p>
					</div>
					<div>
						<?php if ( $is_live ) : ?>
							<span class="ups-tag ups-tag-v">● <?php esc_html_e( 'Connected Live', 'unboxing-proof-shield' ); ?> — <?php echo esc_html( $conn['plan']['name'] ); ?> Plan</span>
						<?php else : ?>
							<span class="ups-tag ups-tag-f">● <?php esc_html_e( 'Not Connected', 'unboxing-proof-shield' ); ?></span>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<?php if ( $is_live && ! is_wp_error( $orders ) ) : ?>
				<div class="ups-card">
					<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px">
						<h2 style="margin:0"><?php esc_html_e( 'Live Orders & Unboxing Videos', 'unboxing-proof-shield' ); ?></h2>
						<div>
							<a class="button" href="<?php echo esc_url( $base_url . '/api/orders/bulk-qr-slips.pdf' ); ?>" target="_blank"><?php esc_html_e( 'Print Bulk QR Slips (PDF)', 'unboxing-proof-shield' ); ?></a>
							<a class="button button-primary" href="<?php echo esc_url( $base_url ); ?>" target="_blank"><?php esc_html_e( 'Open Full Dashboard ↗', 'unboxing-proof-shield' ); ?></a>
						</div>
					</div>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Order', 'unboxing-proof-shield' ); ?></th>
								<th><?php esc_html_e( 'Customer', 'unboxing-proof-shield' ); ?></th>
								<th><?php esc_html_e( 'Status', 'unboxing-proof-shield' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'unboxing-proof-shield' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $orders['orders'] ) ) : ?>
								<tr><td colspan="4"><?php esc_html_e( 'No orders synced yet. Place a WooCommerce order and it will appear here automatically.', 'unboxing-proof-shield' ); ?></td></tr>
							<?php else : ?>
								<?php foreach ( array_slice( $orders['orders'], 0, 20 ) as $ord ) : ?>
									<tr>
										<td><strong>#<?php echo esc_html( $ord['orderNumber'] ); ?></strong></td>
										<td><?php echo esc_html( $ord['customerName'] ); ?></td>
										<td>
											<?php
											$cls = 'ups-tag-n';
											if ( 'Video received' === $ord['status'] ) {
												$cls = 'ups-tag-v';
											} elseif ( 'Claim flagged' === $ord['status'] ) {
												$cls = 'ups-tag-f';
											}
											?>
											<span class="ups-tag <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $ord['status'] ); ?></span>
										</td>
										<td>
											<?php if ( ! empty( $ord['videoUrl'] ) ) : ?>
												<a class="button button-primary button-small" target="_blank" href="<?php echo esc_url( $base_url . $ord['videoUrl'] ); ?>"><?php esc_html_e( 'Watch Video', 'unboxing-proof-shield' ); ?></a>
											<?php endif; ?>
											<a class="button button-small" target="_blank" href="<?php echo esc_url( $base_url . $ord['qrSlipPdfUrl'] ); ?>"><?php esc_html_e( 'A6 QR PDF', 'unboxing-proof-shield' ); ?></a>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>

			<div class="ups-card">
				<h2><?php esc_html_e( 'Central Backend Connection & Branding Settings', 'unboxing-proof-shield' ); ?></h2>
				<?php if ( ! $is_live && is_wp_error( $conn ) ) : ?>
					<p style="color:#b91c1c;margin-top:0"><strong><?php echo esc_html( $conn->get_error_message() ); ?></strong></p>
				<?php endif; ?>
				<form method="post" action="options.php">
					<?php settings_fields( 'ups_shield_settings_group' ); ?>
					<table class="form-table">
						<tr>
							<th><label for="ups_api_base_url"><?php esc_html_e( 'Central Backend API URL', 'unboxing-proof-shield' ); ?></label></th>
							<td><input type="url" id="ups_api_base_url" name="ups_shield_settings[api_base_url]" value="<?php echo esc_attr( $s['api_base_url'] ); ?>" class="regular-text"></td>
						</tr>
						<tr>
							<th><label for="ups_api_key"><?php esc_html_e( 'Store API Key', 'unboxing-proof-shield' ); ?></label></th>
							<td><input type="text" id="ups_api_key" name="ups_shield_settings[api_key]" value="<?php echo esc_attr( $s['api_key'] ); ?>" class="regular-text" placeholder="ups_live_..."></td>
						</tr>
						<tr>
							<th><label for="ups_brand_color"><?php esc_html_e( 'Brand Color', 'unboxing-proof-shield' ); ?></label></th>
							<td><input type="color" id="ups_brand_color" name="ups_shield_settings[brand_color]" value="<?php echo esc_attr( $s['brand_color'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="ups_notify_email"><?php esc_html_e( 'Owner Notification Email', 'unboxing-proof-shield' ); ?></label></th>
							<td><input type="email" id="ups_notify_email" name="ups_shield_settings[notify_email]" value="<?php echo esc_attr( $s['notify_email'] ); ?>" class="regular-text"></td>
						</tr>
						<tr>
							<th><label for="ups_slip_text"><?php esc_html_e( 'Custom Text on A6 QR Slip', 'unboxing-proof-shield' ); ?></label></th>
							<td><textarea id="ups_slip_text" name="ups_shield_settings[slip_text]" rows="3" class="large-text"><?php echo esc_textarea( $s['slip_text'] ); ?></textarea></td>
						</tr>
						<tr>
							<th><label for="ups_page_text"><?php esc_html_e( 'Custom Text on Video Upload Page', 'unboxing-proof-shield' ); ?></label></th>
							<td><textarea id="ups_page_text" name="ups_shield_settings[page_text]" rows="3" class="large-text"><?php echo esc_textarea( $s['page_text'] ); ?></textarea></td>
						</tr>
					</table>
					<?php submit_button( __( 'Save & Sync with Central Backend', 'unboxing-proof-shield' ) ); ?>
				</form>
			</div>
		</div>
		<?php
	}
}
