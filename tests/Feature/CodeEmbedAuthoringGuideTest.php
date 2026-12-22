<?php
/**
 * Secure Code Embeds Tests: Code Embed Authoring Guide
 *
 * @package wp-secure-code-embeds
 */

namespace Alley\WP\Secure_Code_Embeds\Tests\Feature;

use Alley\WP\Secure_Code_Embeds\Features\Code_Embed_Authoring_Guide;
use Alley\WP\Secure_Code_Embeds\Tests\TestCase;

/**
 * Tests for offering the authoring guide in the code embed editor.
 */
class CodeEmbedAuthoringGuideTest extends TestCase {
	/**
	 * Editor script handle of the Code Embed Fields block.
	 */
	private const string HANDLE = 'wp-secure-code-embeds-code-embed-fields-editor-script';

	/**
	 * Register a stand-in for the block's editor script, so that the tests
	 * don't depend on built blocks.
	 */
	protected function setUp(): void {
		parent::setUp();

		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';

		wp_deregister_script( self::HANDLE );
		wp_register_script( self::HANDLE, 'https://example.org/index.js', [], '1.0', true );
	}

	/**
	 * Clean up the screen.
	 */
	protected function tearDown(): void {
		set_current_screen( 'front' );

		parent::tearDown();
	}

	/**
	 * The settings hold the guide's text and a URL to the file.
	 */
	public function test_settings_include_url_and_content(): void {
		$settings = new Code_Embed_Authoring_Guide()->get_settings();

		$this->assertIsArray( $settings );
		$this->assertStringEndsWith( '/docs/embed-authoring-guide.md', $settings['url'] );
		$this->assertStringEqualsFile( WP_SECURE_CODE_EMBEDS_DIR . '/docs/embed-authoring-guide.md', $settings['content'] );
	}

	/**
	 * The guide is only added when editing a code embed, and its HTML can't
	 * end the inline script.
	 */
	public function test_guide_is_added_only_for_code_embeds(): void {
		$feature = new Code_Embed_Authoring_Guide();

		set_current_screen( 'page' );
		$feature->add_editor_settings();
		$this->assertStringNotContainsString( 'wpSecureCodeEmbedsGuide', $this->get_inline_script() );

		set_current_screen( 'secure_code_embed' );
		$feature->add_editor_settings();
		$this->assertStringContainsString( 'wpSecureCodeEmbedsGuide', $this->get_inline_script() );
		$this->assertStringNotContainsString( '<', $this->get_inline_script() );
	}

	/**
	 * Get the inline script added before the block's editor script.
	 */
	private function get_inline_script(): string {
		return implode( "\n", array_filter( (array) wp_scripts()->get_data( self::HANDLE, 'before' ) ) );
	}
}
