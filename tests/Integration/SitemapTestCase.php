<?php
/**
 * Shared setup for the integration tests.
 *
 * @package simple-google-news-sitemap
 * @since   x.x.x
 */

namespace SimpleGoogleNewsSitemap\Tests\Integration;

use SimpleGoogleNewsSitemap\Core;
use WP_UnitTestCase;

/**
 * Turns on pretty permalinks and records outbound HTTP requests instead of
 * sending them, since publishing a post pings the sitemap URL.
 *
 * @since x.x.x
 */
abstract class SitemapTestCase extends WP_UnitTestCase {

	/**
	 * Outbound requests made during the test, each with `url` and `args`.
	 *
	 * @since x.x.x
	 *
	 * @var array[]
	 */
	protected $http_requests = array();

	/**
	 * Response every outbound request gets: an array or a WP_Error.
	 *
	 * @since x.x.x
	 *
	 * @var array|\WP_Error
	 */
	protected $http_response = array(
		'headers'  => array(),
		'body'     => '',
		'response' => array(
			'code'    => 200,
			'message' => 'OK',
		),
		'cookies'  => array(),
	);

	/**
	 * Uses pretty permalinks (the rewrite rule is only reachable with them)
	 * and short-circuits outbound requests.
	 *
	 * @since x.x.x
	 */
	public function set_up() {
		parent::set_up();

		/*
		 * The plugin adds its rewrite tag on init, as every request does; the
		 * test case swaps in a fresh WP object between tests, which drops the
		 * query var, so add the tag and rule again.
		 */
		( new Core() )->create_rewrites();
		$this->set_permalink_structure( '/%postname%/' );

		$this->http_requests = array();
		add_filter( 'pre_http_request', array( $this, 'record_http_request' ), 10, 3 );
	}

	/**
	 * Records an outbound request and returns the canned response.
	 *
	 * @since x.x.x
	 *
	 * @param false|array|\WP_Error $response Short-circuit value from earlier filters.
	 * @param array                 $args     Request arguments.
	 * @param string                $url      Request URL.
	 * @return array|\WP_Error The canned response.
	 */
	public function record_http_request( $response, $args, $url ) {
		$this->http_requests[] = array(
			'url'  => $url,
			'args' => $args,
		);

		return $this->http_response;
	}

	/**
	 * Creates a published post with the given date.
	 *
	 * @since x.x.x
	 *
	 * @param string $post_date Local post date (Y-m-d H:i:s), or '' for now.
	 * @param array  $args      Other post fields.
	 * @return int Post ID.
	 */
	protected function publish_post( string $post_date = '', array $args = array() ): int {
		if ( '' !== $post_date ) {
			$args['post_date'] = $post_date;
		}

		return self::factory()->post->create(
			array_merge(
				array( 'post_status' => 'publish' ),
				$args
			)
		);
	}
}
