<?php
/**
 * Plugin Name: Secure Code Embeds
 * Plugin URI: https://github.com/alleyinteractive/wp-secure-code-embeds
 * Description: A WordPress plugin to allow authors and editors to securely embed admin-approved code via the block editor
 * Version: 0.1.3
 * Author: Alley
 * Author URI: https://github.com/alleyinteractive/wp-secure-code-embeds
 * Requires at least: 7.0
 * Requires PHP: 8.4
 * Tested up to: 7.1
 *
 * Text Domain: wp-secure-code-embeds
 * Domain Path: /languages/
 *
 * @package wp-secure-code-embeds
 */

namespace Alley\WP\Secure_Code_Embeds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Root directory to this plugin.
 */
define( 'WP_SECURE_CODE_EMBEDS_DIR', __DIR__ );

/*
 * When a parent project installs this plugin with Composer, its autoloader
 * already covers the plugin and its dependencies, resolved against the rest
 * of the project. If the plugin also has a vendor directory of its own (for
 * example, a development checkout), loading it as well would register a second
 * copy of each dependency, possibly at a version that conflicts with the
 * project's.
 *
 * The project's autoloader must be registered before plugins load (for
 * example, from wp-config.php). This check can't see an autoloader loaded
 * later, such as from a theme, and release builds have no vendor directory to
 * fall back on.
 */
$wp_secure_code_embeds_installed_by_parent = false;

if ( class_exists( \Composer\InstalledVersions::class ) ) {
	foreach ( \Composer\InstalledVersions::getAllRawData() as $wp_secure_code_embeds_installed ) {
		if (
			'alleyinteractive/wp-secure-code-embeds' !== $wp_secure_code_embeds_installed['root']['name']
			&& isset( $wp_secure_code_embeds_installed['versions']['alleyinteractive/wp-secure-code-embeds'] )
		) {
			$wp_secure_code_embeds_installed_by_parent = true;
			break;
		}
	}

	unset( $wp_secure_code_embeds_installed );
}

// Check if Composer is installed (remove if Composer is not required for your plugin).
if ( $wp_secure_code_embeds_installed_by_parent ) {
	// The parent project's autoloader is already loaded.
	unset( $wp_secure_code_embeds_installed_by_parent );
} elseif ( ! file_exists( __DIR__ . '/vendor/wordpress-autoload.php' ) ) {
	// Will also check for the presence of an already loaded Composer autoloader
	// to see if the Composer dependencies have been installed in a parent
	// folder. This is useful for when the plugin is loaded as a Composer
	// dependency in a larger project.
	if ( ! class_exists( \Composer\InstalledVersions::class ) ) {
		\add_action(
			'admin_notices',
			function () {
				?>
				<div class="notice notice-error">
					<p><?php esc_html_e( 'wp-secure-code-embeds cannot load because its Composer dependencies are not installed. Install the plugin with Composer, or run `composer install --no-dev` in the plugin directory.', 'wp-secure-code-embeds' ); ?></p>
				</div>
				<?php
			}
		);

		return;
	}
} else {
	// Load Composer dependencies.
	require_once __DIR__ . '/vendor/wordpress-autoload.php';
}

// Load the plugin's main files.
require_once __DIR__ . '/src/assets.php';
require_once __DIR__ . '/src/functions.php';
require_once __DIR__ . '/src/main.php';

main();
