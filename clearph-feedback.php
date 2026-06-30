<?php
/**
 * Plugin Name:       ClearPH Feedback
 * Plugin URI:        https://feedback.clearph.com
 * Update URI:        https://github.com/dbreck/clearph-feedback-plugin
 * Description:       ClearPH Design feedback tool — embed loader + WP-bridged identity. MVP stub.
 * Version:           0.4.1
 * Author:            ClearPH Design
 * Author URI:        https://clearph.com
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       clearph-feedback
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'CLEARPH_FEEDBACK_VERSION', '0.4.1' );
define( 'CLEARPH_FEEDBACK_DIR', plugin_dir_path( __FILE__ ) );

require_once CLEARPH_FEEDBACK_DIR . 'includes/Settings.php';
require_once CLEARPH_FEEDBACK_DIR . 'includes/Embed.php';
require_once CLEARPH_FEEDBACK_DIR . 'includes/Updater.php';

// Self-hosted update check runs on every admin load (PUC caches internally).
ClearPH\Feedback\Updater::register( __FILE__ );

add_action(
	'plugins_loaded',
	function () {
		ClearPH\Feedback\Settings::register();
		ClearPH\Feedback\Embed::register();
	}
);
