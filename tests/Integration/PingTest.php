<?php
/**
 * Tests the ping sent when a post is published.
 *
 * @package simple-google-news-sitemap
 * @since   x.x.x
 */

namespace SimpleGoogleNewsSitemap\Tests\Integration;

use SimpleGoogleNewsSitemap\Core;
use WP_Error;

/**
 * Covers Core::ping_google(), which runs on publish_post.
 *
 * @since x.x.x
 */
class PingTest extends SitemapTestCase {

	/**
	 * Publishing a post on a public site sends one non-blocking request that
	 * carries the sitemap URL.
	 *
	 * @since x.x.x
	 */
	public function test_publishing_a_post_pings_with_the_sitemap_url(): void {
		update_option( 'blog_public', '1' );

		$this->publish_post();

		$this->assertCount( 1, $this->http_requests );
		$this->assertStringContainsString( rawurlencode( site_url( '/news-sitemap.xml' ) ), $this->http_requests[0]['url'] );
		$this->assertFalse( $this->http_requests[0]['args']['blocking'] );
	}

	/**
	 * The simple_google_news_sitemap_ping filter turns the ping off.
	 *
	 * @since x.x.x
	 */
	public function test_ping_filter_turns_the_ping_off(): void {
		update_option( 'blog_public', '1' );
		add_filter( 'simple_google_news_sitemap_ping', '__return_false' );

		$this->publish_post();

		$this->assertSame( array(), $this->http_requests );
	}

	/**
	 * A site that discourages search engines sends no ping.
	 *
	 * @since x.x.x
	 */
	public function test_site_hidden_from_search_engines_sends_no_ping(): void {
		update_option( 'blog_public', '0' );
		// Read the option back from the database, as the next request would.
		wp_cache_delete( 'alloptions', 'options' );

		$this->publish_post();

		$this->assertSame( array(), $this->http_requests );
	}

	/**
	 * A request that fails reports the ping as not sent; one that goes out
	 * reports it as sent.
	 *
	 * @since x.x.x
	 */
	public function test_ping_reports_whether_the_request_went_out(): void {
		update_option( 'blog_public', '1' );
		$core = new Core();

		$this->assertTrue( $core->ping_google() );

		$this->http_response = new WP_Error( 'http_request_failed', 'Could not resolve host' );
		$this->assertFalse( $core->ping_google() );
	}
}
