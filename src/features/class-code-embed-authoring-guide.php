<?php
/**
 * Code_Embed_Authoring_Guide class file
 *
 * @package wp-secure-code-embeds
 */

declare(strict_types=1);

namespace Alley\WP\Secure_Code_Embeds\Features;

use Alley\WP\Types\Feature;

/**
 * Passes the authoring guide for coding agents to the Code Embed Fields
 * block's editor script, which links to it and offers to copy it.
 *
 * The guide's text is passed along with its URL so that it can be copied even
 * when the site, or the way it serves Markdown files, keeps an agent from
 * loading the URL.
 */
final class Code_Embed_Authoring_Guide implements Feature {
	/**
	 * Path to the guide, relative to the plugin's root directory.
	 */
	private const string PATH = 'docs/embed-authoring-guide.md';

	/**
	 * Boot the feature.
	 */
	public function boot(): void {
		add_action( 'enqueue_block_editor_assets', $this->add_editor_settings( ... ) );
	}

	/**
	 * Add the guide before the Code Embed Fields block's editor script.
	 */
	public function add_editor_settings(): void {
		if ( 'secure_code_embed' !== get_current_screen()?->post_type ) {
			return;
		}

		$handle = generate_block_asset_handle( 'wp-secure-code-embeds/code-embed-fields', 'editorScript' );

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}

		// The guide contains HTML tags, which must be encoded to be safe in an inline script.
		wp_add_inline_script(
			$handle,
			sprintf( 'window.wpSecureCodeEmbedsGuide = %s;', wp_json_encode( $this->get_settings(), JSON_HEX_TAG ) ),
			'before',
		);
	}

	/**
	 * Get the guide's URL and text.
	 *
	 * @return array{url: string, content: string}|null Null if the guide can't be read.
	 */
	public function get_settings(): ?array {
		$path = WP_SECURE_CODE_EMBEDS_DIR . '/' . self::PATH;

		if ( ! is_readable( $path ) ) {
			return null;
		}

		$content = file_get_contents( $path ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- Local file.

		if ( ! is_string( $content ) || '' === $content ) {
			return null;
		}

		return [
			'url'     => plugins_url( self::PATH, WP_SECURE_CODE_EMBEDS_DIR . '/wp-secure-code-embeds.php' ),
			'content' => $content,
		];
	}
}
