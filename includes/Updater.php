<?php
/**
 * Self-hosted update wiring.
 *
 * The plugin source lives in a private monorepo, but updates are served from a
 * small PUBLIC mirror repo (github.com/dbreck/clearph-feedback-plugin) via its
 * GitHub Releases. This lets client WordPress sites receive one-click updates
 * through the normal Plugins screen — no GitHub token, no WordPress.org listing.
 *
 * Each release attaches a clean `clearph-feedback.zip` asset (a folder named
 * `clearph-feedback/` containing the plugin). We tell PUC to prefer that asset
 * over GitHub's auto-generated source zip so the plugin installs to the correct
 * directory without a folder-rename dance.
 */

namespace ClearPH\Feedback;

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Updater {

	/**
	 * Public mirror repo that hosts the plugin's GitHub Releases.
	 */
	const REPO_URL = 'https://github.com/dbreck/clearph-feedback-plugin/';

	/**
	 * WP plugin slug (matches the install directory + main file folder).
	 */
	const SLUG = 'clearph-feedback';

	/**
	 * @param string $plugin_file Absolute path to the main plugin file.
	 */
	public static function register( $plugin_file ) {
		$loader = CLEARPH_FEEDBACK_DIR . 'plugin-update-checker/plugin-update-checker.php';
		if ( ! file_exists( $loader ) ) {
			return;
		}
		require_once $loader;

		$factory = '\\YahnisElsts\\PluginUpdateChecker\\v5\\PucFactory';
		if ( ! class_exists( $factory ) ) {
			return;
		}

		$update_checker = $factory::buildUpdateChecker(
			self::REPO_URL,
			$plugin_file,
			self::SLUG
		);

		// Prefer the attached `clearph-feedback*.zip` release asset over the
		// auto-generated source zip, so the plugin lands in the right folder.
		$api = $update_checker->getVcsApi();
		if ( $api && method_exists( $api, 'enableReleaseAssets' ) ) {
			$api->enableReleaseAssets( '/clearph-feedback.*\.zip/i' );
		}
	}
}
