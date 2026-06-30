<?php
/**
 * Front-end embed loader injection.
 *
 * Hooks into wp_footer to inject the embed script tags. If the current
 * WP user is logged in, builds and HMAC-signs an identity token first.
 *
 * @package ClearPH\Feedback
 */

namespace ClearPH\Feedback;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Injects the ClearPH feedback embed loader on every front-end page.
 */
class Embed {

	/**
	 * Attach hooks. Called once from plugins_loaded.
	 */
	public static function register(): void {
		add_action( 'wp_footer', array( __CLASS__, 'inject_embed' ) );
	}

	/**
	 * Output the embed script tags into wp_footer.
	 *
	 * Bails silently if no API key/secret is configured, or if the current
	 * context is an admin page, builder preview, or customizer.
	 */
	public static function inject_embed(): void {
		if ( self::should_bail() ) {
			return;
		}

		$api_key    = Settings::get_apikey();
		$api_secret = Settings::get_apisecret();
		$embed_origin = Settings::get_embed_origin();

		if ( '' === $api_key || '' === $api_secret ) {
			return;
		}

		if ( is_user_logged_in() ) {
			$token = self::build_token( $api_key, $api_secret );
			if ( null !== $token ) {
				echo '<script>window.CLEARPH_FEEDBACK_TOKEN=' . wp_json_encode( $token ) . ';</script>' . "\n";
			}
		}

		if ( Settings::is_dev_mode_enabled() ) {
			echo '<script>window.CLEARPH_FEEDBACK_DEV_MODE=true;</script>' . "\n";
		}

		// Version-bust the loader URL with the plugin version so a plugin update
		// flushes the browser-cached embed.js (its URL has no content hash).
		echo '<script src="' . esc_url( $embed_origin . '/embed.js' ) . '?v=' . rawurlencode( CLEARPH_FEEDBACK_VERSION ) . '&apikey=' . esc_attr( $api_key ) . '" async></script>' . "\n";
	}

	/**
	 * Determine whether the embed should be suppressed in the current context.
	 *
	 * @return bool True if the embed should NOT be injected.
	 */
	private static function should_bail(): bool {
		if ( is_admin() ) {
			return true;
		}
		if ( is_customize_preview() ) {
			return true;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['et_fb'] ) ) {
			return true;
		}
		if ( ! empty( $_GET['vc_editable'] ) ) {
			return true;
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return true;
		}
		return false;
	}

	/**
	 * Build and sign a WP-bridge identity token for the current user.
	 *
	 * Token wire format (base64url):
	 *   JSON({ p: <raw payload JSON string>, s: hex(HMAC-SHA256(p, secret)) })
	 *
	 * The Node side HMACs the raw `p` string directly — do not change key
	 * order or whitespace, as wp_json_encode preserves array insertion order.
	 *
	 * @param string $api_key    Site API key.
	 * @param string $api_secret Site API secret.
	 * @return string|null Base64url-encoded token, or null on failure.
	 */
	public static function build_token( string $api_key, string $api_secret ): ?string {
		$current_user = wp_get_current_user();
		if ( 0 === $current_user->ID ) {
			return null;
		}

		$payload_obj = array(
			'apikey'       => $api_key,
			'email'        => $current_user->user_email,
			'display_name' => $current_user->display_name,
			'wp_user_id'   => (string) $current_user->ID,
			'ts'           => time(),
			'nonce'        => wp_generate_uuid4(),
		);

		$p_string  = wp_json_encode( $payload_obj );
		$signature = hash_hmac( 'sha256', $p_string, $api_secret );

		$envelope = wp_json_encode(
			array(
				'p' => $p_string,
				's' => $signature,
			)
		);

		// base64url: replace + with -, / with _, strip trailing =
		return rtrim( strtr( base64_encode( $envelope ), '+/', '-_' ), '=' );
	}
}
