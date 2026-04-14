<?php
/**
 * DoorSplit admin panel — settings, organization & event management.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DoorSplit_Admin {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_doorsplit_save_token', array( $this, 'ajax_save_token' ) );
		add_action( 'wp_ajax_doorsplit_disconnect', array( $this, 'ajax_disconnect' ) );
		add_action( 'wp_ajax_doorsplit_api', array( $this, 'ajax_api_proxy' ) );
	}

	/* ------------------------------------------------------------------
	 * Admin menu
	 * ----------------------------------------------------------------*/

	public function register_menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M6 5v14"/><path d="M18 5v14"/><circle cx="12" cy="10" r="1"/><circle cx="12" cy="14" r="1"/></svg>'
		);

		add_menu_page(
			__( 'DoorSplit', 'doorsplit' ),
			__( 'DoorSplit', 'doorsplit' ),
			'manage_options',
			'doorsplit',
			array( $this, 'render_page' ),
			$icon,
			26
		);
	}

	/* ------------------------------------------------------------------
	 * Assets
	 * ----------------------------------------------------------------*/

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_doorsplit' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'doorsplit-admin',
			DOORSPLIT_PLUGIN_URL . 'admin/css/doorsplit-admin.css',
			array(),
			DOORSPLIT_VERSION
		);

		wp_enqueue_script(
			'doorsplit-admin',
			DOORSPLIT_PLUGIN_URL . 'admin/js/doorsplit-admin.js',
			array( 'jquery' ),
			DOORSPLIT_VERSION,
			true
		);

		wp_localize_script( 'doorsplit-admin', 'doorsplitAdmin', array(
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( 'doorsplit_nonce' ),
			'isAuthenticated' => DoorSplit_API::is_authenticated(),
			'apiBase'         => DOORSPLIT_API_BASE,
			'pluginUrl'       => DOORSPLIT_PLUGIN_URL,
		) );
	}

	/* ------------------------------------------------------------------
	 * AJAX handlers
	 * ----------------------------------------------------------------*/

	public function ajax_save_token() {
		check_ajax_referer( 'doorsplit_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if ( empty( $token ) ) {
			wp_send_json_error( 'Token is required.' );
		}

		DoorSplit_API::save_token( $token );
		wp_send_json_success( array( 'message' => 'Connected successfully.' ) );
	}

	public function ajax_disconnect() {
		check_ajax_referer( 'doorsplit_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		DoorSplit_API::clear_token();
		wp_send_json_success( array( 'message' => 'Disconnected.' ) );
	}

	/**
	 * Generic AJAX proxy that forwards calls to the DoorSplit API.
	 * Keeps the JWT server-side so it never leaks to the browser.
	 */
	public function ajax_api_proxy() {
		check_ajax_referer( 'doorsplit_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$method = isset( $_POST['method'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['method'] ) ) ) : 'GET';
		$path   = isset( $_POST['path'] )   ? sanitize_text_field( wp_unslash( $_POST['path'] ) )   : '';

		if ( empty( $path ) || strpos( $path, '/' ) !== 0 ) {
			wp_send_json_error( 'Invalid path.' );
		}

		$body = null;
		if ( ! empty( $_POST['body'] ) ) {
			$body = json_decode( wp_unslash( $_POST['body'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}

		$result = DoorSplit_API::request( $method, $path, $body );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		wp_send_json_success( $result );
	}

	/* ------------------------------------------------------------------
	 * Page renderer
	 * ----------------------------------------------------------------*/

	public function render_page() {
		$is_auth = DoorSplit_API::is_authenticated();
		?>
		<div class="wrap doorsplit-wrap">
			<div class="doorsplit-header">
				<img src="<?php echo esc_url( DOORSPLIT_PLUGIN_URL . 'assets/icon-ticket.png' ); ?>" alt="" class="doorsplit-header__icon" />
				<h1><?php esc_html_e( 'DoorSplit', 'doorsplit' ); ?></h1>
			</div>

			<?php if ( ! $is_auth ) : ?>
				<!-- ── Login ────────────────────────────────────────── -->
				<div class="doorsplit-card" id="doorsplit-login-card">
					<h2><?php esc_html_e( 'Connect Your DoorSplit Account', 'doorsplit' ); ?></h2>
					<p><?php esc_html_e( 'Sign in with your DoorSplit account to manage organizations and events.', 'doorsplit' ); ?></p>
					<div id="doorsplit-login-container"></div>
					<div id="doorsplit-login-status" class="hidden"></div>
				</div>
				<script src="https://doorsplit.auth.engageplus.id/public/pkce.js"></script>
				<script>
				(function() {
					EngagePlus.init({
						redirectUri: <?php echo wp_json_encode( admin_url( 'admin.php?page=doorsplit' ) ); ?>,
						autoShow: false,
						onSuccess: function(payload) {
							var tokens = payload.tokens || payload;
							var token  = tokens.access_token || tokens.accessToken || '';
							if (!token) {
								document.getElementById('doorsplit-login-status').textContent = 'Login succeeded but no access token received.';
								document.getElementById('doorsplit-login-status').classList.remove('hidden');
								return;
							}
							jQuery.post(doorsplitAdmin.ajaxUrl, {
								action: 'doorsplit_save_token',
								nonce:  doorsplitAdmin.nonce,
								token:  token,
							}, function() { location.reload(); });
						},
						onError: function(err) {
							document.getElementById('doorsplit-login-status').textContent = 'Login failed: ' + (err.message || err);
							document.getElementById('doorsplit-login-status').classList.remove('hidden');
						}
					});
					EngagePlus.show('#doorsplit-login-container');
				})();
				</script>
			<?php else : ?>
				<!-- ── Tabs ─────────────────────────────────────────── -->
				<nav class="doorsplit-tabs" role="tablist">
					<button class="doorsplit-tab active" data-tab="organizations" role="tab" aria-selected="true">
						<?php esc_html_e( 'Organizations', 'doorsplit' ); ?>
					</button>
					<button class="doorsplit-tab" data-tab="events" role="tab" aria-selected="false">
						<?php esc_html_e( 'Events', 'doorsplit' ); ?>
					</button>
					<button class="doorsplit-tab" data-tab="embed" role="tab" aria-selected="false">
						<?php esc_html_e( 'Embed Widget', 'doorsplit' ); ?>
					</button>
					<button class="doorsplit-tab" data-tab="account" role="tab" aria-selected="false">
						<?php esc_html_e( 'Account', 'doorsplit' ); ?>
					</button>
				</nav>

				<!-- Organizations -->
				<div class="doorsplit-panel active" id="doorsplit-panel-organizations" role="tabpanel">
					<div class="doorsplit-card">
						<div class="doorsplit-card__header">
							<h2><?php esc_html_e( 'Your Organizations', 'doorsplit' ); ?></h2>
							<button class="button button-primary" id="doorsplit-org-create-btn">
								<?php esc_html_e( '+ New Organization', 'doorsplit' ); ?>
							</button>
						</div>
						<div id="doorsplit-org-list" class="doorsplit-list"></div>
					</div>

					<!-- Create/Edit Org Form -->
					<div class="doorsplit-card hidden" id="doorsplit-org-form-card">
						<h2 id="doorsplit-org-form-title"><?php esc_html_e( 'New Organization', 'doorsplit' ); ?></h2>
						<form id="doorsplit-org-form" class="doorsplit-form">
							<input type="hidden" name="org_id" />
							<div class="doorsplit-field">
								<label for="org-name"><?php esc_html_e( 'Name', 'doorsplit' ); ?></label>
								<input type="text" id="org-name" name="name" required />
							</div>
							<div class="doorsplit-field">
								<label for="org-type"><?php esc_html_e( 'Type', 'doorsplit' ); ?></label>
								<select id="org-type" name="type" required>
									<option value="band"><?php esc_html_e( 'Band', 'doorsplit' ); ?></option>
									<option value="venue"><?php esc_html_e( 'Venue', 'doorsplit' ); ?></option>
									<option value="promoter"><?php esc_html_e( 'Promoter', 'doorsplit' ); ?></option>
									<option value="company"><?php esc_html_e( 'Company', 'doorsplit' ); ?></option>
									<option value="other"><?php esc_html_e( 'Other', 'doorsplit' ); ?></option>
								</select>
							</div>
							<div class="doorsplit-field">
								<label for="org-description"><?php esc_html_e( 'Description', 'doorsplit' ); ?></label>
								<textarea id="org-description" name="description" rows="3"></textarea>
							</div>
							<div class="doorsplit-field">
								<label for="org-website"><?php esc_html_e( 'Website', 'doorsplit' ); ?></label>
								<input type="url" id="org-website" name="website" />
							</div>
							<div class="doorsplit-form__actions">
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'doorsplit' ); ?></button>
								<button type="button" class="button" id="doorsplit-org-cancel"><?php esc_html_e( 'Cancel', 'doorsplit' ); ?></button>
							</div>
						</form>
					</div>
				</div>

				<!-- Events -->
				<div class="doorsplit-panel" id="doorsplit-panel-events" role="tabpanel">
					<div class="doorsplit-card">
						<div class="doorsplit-card__header">
							<h2><?php esc_html_e( 'Events', 'doorsplit' ); ?></h2>
							<div class="doorsplit-card__header-actions">
								<select id="doorsplit-event-org-filter">
									<option value=""><?php esc_html_e( 'All organizations', 'doorsplit' ); ?></option>
								</select>
								<button class="button button-primary" id="doorsplit-event-create-btn">
									<?php esc_html_e( '+ New Event', 'doorsplit' ); ?>
								</button>
							</div>
						</div>
						<div id="doorsplit-event-list" class="doorsplit-list"></div>
					</div>

					<!-- Create/Edit Event Form -->
					<div class="doorsplit-card hidden" id="doorsplit-event-form-card">
						<h2 id="doorsplit-event-form-title"><?php esc_html_e( 'New Event', 'doorsplit' ); ?></h2>
						<form id="doorsplit-event-form" class="doorsplit-form">
							<input type="hidden" name="event_id" />
							<div class="doorsplit-field">
								<label for="event-org"><?php esc_html_e( 'Organization', 'doorsplit' ); ?></label>
								<select id="event-org" name="org_id" required></select>
							</div>
							<div class="doorsplit-row">
								<div class="doorsplit-field doorsplit-field--grow">
									<label for="event-name"><?php esc_html_e( 'Event Name', 'doorsplit' ); ?></label>
									<input type="text" id="event-name" name="name" required />
								</div>
								<div class="doorsplit-field">
									<label for="event-status"><?php esc_html_e( 'Status', 'doorsplit' ); ?></label>
									<select id="event-status" name="status">
										<option value="draft"><?php esc_html_e( 'Draft', 'doorsplit' ); ?></option>
										<option value="published"><?php esc_html_e( 'Published', 'doorsplit' ); ?></option>
										<option value="cancelled"><?php esc_html_e( 'Cancelled', 'doorsplit' ); ?></option>
										<option value="completed"><?php esc_html_e( 'Completed', 'doorsplit' ); ?></option>
									</select>
								</div>
							</div>
							<div class="doorsplit-field">
								<label for="event-description"><?php esc_html_e( 'Description', 'doorsplit' ); ?></label>
								<textarea id="event-description" name="description" rows="3"></textarea>
							</div>
							<div class="doorsplit-row">
								<div class="doorsplit-field">
									<label for="event-venue"><?php esc_html_e( 'Venue', 'doorsplit' ); ?></label>
									<input type="text" id="event-venue" name="venue" required />
								</div>
								<div class="doorsplit-field">
									<label for="event-venue-address"><?php esc_html_e( 'Venue Address', 'doorsplit' ); ?></label>
									<input type="text" id="event-venue-address" name="venue_address" />
								</div>
							</div>
							<div class="doorsplit-row">
								<div class="doorsplit-field">
									<label for="event-date"><?php esc_html_e( 'Event Date', 'doorsplit' ); ?></label>
									<input type="datetime-local" id="event-date" name="event_date" required />
								</div>
								<div class="doorsplit-field">
									<label for="event-door-time"><?php esc_html_e( 'Door Time', 'doorsplit' ); ?></label>
									<input type="time" id="event-door-time" name="door_time" />
								</div>
								<div class="doorsplit-field">
									<label for="event-start-time"><?php esc_html_e( 'Start Time', 'doorsplit' ); ?></label>
									<input type="time" id="event-start-time" name="start_time" />
								</div>
								<div class="doorsplit-field">
									<label for="event-end-time"><?php esc_html_e( 'End Time', 'doorsplit' ); ?></label>
									<input type="time" id="event-end-time" name="end_time" />
								</div>
							</div>
							<div class="doorsplit-row">
								<div class="doorsplit-field">
									<label for="event-price"><?php esc_html_e( 'Price ($)', 'doorsplit' ); ?></label>
									<input type="number" id="event-price" name="price" step="0.01" min="0" required />
								</div>
								<div class="doorsplit-field">
									<label for="event-capacity"><?php esc_html_e( 'Capacity', 'doorsplit' ); ?></label>
									<input type="number" id="event-capacity" name="capacity" min="1" />
								</div>
								<div class="doorsplit-field">
									<label for="event-currency"><?php esc_html_e( 'Currency', 'doorsplit' ); ?></label>
									<input type="text" id="event-currency" name="currency" value="USD" maxlength="3" />
								</div>
							</div>

							<details class="doorsplit-details">
								<summary><?php esc_html_e( 'Pricing Tiers (optional)', 'doorsplit' ); ?></summary>
								<div class="doorsplit-row">
									<div class="doorsplit-field">
										<label for="event-tier1-price"><?php esc_html_e( 'Tier 1 Price', 'doorsplit' ); ?></label>
										<input type="number" id="event-tier1-price" name="tier1_price" step="0.01" min="0" />
									</div>
									<div class="doorsplit-field">
										<label for="event-tier1-end"><?php esc_html_e( 'Tier 1 End Date', 'doorsplit' ); ?></label>
										<input type="datetime-local" id="event-tier1-end" name="tier1_end_date" />
									</div>
								</div>
								<div class="doorsplit-row">
									<div class="doorsplit-field">
										<label for="event-tier2-price"><?php esc_html_e( 'Tier 2 Price', 'doorsplit' ); ?></label>
										<input type="number" id="event-tier2-price" name="tier2_price" step="0.01" min="0" />
									</div>
									<div class="doorsplit-field">
										<label for="event-tier2-end"><?php esc_html_e( 'Tier 2 End Date', 'doorsplit' ); ?></label>
										<input type="datetime-local" id="event-tier2-end" name="tier2_end_date" />
									</div>
								</div>
							</details>

							<div class="doorsplit-form__actions">
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'doorsplit' ); ?></button>
								<button type="button" class="button" id="doorsplit-event-cancel"><?php esc_html_e( 'Cancel', 'doorsplit' ); ?></button>
							</div>
						</form>
					</div>
				</div>

				<!-- Embed Widget -->
				<div class="doorsplit-panel" id="doorsplit-panel-embed" role="tabpanel">
					<div class="doorsplit-card">
						<h2><?php esc_html_e( 'Embed Events on Your Site', 'doorsplit' ); ?></h2>
						<p><?php esc_html_e( 'Use the shortcode below to display upcoming DoorSplit events on any page or post. Each event card includes a link for visitors to purchase tickets.', 'doorsplit' ); ?></p>

						<h3><?php esc_html_e( 'Show All Events for an Organization', 'doorsplit' ); ?></h3>
						<div class="doorsplit-code-group">
							<label for="embed-org-select"><?php esc_html_e( 'Select organization:', 'doorsplit' ); ?></label>
							<select id="embed-org-select"></select>
							<code id="embed-org-shortcode" class="doorsplit-code">[doorsplit_events org_id=""]</code>
							<button type="button" class="button doorsplit-copy-btn" data-target="embed-org-shortcode"><?php esc_html_e( 'Copy', 'doorsplit' ); ?></button>
						</div>

						<h3><?php esc_html_e( 'Show a Single Event', 'doorsplit' ); ?></h3>
						<div class="doorsplit-code-group">
							<label for="embed-event-select"><?php esc_html_e( 'Select event:', 'doorsplit' ); ?></label>
							<select id="embed-event-select"></select>
							<code id="embed-event-shortcode" class="doorsplit-code">[doorsplit_events event_id=""]</code>
							<button type="button" class="button doorsplit-copy-btn" data-target="embed-event-shortcode"><?php esc_html_e( 'Copy', 'doorsplit' ); ?></button>
						</div>

						<h3><?php esc_html_e( 'Shortcode Options', 'doorsplit' ); ?></h3>
						<table class="widefat striped">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Attribute', 'doorsplit' ); ?></th>
									<th><?php esc_html_e( 'Description', 'doorsplit' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<tr><td><code>org_id</code></td><td><?php esc_html_e( 'Show all upcoming events for this organization.', 'doorsplit' ); ?></td></tr>
								<tr><td><code>event_id</code></td><td><?php esc_html_e( 'Show a single event.', 'doorsplit' ); ?></td></tr>
								<tr><td><code>theme</code></td><td><?php esc_html_e( '"light" (default) or "dark".', 'doorsplit' ); ?></td></tr>
							</tbody>
						</table>
					</div>
				</div>

				<!-- Account -->
				<div class="doorsplit-panel" id="doorsplit-panel-account" role="tabpanel">
					<div class="doorsplit-card">
						<h2><?php esc_html_e( 'Connected Account', 'doorsplit' ); ?></h2>
						<div id="doorsplit-account-info">
							<p class="doorsplit-loading"><?php esc_html_e( 'Loading account info…', 'doorsplit' ); ?></p>
						</div>
						<br />
						<button class="button button-secondary" id="doorsplit-disconnect-btn">
							<?php esc_html_e( 'Disconnect', 'doorsplit' ); ?>
						</button>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
