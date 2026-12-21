<?php
/**
 * Tests that each site in a network has its own sitemap.
 *
 * @package simple-google-news-sitemap
 * @since   x.x.x
 */

namespace SimpleGoogleNewsSitemap\Tests\Integration;

use SimpleGoogleNewsSitemap\CacheUtils;
use SimpleGoogleNewsSitemap\Sitemap;

/**
 * Covers the per-site sitemap data and cache on Multisite.
 *
 * @since x.x.x
 *
 * @group ms-required
 */
class MultisiteTest extends SitemapTestCase {

	/**
	 * Builds a fresh sitemap for the current site and returns its URLs.
	 *
	 * @since x.x.x
	 *
	 * @return string[] Item URLs.
	 */
	private function build_urls(): array {
		$sitemap = new Sitemap();
		$sitemap->build();

		return wp_list_pluck( $sitemap->get_data(), 'url' );
	}

	/**
	 * A subsite's sitemap lists that subsite's posts and not the main site's,
	 * and clearing its cache leaves the main site's cache in place.
	 *
	 * @since x.x.x
	 */
	public function test_each_site_has_its_own_sitemap_and_cache(): void {
		$main_url  = get_permalink( $this->publish_post() );
		$main_urls = $this->build_urls();
		$blog_id   = self::factory()->blog->create();

		switch_to_blog( $blog_id );
		$sub_url  = get_permalink( $this->publish_post() );
		$sub_urls = $this->build_urls();
		CacheUtils::delete_cache();
		restore_current_blog();

		$this->assertContains( $main_url, $main_urls );
		$this->assertContains( $sub_url, $sub_urls );
		$this->assertNotContains( $main_url, $sub_urls );
		$this->assertNotContains( $sub_url, $main_urls );
		$this->assertSame( $main_urls, wp_list_pluck( get_transient( 'simple_google_news_sitemap_data' ), 'url' ) );
	}
}
