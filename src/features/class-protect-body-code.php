<?php
/**
 * Protect_Body_Code class file
 *
 * @package wp-secure-code-embeds
 */

declare(strict_types=1);

namespace Alley\WP\Secure_Code_Embeds\Features;

use Alley\WP\Types\Feature;

/**
 * Keeps content filters from altering the body code of code embeds.
 *
 * The Code Embed block renders during `do_blocks()` on `the_content`, so its
 * output would otherwise pass through the filters that run after it, such as
 * `wptexturize()`, which converts `&&` in inline scripts to `&#038;&#038;`.
 * Block themes also run `wptexturize()` and other filters over the whole
 * rendered template.
 *
 * While `the_content` is running, each rendered block is replaced with an
 * HTML comment placeholder, which those filters leave alone. The block HTML
 * is swapped back in at the end of the outermost `the_content` call, or, when
 * the template enhancement output buffer is active, once the whole page has
 * been rendered.
 *
 * Blocks rendered outside `the_content`, such as through the REST API or a
 * direct `render_block()` call, are returned as they are.
 *
 * Placeholders are random and only resolve during the request that created
 * them. A `the_content` result that still contains placeholders, from a
 * nested call or any call while the template buffer is active, must not be
 * cached and reused in a later request: the embeds in it would silently
 * disappear. Full-page caches are unaffected because they store the final
 * output. Placeholders deliberately carry no entry ID, so content authors
 * cannot write one that outputs an entry's code elsewhere.
 */
final class Protect_Body_Code implements Feature {
	/**
	 * Rendered block HTML, keyed by placeholder.
	 *
	 * @var array<string, string>
	 */
	private array $held = [];

	/**
	 * Boot the feature.
	 */
	public function boot(): void {
		add_filter( 'render_block_wp-secure-code-embeds/code-embed', $this->hold( ... ), PHP_INT_MAX );
		add_filter( 'the_content', $this->restore_content( ... ), PHP_INT_MAX );
		add_filter( 'wp_template_enhancement_output_buffer', $this->restore_output( ... ) );
	}

	/**
	 * Replace a rendered Code Embed block with a placeholder while `the_content` runs.
	 *
	 * @param mixed $block_content Rendered block HTML.
	 * @return mixed The placeholder, or the block HTML unchanged.
	 */
	public function hold( mixed $block_content ): mixed {
		if ( ! is_string( $block_content ) || '' === trim( $block_content ) || ! doing_filter( 'the_content' ) ) {
			return $block_content;
		}

		$placeholder = '<!-- wp-secure-code-embeds:' . wp_generate_uuid4() . ' -->';

		$this->held[ $placeholder ] = $block_content;

		return $placeholder;
	}

	/**
	 * Swap the held block HTML back in at the end of the outermost `the_content` call.
	 *
	 * Nested calls, such as a block that applies `the_content` to another post,
	 * keep their placeholders so the outer call's filters cannot alter the code.
	 * When the template output buffer is active, placeholders are kept until
	 * the page has been rendered.
	 *
	 * @param mixed $content Filtered post content.
	 * @return mixed Content with the block HTML restored.
	 */
	public function restore_content( mixed $content ): mixed {
		global $wp_current_filter;

		if ( ! is_string( $content ) || [] === $this->held || $this->is_buffering_template() ) {
			return $content;
		}

		if ( is_array( $wp_current_filter ) && count( array_keys( $wp_current_filter, 'the_content', true ) ) > 1 ) {
			return $content;
		}

		return strtr( $content, $this->held );
	}

	/**
	 * Swap the held block HTML back into the rendered page.
	 *
	 * @param mixed $output Page HTML.
	 * @return mixed Page HTML with the block HTML restored.
	 */
	public function restore_output( mixed $output ): mixed {
		if ( ! is_string( $output ) || [] === $this->held ) {
			return $output;
		}

		return strtr( $output, $this->held );
	}

	/**
	 * Whether the template enhancement output buffer is capturing the page.
	 */
	private function is_buffering_template(): bool {
		return in_array( 'wp_finalize_template_enhancement_output_buffer', ob_list_handlers(), true );
	}
}
