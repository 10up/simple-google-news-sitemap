<?php
/**
 * Tests which posts the sitemap lists.
 *
 * @package simple-google-news-sitemap
 * @since   x.x.x
 */

namespace SimpleGoogleNewsSitemap\Tests\Integration;

use SimpleGoogleNewsSitemap\Sitemap;

/**
 * Covers Sitemap::build(): recent published posts of viewable post types.
 *
 * @since x.x.x
 */
class SitemapBuildTest extends SitemapTestCase {

	/**
	 * Registers one public and one non-public post type.
	 *
	 * @since x.x.x
	 */
	public function set_up() {
		parent::set_up();

		register_post_type( 'tsm_test', array( 'public' => true ) );
		register_post_type( 'tsm_test_private', array( 'public' => false ) );
	}

	/**
	 * Builds a fresh sitemap and returns its items.
	 *
	 * @since x.x.x
	 *
	 * @return array[] Sitemap items.
	 */
	private function build(): array {
		$sitemap = new Sitemap();
		$sitemap->build();

		return $sitemap->get_data();
	}

	/**
	 * Recent posts of viewable post types are listed with their permalink;
	 * posts of non-viewable post types are not.
	 *
	 * @since x.x.x
	 */
	public function test_lists_recent_posts_of_viewable_post_types(): void {
		$post_one   = $this->publish_post( '', array( 'post_title' => 'Test Post One' ) );
		$post_two   = $this->publish_post( '', array( 'post_title' => 'Test Post Two' ) );
		$post_three = $this->publish_post( '', array( 'post_title' => 'Test Post Three' ) );
		$custom     = $this->publish_post(
			'',
			array(
				'post_title' => 'Test Custom One',
				'post_type'  => 'tsm_test',
			)
		);
		$this->publish_post(
			'',
			array(
				'post_title' => 'Test Custom Two',
				'post_type'  => 'tsm_test_private',
			)
		);

		$data = $this->build();
		$ids  = wp_list_pluck( $data, 'ID' );

		$this->assertEqualSets( array( $post_one, $post_two, $post_three, $custom ), $ids );
		$this->assertContains( home_url( '/test-post-two/' ), wp_list_pluck( $data, 'url' ) );
	}

	/**
	 * Only posts published in the last two days are listed.
	 *
	 * @since x.x.x
	 */
	public function test_lists_only_posts_from_the_last_two_days(): void {
		$recent = $this->publish_post( gmdate( 'Y-m-d H:i:s', strtotime( '-1 day' ) ) );
		$this->publish_post( gmdate( 'Y-m-d H:i:s', strtotime( '-3 days' ) ) );

		$this->assertSame( array( $recent ), wp_list_pluck( $this->build(), 'ID' ) );
	}

	/**
	 * Drafts and private posts are not listed.
	 *
	 * @since x.x.x
	 */
	public function test_skips_posts_that_are_not_published(): void {
		$published = $this->publish_post();
		self::factory()->post->create( array( 'post_status' => 'draft' ) );
		self::factory()->post->create( array( 'post_status' => 'private' ) );

		$this->assertSame( array( $published ), wp_list_pluck( $this->build(), 'ID' ) );
	}
}
