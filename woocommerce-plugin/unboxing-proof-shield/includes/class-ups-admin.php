<?php
/**
 * WordPress Admin Dashboard — Complete Merchant Tools Inside WordPress.
 * Orders, Videos, Bulk QR Slips (PDF), Export CSV, Alerts, and Branding
 * all stay inside WordPress Admin (never on the public marketing website).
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

		// Secure authenticated actions inside WordPress Admin.
		add_action( 'admin_post_ups_shield_connect', array( __CLASS__, 'handle_connect' ) );
		add_action( 'admin_post_ups_shield_export_csv', array( __CLASS__, 'handle_export_csv' ) );
		add_action( 'admin_post_ups_shield_bulk_pdf', array( __CLASS__, 'handle_bulk_pdf' ) );
		add_action( 'admin_post_ups_shield_new_order', array( __CLASS__, 'handle_new_order' ) );
		add_action( 'admin_post_ups_shield_flag', array( __CLASS__, 'handle_flag' ) );
		add_action( 'admin_post_ups_shield_unflag', array( __CLASS__, 'handle_unflag' ) );
		add_action( 'admin_post_ups_shield_delete_video', array( __CLASS__, 'handle_delete_video' ) );
		add_action( 'admin_post_ups_shield_read_alerts', array( __CLASS__, 'handle_read_alerts' ) );
	}

	private static function check_admin_access( $nonce_action ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'unboxing-proof-shield' ) );
		}
		check_admin_referer( $nonce_action );
	}

	private static function redirect_notice( $type, $message, $tab = 'orders' ) {
		$url = add_query_arg(
			array(
				'page'       => 'unboxing-proof-shield',
				'tab'        => sanitize_key( $tab ),
				'ups_notice' => rawurlencode( $message ),
				'ups_type'   => sanitize_key( $type ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	public static function handle_connect() {
		self::check_admin_access( 'ups_shield_connect' );
		$s = UPS_Shield_API::get_settings();
		if ( ! empty( $_POST['api_base_url'] ) ) {
			$posted_url = trim( esc_url_raw( wp_unslash( $_POST['api_base_url'] ) ) );
			if ( ! empty( $posted_url ) ) {
				$s['api_base_url'] = untrailingslashit( $posted_url );
			}
		}
		if ( empty( $s['api_base_url'] ) || false !== strpos( $s['api_base_url'], 'localhost:3080' ) ) {
			$s['api_base_url'] = 'https://unboxing-proof-shield.onrender.com';
		}
		update_option( 'ups_shield_settings', $s );

		$res = UPS_Shield_API::connect_store();
		if ( is_wp_error( $res ) ) {
			self::redirect_notice( 'error', $res->get_error_message(), 'settings' );
		}
		if ( ! empty( $res['apiKey'] ) ) {
			$s['api_key'] = sanitize_text_field( $res['apiKey'] );
			update_option( 'ups_shield_settings', $s );
			UPS_Shield_API::push_settings( $s );
			self::redirect_notice( 'success', __( 'Connected! Your WooCommerce store is now live with Unboxing Proof Shield.', 'unboxing-proof-shield' ), 'orders' );
		}
		self::redirect_notice( 'error', __( 'Could not retrieve Store API Key from backend.', 'unboxing-proof-shield' ), 'settings' );
	}

	public static function handle_export_csv() {
		self::check_admin_access( 'ups_shield_export_csv' );
		$res = UPS_Shield_API::export_csv();
		if ( is_wp_error( $res ) ) {
			self::redirect_notice( 'error', $res->get_error_message(), 'orders' );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="unboxing-proof-orders.csv"' );
		echo $res['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public static function handle_bulk_pdf() {
		self::check_admin_access( 'ups_shield_bulk_pdf' );
		$res = UPS_Shield_API::bulk_qr_pdf();
		if ( is_wp_error( $res ) ) {
			self::redirect_notice( 'error', $res->get_error_message(), 'orders' );
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="bulk-qr-slips.pdf"' );
		echo $res['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public static function handle_new_order() {
		self::check_admin_access( 'ups_shield_new_order' );
		$order_number = sanitize_text_field( wp_unslash( $_POST['order_number'] ?? '' ) );
		if ( empty( $order_number ) ) {
			self::redirect_notice( 'error', __( 'Order number is required.', 'unboxing-proof-shield' ), 'orders' );
		}
		$res = UPS_Shield_API::create_order(
			array(
				'orderNumber'   => $order_number,
				'customerName'  => sanitize_text_field( wp_unslash( $_POST['customer_name'] ?? 'Customer' ) ),
				'customerEmail' => sanitize_email( wp_unslash( $_POST['customer_email'] ?? '' ) ),
				'product'       => sanitize_text_field( wp_unslash( $_POST['product'] ?? 'Order Item' ) ),
				'total'         => sanitize_text_field( wp_unslash( $_POST['total'] ?? '$0.00' ) ),
			)
		);
		if ( is_wp_error( $res ) ) {
			self::redirect_notice( 'error', $res->get_error_message(), 'orders' );
		}
		self::redirect_notice( 'success', sprintf( __( 'Order #%s created with unique QR link.', 'unboxing-proof-shield' ), $order_number ), 'orders' );
	}

	public static function handle_flag() {
		self::check_admin_access( 'ups_shield_order_action' );
		$id  = sanitize_text_field( wp_unslash( $_GET['order_id'] ?? '' ) );
		$res = UPS_Shield_API::flag_claim( $id, 'No unboxing proof submitted' );
		if ( is_wp_error( $res ) ) {
			self::redirect_notice( 'error', $res->get_error_message(), 'orders' );
		}
		self::redirect_notice( 'success', __( 'Claim flagged.', 'unboxing-proof-shield' ), 'orders' );
	}

	public static function handle_unflag() {
		self::check_admin_access( 'ups_shield_order_action' );
		$id  = sanitize_text_field( wp_unslash( $_GET['order_id'] ?? '' ) );
		$res = UPS_Shield_API::unflag_claim( $id );
		if ( is_wp_error( $res ) ) {
			self::redirect_notice( 'error', $res->get_error_message(), 'orders' );
		}
		self::redirect_notice( 'success', __( 'Claim unflagged.', 'unboxing-proof-shield' ), 'orders' );
	}

	public static function handle_delete_video() {
		self::check_admin_access( 'ups_shield_order_action' );
		$id  = sanitize_text_field( wp_unslash( $_GET['order_id'] ?? '' ) );
		$res = UPS_Shield_API::delete_video( $id );
		if ( is_wp_error( $res ) ) {
			self::redirect_notice( 'error', $res->get_error_message(), 'orders' );
		}
		self::redirect_notice( 'success', __( 'Video deleted permanently (GDPR).', 'unboxing-proof-shield' ), 'orders' );
	}

	public static function handle_read_alerts() {
		self::check_admin_access( 'ups_shield_read_alerts' );
		UPS_Shield_API::mark_notifications_read();
		self::redirect_notice( 'success', __( 'All alerts marked read.', 'unboxing-proof-shield' ), 'alerts' );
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

	public static function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'unboxing-proof-shield' ) && 'edit.php' !== $hook && 'post.php' !== $hook && 'woocommerce_page_wc-orders' !== $hook ) {
			return;
		}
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
		if ( ! is_array( $input ) ) {
			$input = array();
		}
		$raw_url = trim( (string) ( $input['api_base_url'] ?? 'https://unboxing-proof-shield.onrender.com' ) );
		if ( empty( $raw_url ) ) {
			$raw_url = 'https://unboxing-proof-shield.onrender.com';
		}
		$clean = array(
			'api_base_url'   => untrailingslashit( esc_url_raw( $raw_url ) ),
			'api_key'        => sanitize_text_field( trim( (string) ( $input['api_key'] ?? '' ) ) ),
			'brand_color'    => sanitize_hex_color( $input['brand_color'] ?? '#0b6b53' ) ?: '#0b6b53',
			'slip_text'      => sanitize_textarea_field( $input['slip_text'] ?? '' ),
			'page_text'      => sanitize_textarea_field( $input['page_text'] ?? '' ),
			'notify_email'   => sanitize_email( $input['notify_email'] ?? get_option( 'admin_email' ) ),
			'plan_tier'      => sanitize_text_field( $input['plan_tier'] ?? 'free' ),
			'retention_days' => absint( $input['retention_days'] ?? 7 ),
		);
		// IMPORTANT: Never call update_option() inside sanitize_callback — that causes infinite recursion in WordPress options.php!
		if ( ! empty( $clean['api_key'] ) && ! empty( $clean['api_base_url'] ) ) {
			UPS_Shield_API::push_settings( $clean, $clean['api_base_url'], $clean['api_key'] );
		}
		return $clean;
	}

	public static function render_settings_page() {
		$s         = UPS_Shield_API::get_settings();
		$base_url  = untrailingslashit( esc_url_raw( $s['api_base_url'] ) );
		$conn      = ! empty( $s['api_key'] ) ? UPS_Shield_API::verify_connection() : new WP_Error( 'no_key', __( 'Click "Connect Store Automatically" or enter your Store API Key.', 'unboxing-proof-shield' ) );
		$is_live   = ! is_wp_error( $conn ) && ! empty( $conn['ok'] );
		$tab       = sanitize_key( wp_unslash( $_GET['tab'] ?? ( $is_live ? 'orders' : 'settings' ) ) );
		$q         = sanitize_text_field( wp_unslash( $_GET['ups_q'] ?? '' ) );
		$status    = sanitize_text_field( wp_unslash( $_GET['ups_status'] ?? '' ) );
		$orders    = $is_live ? UPS_Shield_API::get_orders( array( 'q' => $q, 'status' => $status ) ) : array();
		$alerts    = ( $is_live && 'alerts' === $tab ) ? UPS_Shield_API::get_notifications() : array();
		$stats     = ( ! is_wp_error( $orders ) && ! empty( $orders['stats'] ) ) ? $orders['stats'] : array( 'videoReceived' => 0, 'noVideo' => 0, 'claimFlagged' => 0 );
		$can_pdf   = $is_live && ! empty( $conn['plan']['evidencePdf'] );
		$notice    = sanitize_text_field( wp_unslash( $_GET['ups_notice'] ?? '' ) );
		$n_type    = sanitize_key( wp_unslash( $_GET['ups_type'] ?? 'success' ) );
		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=ups_shield_export_csv' ), 'ups_shield_export_csv' );
		$bulk_url   = wp_nonce_url( admin_url( 'admin-post.php?action=ups_shield_bulk_pdf' ), 'ups_shield_bulk_pdf' );
		$base_page  = admin_url( 'admin.php?page=unboxing-proof-shield' );
		?>
		<div class="wrap ups-wrap">
			<div class="ups-hero">
				<div class="ups-hero-row">
					<div>
						<h1>🛡️ <?php esc_html_e( 'Unboxing Proof Shield', 'unboxing-proof-shield' ); ?></h1>
						<p><?php esc_html_e( 'Manage orders, unboxing videos, QR slips, exports & alerts directly inside WordPress. Videos stay privately in cloud storage — never on your WordPress disk.', 'unboxing-proof-shield' ); ?></p>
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

			<?php if ( $notice ) : ?>
				<div class="notice notice-<?php echo 'error' === $n_type ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
			<?php endif; ?>

			<h2 class="nav-tab-wrapper ups-tabs">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'orders', $base_page ) ); ?>" class="nav-tab <?php echo 'orders' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Orders & Videos', 'unboxing-proof-shield' ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'alerts', $base_page ) ); ?>" class="nav-tab <?php echo 'alerts' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Alerts', 'unboxing-proof-shield' ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base_page ) ); ?>" class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Connection & Branding', 'unboxing-proof-shield' ); ?></a>
			</h2>

			<?php if ( 'orders' === $tab ) : ?>
				<?php if ( ! $is_live ) : ?>
					<div class="ups-card">
						<h2><?php esc_html_e( 'Connect This WooCommerce Store', 'unboxing-proof-shield' ); ?></h2>
						<p><?php esc_html_e( 'Click below to automatically generate your private Store API Key and start syncing WooCommerce orders inside WordPress.', 'unboxing-proof-shield' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'ups_shield_connect' ); ?>
							<input type="hidden" name="action" value="ups_shield_connect">
							<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Connect Store Automatically', 'unboxing-proof-shield' ); ?></button>
						</form>
					</div>
				<?php else : ?>
					<div class="ups-stats">
						<div class="ups-stat">
							<small><?php esc_html_e( 'Videos received', 'unboxing-proof-shield' ); ?></small>
							<strong><?php echo esc_html( $stats['videoReceived'] ); ?></strong>
							<span><?php esc_html_e( 'Verified proof ready', 'unboxing-proof-shield' ); ?></span>
						</div>
						<div class="ups-stat">
							<small><?php esc_html_e( 'Waiting for video', 'unboxing-proof-shield' ); ?></small>
							<strong><?php echo esc_html( $stats['noVideo'] ); ?></strong>
							<span><?php esc_html_e( 'QR link active', 'unboxing-proof-shield' ); ?></span>
						</div>
						<div class="ups-stat">
							<small><?php esc_html_e( 'Claims flagged', 'unboxing-proof-shield' ); ?></small>
							<strong><?php echo esc_html( $stats['claimFlagged'] ); ?></strong>
							<span><?php esc_html_e( 'No unboxing proof submitted', 'unboxing-proof-shield' ); ?></span>
						</div>
						<div class="ups-stat">
							<small><?php esc_html_e( 'Current plan', 'unboxing-proof-shield' ); ?></small>
							<strong><?php echo esc_html( $conn['plan']['name'] ); ?></strong>
							<span>
								<?php
								$limit = $conn['plan']['monthlyVideoLimit'];
								echo esc_html( null === $limit ? sprintf( '%d videos used (Unlimited)', $conn['store']['monthlyVideosUsed'] ) : sprintf( '%d / %d videos this month', $conn['store']['monthlyVideosUsed'], $limit ) );
								?>
							</span>
						</div>
					</div>

					<div class="ups-card">
						<div class="ups-toolbar">
							<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="ups-filter-form">
								<input type="hidden" name="page" value="unboxing-proof-shield">
								<input type="hidden" name="tab" value="orders">
								<input type="search" name="ups_q" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Search order #, customer, email...', 'unboxing-proof-shield' ); ?>">
								<select name="ups_status">
									<option value=""><?php esc_html_e( 'All statuses', 'unboxing-proof-shield' ); ?></option>
									<option value="Video received" <?php selected( $status, 'Video received' ); ?>><?php esc_html_e( 'Video received', 'unboxing-proof-shield' ); ?></option>
									<option value="No video" <?php selected( $status, 'No video' ); ?>><?php esc_html_e( 'No video', 'unboxing-proof-shield' ); ?></option>
									<option value="Claim flagged" <?php selected( $status, 'Claim flagged' ); ?>><?php esc_html_e( 'Claim flagged', 'unboxing-proof-shield' ); ?></option>
								</select>
								<button type="submit" class="button"><?php esc_html_e( 'Filter', 'unboxing-proof-shield' ); ?></button>
							</form>
							<div class="ups-actions">
								<a class="button" href="<?php echo esc_url( $bulk_url ); ?>" target="_blank"><?php esc_html_e( 'Bulk QR Slips (PDF)', 'unboxing-proof-shield' ); ?></a>
								<a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export CSV', 'unboxing-proof-shield' ); ?></a>
								<button type="button" class="button button-primary" onclick="document.getElementById('ups-new-order-modal').showModal()"><?php esc_html_e( '+ New Order & QR', 'unboxing-proof-shield' ); ?></button>
							</div>
						</div>

						<table class="widefat striped ups-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Order', 'unboxing-proof-shield' ); ?></th>
									<th><?php esc_html_e( 'Customer', 'unboxing-proof-shield' ); ?></th>
									<th><?php esc_html_e( 'Status', 'unboxing-proof-shield' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'unboxing-proof-shield' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php if ( is_wp_error( $orders ) || empty( $orders['orders'] ) ) : ?>
									<tr><td colspan="4"><?php esc_html_e( 'No orders synced yet. Place a WooCommerce order or click "+ New Order & QR".', 'unboxing-proof-shield' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $orders['orders'] as $ord ) : ?>
										<?php
										$cls = 'ups-tag-n';
										if ( 'Video received' === $ord['status'] ) {
											$cls = 'ups-tag-v';
										} elseif ( 'Claim flagged' === $ord['status'] ) {
											$cls = 'ups-tag-f';
										}
										$flag_url   = wp_nonce_url( admin_url( 'admin-post.php?action=ups_shield_flag&order_id=' . rawurlencode( $ord['id'] ) ), 'ups_shield_order_action' );
										$unflag_url = wp_nonce_url( admin_url( 'admin-post.php?action=ups_shield_unflag&order_id=' . rawurlencode( $ord['id'] ) ), 'ups_shield_order_action' );
										$del_url    = wp_nonce_url( admin_url( 'admin-post.php?action=ups_shield_delete_video&order_id=' . rawurlencode( $ord['id'] ) ), 'ups_shield_order_action' );
										?>
										<tr>
											<td>
												<strong>#<?php echo esc_html( $ord['orderNumber'] ); ?></strong>
												<div class="ups-sub"><?php echo esc_html( $ord['orderDate'] . ' • ' . $ord['total'] ); ?></div>
											</td>
											<td>
												<?php echo esc_html( $ord['customerName'] ); ?>
												<div class="ups-sub"><?php echo esc_html( $ord['product'] ); ?></div>
											</td>
											<td><span class="ups-tag <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $ord['status'] ); ?></span></td>
											<td class="ups-row-actions">
												<?php if ( ! empty( $ord['videoUrl'] ) ) : ?>
													<button type="button" class="button button-primary button-small" onclick="upsPlayVideo('<?php echo esc_js( $base_url . $ord['videoUrl'] ); ?>','<?php echo esc_js( $ord['orderNumber'] ); ?>','<?php echo esc_js( $ord['video']['sha256'] ?? '' ); ?>')"><?php esc_html_e( '▶ Watch Video', 'unboxing-proof-shield' ); ?></button>
													<a class="button button-small" href="<?php echo esc_url( $del_url ); ?>" onclick="return confirm('Permanently delete this video (GDPR)?')"><?php esc_html_e( 'Delete Video', 'unboxing-proof-shield' ); ?></a>
												<?php endif; ?>
												<?php if ( 'Claim flagged' === $ord['status'] ) : ?>
													<a class="button button-small" href="<?php echo esc_url( $unflag_url ); ?>"><?php esc_html_e( 'Unflag', 'unboxing-proof-shield' ); ?></a>
												<?php else : ?>
													<a class="button button-small" href="<?php echo esc_url( $flag_url ); ?>"><?php esc_html_e( 'Flag Claim', 'unboxing-proof-shield' ); ?></a>
												<?php endif; ?>
												<a class="button button-small" target="_blank" href="<?php echo esc_url( $base_url . $ord['qrSlipPdfUrl'] ); ?>"><?php esc_html_e( 'A6 QR PDF', 'unboxing-proof-shield' ); ?></a>
												<a class="button button-small" target="_blank" href="<?php echo esc_url( $ord['uploadUrl'] ); ?>"><?php esc_html_e( 'Upload Page ↗', 'unboxing-proof-shield' ); ?></a>
												<?php if ( $can_pdf ) : ?>
													<a class="button button-small" target="_blank" href="<?php echo esc_url( $base_url . $ord['evidencePdfUrl'] ); ?>"><?php esc_html_e( 'Evidence PDF', 'unboxing-proof-shield' ); ?></a>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>

					<dialog id="ups-new-order-modal" class="ups-modal">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'ups_shield_new_order' ); ?>
							<input type="hidden" name="action" value="ups_shield_new_order">
							<h3><?php esc_html_e( 'Create Order & QR Link', 'unboxing-proof-shield' ); ?></h3>
							<p><label><?php esc_html_e( 'Order Number', 'unboxing-proof-shield' ); ?><br><input type="text" name="order_number" class="regular-text" required placeholder="e.g. 10912"></label></p>
							<p><label><?php esc_html_e( 'Customer Name', 'unboxing-proof-shield' ); ?><br><input type="text" name="customer_name" class="regular-text" placeholder="Customer name"></label></p>
							<p><label><?php esc_html_e( 'Customer Email', 'unboxing-proof-shield' ); ?><br><input type="email" name="customer_email" class="regular-text" placeholder="customer@example.com"></label></p>
							<p><label><?php esc_html_e( 'Product', 'unboxing-proof-shield' ); ?><br><input type="text" name="product" class="regular-text" placeholder="Product name"></label></p>
							<p><label><?php esc_html_e( 'Total', 'unboxing-proof-shield' ); ?><br><input type="text" name="total" class="regular-text" value="$0.00"></label></p>
							<div class="ups-modal-foot">
								<button type="button" class="button" onclick="this.closest('dialog').close()"><?php esc_html_e( 'Cancel', 'unboxing-proof-shield' ); ?></button>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Create & Generate QR', 'unboxing-proof-shield' ); ?></button>
							</div>
						</form>
					</dialog>

					<dialog id="ups-video-modal" class="ups-modal">
						<h3 id="ups-video-title"><?php esc_html_e( 'Unboxing Video Proof', 'unboxing-proof-shield' ); ?></h3>
						<video id="ups-video-player" controls playsinline style="width:100%;max-height:360px;background:#000;border-radius:10px"></video>
						<p id="ups-video-hash" class="ups-hash"></p>
						<div class="ups-modal-foot">
							<button type="button" class="button button-primary" onclick="upsCloseVideo()"><?php esc_html_e( 'Close', 'unboxing-proof-shield' ); ?></button>
						</div>
					</dialog>

					<script>
						function upsPlayVideo(url, orderNum, hash) {
							document.getElementById('ups-video-title').textContent = 'Order #' + orderNum + ' — Unboxing Video';
							var v = document.getElementById('ups-video-player');
							v.src = url;
							document.getElementById('ups-video-hash').textContent = hash ? ('SHA-256: ' + hash) : '';
							document.getElementById('ups-video-modal').showModal();
						}
						function upsCloseVideo() {
							var v = document.getElementById('ups-video-player');
							v.pause();
							v.src = '';
							document.getElementById('ups-video-modal').close();
						}
					</script>
				<?php endif; ?>

			<?php elseif ( 'alerts' === $tab ) : ?>
				<div class="ups-card">
					<div class="ups-toolbar">
						<h2 style="margin:0"><?php esc_html_e( 'Alerts & Email Notification Log', 'unboxing-proof-shield' ); ?></h2>
						<?php if ( $is_live ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'ups_shield_read_alerts' ); ?>
								<input type="hidden" name="action" value="ups_shield_read_alerts">
								<button type="submit" class="button"><?php esc_html_e( 'Mark All Read', 'unboxing-proof-shield' ); ?></button>
							</form>
						<?php endif; ?>
					</div>
					<?php if ( ! $is_live || is_wp_error( $alerts ) || empty( $alerts['notifications'] ) ) : ?>
						<p><?php esc_html_e( 'No alerts yet. Video uploads and flagged claims will appear here.', 'unboxing-proof-shield' ); ?></p>
					<?php else : ?>
						<?php foreach ( $alerts['notifications'] as $n ) : ?>
							<div class="ups-alert-item <?php echo empty( $n['read'] ) ? 'is-unread' : ''; ?>">
								<div class="ups-alert-head">
									<strong><?php echo esc_html( $n['subject'] ); ?></strong>
									<span class="ups-sub"><?php echo esc_html( $n['createdAt'] ); ?></span>
								</div>
								<p><?php echo esc_html( $n['body'] ); ?></p>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>

			<?php else : ?>
				<?php if ( ! $is_live ) : ?>
					<?php
					$connect_url_val = ( empty( $s['api_base_url'] ) || false !== strpos( $s['api_base_url'], 'localhost:3080' ) )
						? 'https://unboxing-proof-shield.onrender.com'
						: $s['api_base_url'];
					?>
					<div class="ups-card">
						<h2><?php esc_html_e( 'Quick 1-Click Connection', 'unboxing-proof-shield' ); ?></h2>
						<p><?php esc_html_e( 'Automatically register this WooCommerce site with the central cloud backend and fill your Store API Key in one click.', 'unboxing-proof-shield' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
							<?php wp_nonce_field( 'ups_shield_connect' ); ?>
							<input type="hidden" name="action" value="ups_shield_connect">
							<input type="url" name="api_base_url" value="<?php echo esc_attr( $connect_url_val ); ?>" class="regular-text" required>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Connect Store Automatically', 'unboxing-proof-shield' ); ?></button>
						</form>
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
						<?php submit_button( __( 'Save & Sync Settings', 'unboxing-proof-shield' ) ); ?>
					</form>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
