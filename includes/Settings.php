<?php
/**
 * Admin settings page: API key + API secret. Embed origin is no longer a
 * user-facing setting — it's fixed at the canonical clearph.com host with a
 * PHP-constant escape hatch for dev / staging mirrors.
 *
 * @package ClearPH\Feedback
 */

namespace ClearPH\Feedback;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Registers and renders the Settings → Feedback Tool admin page.
 */
class Settings {

	const OPTION_APIKEY       = 'clearph_feedback_apikey';
	const OPTION_APISECRET    = 'clearph_feedback_apisecret';
	const OPTION_EMBED_ORIGIN = 'clearph_feedback_embed_origin';
	const OPTION_DEV_MODE     = 'clearph_feedback_dev_mode';
	const DEFAULT_EMBED_ORIGIN = 'https://embed.feedback.clearph.com';

	/**
	 * Attach hooks. Called once from plugins_loaded.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Add the settings page under Settings menu.
	 */
	public static function add_admin_menu(): void {
		add_options_page(
			__( 'ClearPH Feedback Tool', 'clearph-feedback' ),
			__( 'Feedback Tool', 'clearph-feedback' ),
			'manage_options',
			'clearph-feedback',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register settings, sections, and fields.
	 */
	public static function register_settings(): void {
		register_setting(
			'clearph_feedback_group',
			self::OPTION_APIKEY,
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_apikey' ),
			)
		);
		register_setting(
			'clearph_feedback_group',
			self::OPTION_APISECRET,
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_apisecret' ),
			)
		);
		register_setting(
			'clearph_feedback_group',
			self::OPTION_DEV_MODE,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_dev_mode' ),
				'default'           => false,
			)
		);
		add_settings_section(
			'clearph_feedback_main',
			__( 'Connection Settings', 'clearph-feedback' ),
			null,
			'clearph-feedback'
		);

		add_settings_field(
			self::OPTION_APIKEY,
			__( 'API Key', 'clearph-feedback' ),
			array( __CLASS__, 'render_apikey_field' ),
			'clearph-feedback',
			'clearph_feedback_main'
		);
		add_settings_field(
			self::OPTION_APISECRET,
			__( 'API Secret', 'clearph-feedback' ),
			array( __CLASS__, 'render_apisecret_field' ),
			'clearph-feedback',
			'clearph_feedback_main'
		);
		add_settings_field(
			self::OPTION_DEV_MODE,
			__( 'Dev mode', 'clearph-feedback' ),
			array( __CLASS__, 'render_dev_mode_field' ),
			'clearph-feedback',
			'clearph_feedback_main'
		);
	}

	/**
	 * Render the full settings page.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'clearph_feedback_group' );
				do_settings_sections( 'clearph-feedback' );
				submit_button();
				?>
			</form>

			<div class="card" style="max-width:40em;padding:1em 1.5em;margin-top:1em;">
				<h2 style="margin-top:.5em;"><?php esc_html_e( 'Who can see the feedback widget', 'clearph-feedback' ); ?></h2>
				<p><?php esc_html_e( 'Once an API Key and Secret are saved above, the feedback script loads on every front-end page. The widget itself only appears for two audiences:', 'clearph-feedback' ); ?></p>
				<ul style="list-style:disc;margin-left:1.5em;">
					<li>
						<strong><?php esc_html_e( 'Logged-in WordPress users', 'clearph-feedback' ); ?></strong>
						&mdash;
						<?php esc_html_e( 'anyone signed into this WordPress site (clients and staff) sees the widget automatically and can leave feedback. No extra steps. This is the normal path for clients.', 'clearph-feedback' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Anyone else (staff testing)', 'clearph-feedback' ); ?></strong>
						&mdash;
						<?php
						printf(
							/* translators: %s: the ?cph_feedback=1 URL parameter, wrapped in a code tag. */
							esc_html__( 'add %s to any page URL once to reveal the widget. It stays on for the rest of that browser tab. To save comments this way you must also be signed into the ClearPH feedback dashboard.', 'clearph-feedback' ),
							'<code>?cph_feedback=1</code>'
						);
						?>
					</li>
				</ul>
				<p class="description"><?php esc_html_e( 'Anonymous visitors who are neither logged in nor using the URL flag see nothing — the script loads but no widget appears and no requests reach the feedback server.', 'clearph-feedback' ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the API key field.
	 */
	public static function render_apikey_field(): void {
		$value = get_option( self::OPTION_APIKEY, '' );
		?>
		<input
			type="text"
			id="<?php echo esc_attr( self::OPTION_APIKEY ); ?>"
			name="<?php echo esc_attr( self::OPTION_APIKEY ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
			placeholder="cph_..."
		/>
		<p class="description"><?php esc_html_e( 'Format: cph_ followed by alphanumeric characters.', 'clearph-feedback' ); ?></p>
		<?php
	}

	/**
	 * Render the API secret field.
	 */
	public static function render_apisecret_field(): void {
		$value = get_option( self::OPTION_APISECRET, '' );
		?>
		<input
			type="password"
			id="<?php echo esc_attr( self::OPTION_APISECRET ); ?>"
			name="<?php echo esc_attr( self::OPTION_APISECRET ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
			placeholder="cphs_..."
		/>
		<p class="description"><?php esc_html_e( 'Format: cphs_ followed by alphanumeric characters.', 'clearph-feedback' ); ?></p>
		<?php
	}

	/**
	 * Render the dev-mode checkbox.
	 */
	public static function render_dev_mode_field(): void {
		$enabled = self::is_dev_mode_enabled();
		?>
		<label>
			<input
				type="checkbox"
				id="<?php echo esc_attr( self::OPTION_DEV_MODE ); ?>"
				name="<?php echo esc_attr( self::OPTION_DEV_MODE ); ?>"
				value="1"
				<?php checked( $enabled ); ?>
			/>
			<?php esc_html_e( 'Show the feedback widget to all visitors (bypasses the logged-out privacy gate).', 'clearph-feedback' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'When enabled, the widget appears for every visitor — no WordPress login or ?cph_feedback=1 needed. This controls visibility only. For logged-out visitors to actually SAVE feedback, also turn on "Allow guest feedback" for this site in the ClearPH dashboard (Site → Settings); otherwise they can see the widget but get a 401 on save. Use for dev, staging, demos, or live guest feedback.', 'clearph-feedback' ); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize the dev-mode checkbox to a strict boolean.
	 *
	 * @param mixed $value Raw input.
	 * @return bool
	 */
	public static function sanitize_dev_mode( $value ): bool {
		return (bool) $value;
	}

	/**
	 * Whether dev mode is currently enabled.
	 */
	public static function is_dev_mode_enabled(): bool {
		return (bool) get_option( self::OPTION_DEV_MODE, false );
	}

	/**
	 * Sanitize and validate the API key.
	 *
	 * @param mixed $value Raw input value.
	 * @return string Sanitized value, or empty string on invalid format.
	 */
	public static function sanitize_apikey( $value ): string {
		$value = sanitize_text_field( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( ! preg_match( '/^cph_[A-Za-z0-9_-]+$/', $value ) ) {
			add_settings_error(
				self::OPTION_APIKEY,
				'clearph_feedback_apikey_invalid',
				__( 'API Key must start with cph_ followed by alphanumeric characters.', 'clearph-feedback' )
			);
			return get_option( self::OPTION_APIKEY, '' );
		}
		return $value;
	}

	/**
	 * Sanitize and validate the API secret.
	 *
	 * @param mixed $value Raw input value.
	 * @return string Sanitized value, or existing value on invalid format.
	 */
	public static function sanitize_apisecret( $value ): string {
		$value = sanitize_text_field( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( ! preg_match( '/^cphs_[A-Za-z0-9_-]+$/', $value ) ) {
			add_settings_error(
				self::OPTION_APISECRET,
				'clearph_feedback_apisecret_invalid',
				__( 'API Secret must start with cphs_ followed by alphanumeric characters.', 'clearph-feedback' )
			);
			return get_option( self::OPTION_APISECRET, '' );
		}
		return $value;
	}

	/**
	 * Resolve the embed origin to load the loader from.
	 *
	 * Resolution order:
	 *   1. CLEARPH_FEEDBACK_EMBED_ORIGIN PHP constant (dev / staging override).
	 *   2. Legacy clearph_feedback_embed_origin option, if a value was saved
	 *      on a prior version. Older installs may have a non-default value;
	 *      respect it so upgrades don't break anyone's pinned staging URL.
	 *   3. DEFAULT_EMBED_ORIGIN — the canonical clearph.com host.
	 */
	public static function get_embed_origin(): string {
		if ( defined( 'CLEARPH_FEEDBACK_EMBED_ORIGIN' ) ) {
			$constant = (string) CLEARPH_FEEDBACK_EMBED_ORIGIN;
			if ( '' !== $constant ) {
				return rtrim( $constant, '/' );
			}
		}
		$legacy = (string) get_option( self::OPTION_EMBED_ORIGIN, '' );
		if ( '' !== $legacy ) {
			return rtrim( $legacy, '/' );
		}
		return self::DEFAULT_EMBED_ORIGIN;
	}

	/**
	 * Retrieve the stored API key.
	 */
	public static function get_apikey(): string {
		return (string) get_option( self::OPTION_APIKEY, '' );
	}

	/**
	 * Retrieve the stored API secret.
	 */
	public static function get_apisecret(): string {
		return (string) get_option( self::OPTION_APISECRET, '' );
	}
}
