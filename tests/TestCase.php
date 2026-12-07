<?php
/**
 * Secure Code Embeds Tests: Base Test Class
 *
 * @package wp-secure-code-embeds
 */

declare(strict_types=1);

namespace Alley\WP\Secure_Code_Embeds\Tests;

use Mantle\Testing\Concerns\Prevent_Remote_Requests;
use Mantle\Testing\Test_Response;
use Mantle\Testkit\Test_Case as TestkitTest_Case;

/**
 * Secure Code Embeds Base Test Case
 */
abstract class TestCase extends TestkitTest_Case {
	use Prevent_Remote_Requests;

	/**
	 * Visit the given URI with a GET request.
	 *
	 * The plugin filters the template enhancement output buffer, so core
	 * starts that buffer for every template request. Mantle reads the
	 * response with `ob_get_clean()`, which closes only the innermost buffer
	 * and leaves its own buffer open. Close any buffers the request leaves
	 * behind.
	 *
	 * @param mixed                 $uri     URI to request.
	 * @param array<string, string> $headers Request headers.
	 */
	public function get( mixed $uri, array $headers = [] ): Test_Response {
		$level    = ob_get_level();
		$response = parent::get( $uri, $headers );

		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}

		return $response;
	}

	/**
	 * Legacy support for the WordPress core unit test's `go_to()` method.
	 *
	 * @param string $url The URL for the request.
	 */
	public function go_to( string $url ): Test_Response {
		return $this->get( $url );
	}
}
