<?php
/**
 * The main plugin function
 *
 * @package wp-secure-code-embeds
 */

namespace Alley\WP\Secure_Code_Embeds;

use Alley\WP\Features\Group;

/**
 * Instantiate the plugin.
 */
function main(): void {
	$plugin = new Group(
		new Features\Register_Block_Manifest(),
		new Features\Load_Entries( cache: 'local' !== wp_get_environment_type() ),
		new Features\Authoring_Capability(),
		new Features\Code_Embed_Post_Type(),
		new Features\Code_Embed_Block_Settings(),
		new Features\Code_Embed_Code_Editor(),
		new Features\Code_Embed_Authoring_Guide(),
		new Features\Inject_Head_Content(),
		new Features\Protect_Body_Code(),
	);

	/*
	 * Add additional features here.
	 *
	 * Example:
	 *
	 *   $plugin->include( new Features\My_New_Feature() );
	 *
	 * You can generate a new feature using `npx @alleyinteractive/scaffolder@latest feature`.
	 *
	 * @see https://github.com/alleyinteractive/wp-type-extensions
	 */

	$plugin->boot();
}
