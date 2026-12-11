<?php
/**
 * Secure Code Embeds Tests: Code Embed Output
 *
 * @package wp-secure-code-embeds
 */

namespace Alley\WP\Secure_Code_Embeds\Tests\Feature;

use Alley\WP\Secure_Code_Embeds\Features\Code_Embed_Block_Settings;
use Alley\WP\Secure_Code_Embeds\Features\Inject_Head_Content;
use Alley\WP\Secure_Code_Embeds\Tests\TestCase;
use WP_Block;
use WP_Block_Type_Registry;

/**
 * Tests for the picker block and head injection on the front end.
 */
class CodeEmbedOutputTest extends TestCase {
	/**
	 * Body code that wptexturize() alters when it is not protected.
	 */
	protected const COMPARISON_SCRIPT = "<script>var a = 1, b = 2, c = true; if (a < b && c) { console.log('a \"quoted\" -- string...'); }</script>";

	/**
	 * Create a code embed entry.
	 *
	 * @param string $name   Unique name used in the head and body code.
	 * @param string $status Post status.
	 */
	protected function create_embed( string $name, string $status = 'publish' ): int {
		return static::factory()->post->create(
			[
				'post_type'   => 'secure_code_embed',
				'post_status' => $status,
				'post_title'  => $name,
				'meta_input'  => [
					'secure_code_embed_head' => "<style id=\"{$name}-head\">.{$name}{color:red}</style>",
					'secure_code_embed_body' => "<div class=\"{$name}\"><script>var {$name} = 1 && 2;</script></div>",
				],
			]
		);
	}

	/**
	 * Get the markup for a picker block.
	 *
	 * @param int $embed_id Entry ID.
	 */
	protected function picker( int $embed_id ): string {
		return sprintf( '<!-- wp:wp-secure-code-embeds/code-embed {"ref":%d} /-->', $embed_id );
	}

	/**
	 * Render a picker block with the given block context.
	 *
	 * @param int                  $embed_id Entry ID.
	 * @param array<string, mixed> $context  Block context.
	 */
	protected function render_picker( int $embed_id, array $context ): string {
		$this->skip_unless_blocks_are_built();

		return new WP_Block( parse_blocks( $this->picker( $embed_id ) )[0], $context )->render();
	}

	/**
	 * Skip a test when the blocks have not been built and registered.
	 */
	protected function skip_unless_blocks_are_built(): void {
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'wp-secure-code-embeds/code-embed' ) ) {
			$this->markTestSkipped( 'Blocks are not built. Run `npm run build` first.' );
		}
	}

	/**
	 * Request a page and return its HTML as it would be sent to the browser.
	 *
	 * Mantle discards the template enhancement output buffer without
	 * filtering it, so apply the filter core applies when it flushes that
	 * buffer at the end of a real request.
	 *
	 * @param int $post_id Post ID.
	 */
	protected function request_page( int $post_id ): string {
		$html = (string) $this->get( get_permalink( $post_id ) )->assertOk()->get_content();

		return (string) apply_filters( 'wp_template_enhancement_output_buffer', $html, $html ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * Print the head content for a post, as if it were the current page.
	 *
	 * @param int $post_id Post ID.
	 */
	protected function head_for( int $post_id ): string {
		$this->go_to( get_permalink( $post_id ) );

		ob_start();
		new Inject_Head_Content()->print_head_content();

		return (string) ob_get_clean();
	}

	public function test_head_content_is_output_for_each_entry_once(): void {
		$first  = $this->create_embed( 'first' );
		$second = $this->create_embed( 'second' );
		$page   = static::factory()->page->create(
			[
				'post_content' => '<!-- wp:paragraph --><p>Intro</p><!-- /wp:paragraph -->'
					. $this->picker( $first )
					. $this->picker( $second )
					. $this->picker( $first ),
			]
		);

		$head = $this->head_for( $page );

		$this->assertSame( 1, substr_count( $head, 'id="first-head"' ) );
		$this->assertSame( 1, substr_count( $head, 'id="second-head"' ) );
		$this->assertLessThan( strpos( $head, 'second-head' ), strpos( $head, 'first-head' ) );
	}

	public function test_head_content_includes_nested_blocks_and_synced_patterns(): void {
		$in_group   = $this->create_embed( 'ingroup' );
		$in_column  = $this->create_embed( 'incolumn' );
		$in_pattern = $this->create_embed( 'inpattern' );

		$pattern = static::factory()->post->create(
			[
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:group --><div class="wp-block-group">' . $this->picker( $in_pattern ) . '</div><!-- /wp:group -->',
			]
		);

		// A pattern that references itself must not loop forever.
		$looping_pattern = static::factory()->post->create(
			[
				'post_type'   => 'wp_block',
				'post_status' => 'publish',
			]
		);
		wp_update_post(
			[
				'ID'           => $looping_pattern,
				'post_content' => sprintf( '<!-- wp:block {"ref":%d} /-->', $looping_pattern ),
			]
		);

		$page = static::factory()->page->create(
			[
				'post_content' => '<!-- wp:group --><div class="wp-block-group">' . $this->picker( $in_group ) . '</div><!-- /wp:group -->'
					. '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'
					. $this->picker( $in_column )
					. '</div><!-- /wp:column --></div><!-- /wp:columns -->'
					. sprintf( '<!-- wp:block {"ref":%d} /-->', $pattern )
					. sprintf( '<!-- wp:block {"ref":%d} /-->', $looping_pattern ),
			]
		);

		$head = $this->head_for( $page );

		$this->assertStringContainsString( 'id="ingroup-head"', $head );
		$this->assertStringContainsString( 'id="incolumn-head"', $head );
		$this->assertStringContainsString( 'id="inpattern-head"', $head );
	}

	/**
	 * Head content is not output for unpublished or deleted entries.
	 *
	 * @param string $status Entry status.
	 */
	#[\PHPUnit\Framework\Attributes\DataProvider( 'unavailable_statuses' )]
	public function test_unavailable_entries_output_nothing( string $status ): void {
		$embed_id = $this->create_embed( 'gone', 'deleted' === $status ? 'publish' : $status );

		if ( 'deleted' === $status ) {
			wp_delete_post( $embed_id, true );
		}

		$page = static::factory()->page->create( [ 'post_content' => $this->picker( $embed_id ) ] );

		$this->assertSame( '', $this->head_for( $page ) );
		$this->assertSame( '', trim( do_blocks( $this->picker( $embed_id ) ) ) );
	}

	/**
	 * Unavailable entry statuses.
	 *
	 * @return array<string, array{string}>
	 */
	public static function unavailable_statuses(): array {
		return [
			'draft'   => [ 'draft' ],
			'pending' => [ 'pending' ],
			'private' => [ 'private' ],
			'trash'   => [ 'trash' ],
			'deleted' => [ 'deleted' ],
		];
	}

	public function test_nothing_is_output_on_post_types_that_do_not_allow_embeds(): void {
		$embed_id = $this->create_embed( 'onpost' );
		$post     = static::factory()->post->create( [ 'post_content' => $this->picker( $embed_id ) ] );

		$this->assertSame( '', $this->head_for( $post ) );
		$this->assertSame( '', $this->render_picker( $embed_id, [ 'postType' => 'post' ] ) );
		$this->assertStringContainsString( 'class="onpost"', $this->render_picker( $embed_id, [ 'postType' => 'page' ] ) );
	}

	public function test_allowed_post_types_can_be_filtered(): void {
		add_filter( 'wp_secure_code_embeds_allowed_post_types', fn (): array => [ 'page', 'post' ] );

		$embed_id = $this->create_embed( 'filtered' );
		$post     = static::factory()->post->create( [ 'post_content' => $this->picker( $embed_id ) ] );

		$this->assertStringContainsString( 'id="filtered-head"', $this->head_for( $post ) );
		$this->assertStringContainsString( 'class="filtered"', $this->render_picker( $embed_id, [ 'postType' => 'post' ] ) );
	}

	public function test_head_content_is_not_output_for_password_protected_pages(): void {
		$embed_id = $this->create_embed( 'protected' );
		$page     = static::factory()->page->create(
			[
				'post_content'  => $this->picker( $embed_id ),
				'post_password' => 'secret',
			]
		);

		$this->assertSame( '', $this->head_for( $page ) );
	}

	public function test_block_renders_body_unescaped(): void {
		$this->skip_unless_blocks_are_built();

		$embed_id = $this->create_embed( 'rendered' );
		$page     = static::factory()->page->create( [ 'post_content' => $this->picker( $embed_id ) . $this->picker( $embed_id ) ] );

		$this->go_to( get_permalink( $page ) );
		$html = do_blocks( get_post( $page )->post_content );

		$this->assertSame( 2, substr_count( $html, '<div class="rendered"><script>var rendered = 1 && 2;</script></div>' ) );
		$this->assertStringContainsString( 'wp-block-wp-secure-code-embeds-code-embed', $html );
	}

	public function test_page_request_outputs_head_and_body_code(): void {
		$this->skip_unless_blocks_are_built();

		$embed_id = $this->create_embed( 'fullpage' );
		$page     = static::factory()->page->create(
			[
				'post_content' => '<!-- wp:paragraph --><p>Above</p><!-- /wp:paragraph -->'
					. $this->picker( $embed_id )
					. '<!-- wp:paragraph --><p>Below</p><!-- /wp:paragraph -->',
			]
		);

		$html = $this->request_page( $page );
		$head = substr( $html, 0, (int) strpos( $html, '</head>' ) );

		$this->assertStringContainsString( '<style id="fullpage-head">.fullpage{color:red}</style>', $head );
		$this->assertStringContainsString( '<script>var fullpage = 1 && 2;</script>', $html );
		$this->assertMatchesRegularExpression( '/Above.*class="fullpage".*Below/s', $html );
	}

	/**
	 * Create an entry whose body script would be broken by wptexturize().
	 */
	protected function create_comparison_embed(): int {
		return static::factory()->post->create(
			[
				'post_type'   => 'secure_code_embed',
				'post_status' => 'publish',
				'meta_input'  => [ 'secure_code_embed_body' => self::COMPARISON_SCRIPT ],
			]
		);
	}

	public function test_body_code_is_not_altered_by_content_filters(): void {
		$this->skip_unless_blocks_are_built();

		$embed_id = $this->create_comparison_embed();
		$page     = static::factory()->page->create( [ 'post_content' => $this->picker( $embed_id ) . $this->picker( $embed_id ) ] );

		$this->go_to( get_permalink( $page ) );
		$html = apply_filters( 'the_content', get_post( $page )->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$this->assertNotSame( self::COMPARISON_SCRIPT, wptexturize( self::COMPARISON_SCRIPT ), 'The script should be one wptexturize() alters.' );
		$this->assertSame( 2, substr_count( $html, self::COMPARISON_SCRIPT ) );
		$this->assertStringNotContainsString( 'wp-secure-code-embeds:', $html );
	}

	public function test_body_code_is_protected_from_outer_filters_when_the_content_is_nested(): void {
		$this->skip_unless_blocks_are_built();

		$embed_id = $this->create_comparison_embed();
		$page     = static::factory()->page->create( [ 'post_content' => $this->picker( $embed_id ) ] );

		$this->go_to( get_permalink( $page ) );

		// Apply the_content to the page from inside the_content, as a block that shows another post would.
		$inner   = null;
		$started = false;
		add_filter(
			'the_content',
			function ( $content ) use ( $page, &$inner, &$started ) {
				if ( ! $started ) {
					$started  = true;
					$inner    = apply_filters( 'the_content', get_post( $page )->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
					$content .= $inner;
				}

				return $content;
			},
			9
		);

		$html = apply_filters( 'the_content', '<p>Outer</p>' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$this->assertStringContainsString( 'wp-secure-code-embeds:', (string) $inner );
		$this->assertSame( 1, substr_count( $html, self::COMPARISON_SCRIPT ) );
		$this->assertStringNotContainsString( 'wp-secure-code-embeds:', $html );
	}

	public function test_body_code_waits_for_the_template_output_buffer(): void {
		$this->skip_unless_blocks_are_built();

		$embed_id = $this->create_comparison_embed();
		$page     = static::factory()->page->create( [ 'post_content' => $this->picker( $embed_id ) ] );

		$this->go_to( get_permalink( $page ) );

		ob_start();
		ob_start( 'wp_finalize_template_enhancement_output_buffer', 0, PHP_OUTPUT_HANDLER_STDFLAGS ^ PHP_OUTPUT_HANDLER_FLUSHABLE );

		$content = apply_filters( 'the_content', get_post( $page )->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		// Block themes run wptexturize() over the whole template after rendering it.
		echo wptexturize( $content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		ob_end_flush();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'wp-secure-code-embeds:', $content );
		$this->assertSame( 1, substr_count( $html, self::COMPARISON_SCRIPT ) );
		$this->assertStringNotContainsString( 'wp-secure-code-embeds:', $html );
	}

	public function test_body_code_rendered_outside_the_content_is_not_held(): void {
		$this->skip_unless_blocks_are_built();

		$embed_id = $this->create_comparison_embed();

		$this->assertStringContainsString( self::COMPARISON_SCRIPT, $this->render_picker( $embed_id, [ 'postType' => 'page' ] ) );
	}

	public function test_page_request_outputs_body_code_unaltered(): void {
		$this->skip_unless_blocks_are_built();

		$embed_id = $this->create_comparison_embed();
		$page     = static::factory()->page->create( [ 'post_content' => $this->picker( $embed_id ) ] );

		$html = $this->request_page( $page );

		$this->assertStringContainsString( self::COMPARISON_SCRIPT, $html );
		$this->assertStringNotContainsString( 'wp-secure-code-embeds:', $html );
	}

	public function test_editor_settings_list_the_allowed_post_types(): void {
		$this->assertSame( [ 'page' ], new Code_Embed_Block_Settings()->get_settings()['allowedPostTypes'] );

		add_filter( 'wp_secure_code_embeds_allowed_post_types', fn (): array => [ 'page', 'post' ] );

		$this->assertSame( [ 'page', 'post' ], new Code_Embed_Block_Settings()->get_settings()['allowedPostTypes'] );
	}
}
