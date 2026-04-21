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
	 *   org_id           — Show all upcoming events for an organization (UUID).
	 *   org_slug         — Show all upcoming events for an organization (slug).
	 *   event_id         — Show a single event.
	 *   layout           — "card" (default), "list", or "compact".
	 *   theme            — "light" (default) or "dark".
	 *   accent_color     — CSS color for buttons and accents.
	 *   bg_color         — Custom background color.
	 *   text_color       — Custom text color.
	 *   show_poster      — Show event poster images ("true" default).
	 *   show_description — Show event description ("true" default).
	 *   max_events       — Maximum events to display (default 50).
	 *   checkout         — "popup" (default) or "redirect".
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts( array(
			'org_id'           => '',
			'org_slug'         => '',
			'event_id'         => '',
			'layout'           => '',
			'theme'            => '',
			'accent_color'     => '',
			'bg_color'         => '',
			'text_color'       => '',
			'show_poster'      => '',
			'show_description' => '',
			'max_events'       => '',
			'checkout'         => '',
		), $atts, 'doorsplit_events' );

		if ( empty( $atts['org_id'] ) && empty( $atts['org_slug'] ) && empty( $atts['event_id'] ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p style="color:#b00">' . esc_html__( '[DoorSplit] Please provide an org_id, org_slug, or event_id attribute.', 'doorsplit' ) . '</p>';
			}
			return '';
		}

		$container_id = 'doorsplit-events-' . wp_unique_id();

		$data_attrs = array(
			'data-container' => $container_id,
		);

		if ( ! empty( $atts['org_slug'] ) ) {
			$data_attrs['data-org-slug'] = $atts['org_slug'];
		}
		if ( ! empty( $atts['org_id'] ) ) {
			$data_attrs['data-org-id'] = $atts['org_id'];
		}
		if ( ! empty( $atts['event_id'] ) ) {
			$data_attrs['data-event-id'] = $atts['event_id'];
		}

		$valid_layouts = array( 'card', 'list', 'compact' );
		if ( ! empty( $atts['layout'] ) && in_array( $atts['layout'], $valid_layouts, true ) ) {
			$data_attrs['data-layout'] = $atts['layout'];
		}

		$valid_themes = array( 'light', 'dark' );
		if ( ! empty( $atts['theme'] ) && in_array( $atts['theme'], $valid_themes, true ) ) {
			$data_attrs['data-theme'] = $atts['theme'];
		}

		if ( ! empty( $atts['accent_color'] ) ) {
			$data_attrs['data-accent-color'] = $atts['accent_color'];
		}
		if ( ! empty( $atts['bg_color'] ) ) {
			$data_attrs['data-bg-color'] = $atts['bg_color'];
		}
		if ( ! empty( $atts['text_color'] ) ) {
			$data_attrs['data-text-color'] = $atts['text_color'];
		}

		if ( $atts['show_poster'] !== '' ) {
			$data_attrs['data-show-poster'] = $atts['show_poster'];
		}
		if ( $atts['show_description'] !== '' ) {
			$data_attrs['data-show-description'] = $atts['show_description'];
		}

		if ( ! empty( $atts['max_events'] ) ) {
			$data_attrs['data-max-events'] = intval( $atts['max_events'] );
		}

		$valid_checkout = array( 'popup', 'redirect' );
		if ( ! empty( $atts['checkout'] ) && in_array( $atts['checkout'], $valid_checkout, true ) ) {
			$data_attrs['data-checkout'] = $atts['checkout'];
		}

		$attr_string = '';
		foreach ( $data_attrs as $key => $value ) {
			$attr_string .= sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( $value ) );
		}

		ob_start();
		?>
		<div id="<?php echo esc_attr( $container_id ); ?>"></div>
		<script src="<?php echo esc_url( DOORSPLIT_API_BASE . '/widget/v1/embed.js' ); ?>"<?php echo $attr_string; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr calls above ?> async></script>
		<?php
		return ob_get_clean();
	}
}
