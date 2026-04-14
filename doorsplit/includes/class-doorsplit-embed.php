<?php
/**
 * DoorSplit embed widget — [doorsplit_events] shortcode.
 *
 * Renders the official DoorSplit embed.js widget on the frontend so
 * visitors can browse upcoming events and purchase tickets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DoorSplit_Embed {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_shortcode( 'doorsplit_events', array( $this, 'render_shortcode' ) );
	}

	/**
	 * [doorsplit_events] shortcode.
	 *
	 * Attributes:
	 *   org_id   — Show all upcoming events for an organization.
	 *   event_id — Show a single event.
	 *   theme    — "light" (default) or "dark".
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts( array(
			'org_id'   => '',
			'event_id' => '',
			'theme'    => 'light',
		), $atts, 'doorsplit_events' );

		if ( empty( $atts['org_id'] ) && empty( $atts['event_id'] ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p style="color:#b00">' . esc_html__( '[DoorSplit] Please provide an org_id or event_id attribute.', 'doorsplit' ) . '</p>';
			}
			return '';
		}

		$container_id = 'doorsplit-events-' . wp_unique_id();
		$theme        = in_array( $atts['theme'], array( 'light', 'dark' ), true ) ? $atts['theme'] : 'light';

		$data_attrs = sprintf( 'data-doorsplit data-container="%s" data-theme="%s"', esc_attr( $container_id ), esc_attr( $theme ) );

		if ( ! empty( $atts['org_id'] ) ) {
			$data_attrs .= sprintf( ' data-org-id="%s"', esc_attr( $atts['org_id'] ) );
		}

		if ( ! empty( $atts['event_id'] ) ) {
			$data_attrs .= sprintf( ' data-event-id="%s"', esc_attr( $atts['event_id'] ) );
		}

		ob_start();
		?>
		<div id="<?php echo esc_attr( $container_id ); ?>"></div>
		<script src="https://doorsplit.app/embed.js" <?php echo $data_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr calls above ?> async></script>
		<?php
		return ob_get_clean();
	}
}
