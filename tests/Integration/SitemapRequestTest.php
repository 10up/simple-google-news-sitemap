<?php
/**
 * Tests how a request for the sitemap URL is routed.
 *
 * @package simple-google-news-sitemap
 * @since   x.x.x
 */

namespace SimpleGoogleNewsSitemap\Tests\Integration;

/**
 * Covers the rewrite rule, the template swap, the skipped main query and the
 * skipped canonical redirect for /news-sitemap.xml.
 *
 * @since x.x.x
 */
class SitemapRequestTest extends SitemapTestCase {

	/**
	 * Path to the plugin's sitemap template.
	 *
	 * @since x.x.x
	 *
	 * @return string Absolute path.
	 */
	private function sitemap_template(): string {
		return TESTS_REPO_ROOT_DIR . '/includes/templates/google-news-sitemap.php';
	}

	/**
	 * /news-sitemap.xml loads the sitemap template and runs no main query.
	 *
	 * @since x.x.x
	 */
	public function test_sitemap_url_loads_the_sitemap_template_without_a_main_query(): void {
		$this->publish_post();

		$this->go_to( home_url( '/news-sitemap.xml' ) );

		$this->assertSame( $this->sitemap_template(), apply_filters( 'template_include', 'index.php' ) );
		$this->assertSame( array(), $GLOBALS['wp_query']->posts );
	}

	/**
	 * Other URLs keep their template and their main query.
	 *
	 * @since x.x.x
	 */
	public function test_other_urls_keep_their_template_and_main_query(): void {
		$post_id = $this->publish_post();

		$this->go_to( home_url( '/' ) );

		$this->assertSame( 'index.php', apply_filters( 'template_include', 'index.php' ) );
		$this->assertSame( array( $post_id ), wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) );
	}

	/**
	 * Core's canonical redirect would add a trailing slash to
	 * /news-sitemap.xml; the sitemap URL is left alone, while other URLs
	 * still get the slash.
	 *
	 * @since x.x.x
	 */
	public function test_canonical_redirect_skips_the_sitemap_url(): void {
		$this->go_to( home_url( '/news-sitemap.xml' ) );
		$this->assertNull( redirect_canonical( home_url( '/news-sitemap.xml' ), false ) );

		$permalink = get_permalink( $this->publish_post() );
		$this->go_to( untrailingslashit( $permalink ) );
		$this->assertSame( $permalink, redirect_canonical( untrailingslashit( $permalink ), false ) );
	}
}
