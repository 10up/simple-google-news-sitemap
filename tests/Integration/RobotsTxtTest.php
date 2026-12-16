<?php
/**
 * Tests the sitemap line added to robots.txt.
 *
 * @package simple-google-news-sitemap
 * @since   x.x.x
 */

namespace SimpleGoogleNewsSitemap\Tests\Integration;

/**
 * Covers Core::add_sitemap_robots_txt() through the robots_txt filter.
 *
 * @since x.x.x
 */
class RobotsTxtTest extends SitemapTestCase {

	/**
	 * With pretty permalinks, robots.txt points at /news-sitemap.xml.
	 *
	 * @since x.x.x
	 */
	public function test_robots_txt_lists_the_pretty_sitemap_url(): void {
		$this->assertStringEndsWith(
			"\nSitemap: " . home_url( '/news-sitemap.xml' ) . "\n",
			apply_filters( 'robots_txt', '', '1' )
		);
	}

	/**
	 * With plain permalinks, robots.txt points at the query-string URL,
	 * since the rewrite rule doesn't apply.
	 *
	 * @since x.x.x
	 */
	public function test_robots_txt_lists_the_query_string_sitemap_url_with_plain_permalinks(): void {
		$this->set_permalink_structure( '' );

		$this->assertStringEndsWith(
			"\nSitemap: " . add_query_arg( 'news-sitemap', 'true', home_url( '/' ) ) . "\n",
			apply_filters( 'robots_txt', '', '1' )
		);
	}
}
