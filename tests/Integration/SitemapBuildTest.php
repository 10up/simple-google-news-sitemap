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
	 * Only posts published in the last two days are listed: a post an hour
	 * inside the window is, a post an hour outside it isn't.
	 *
	 * @since x.x.x
	 */
	public function test_lists_only_posts_from_the_last_two_days(): void {
		$inside = $this->publish_post( gmdate( 'Y-m-d H:i:s', strtotime( '-2 days +1 hour' ) ) );
		$this->publish_post( gmdate( 'Y-m-d H:i:s', strtotime( '-2 days -1 hour' ) ) );

		$this->assertSame( array( $inside ), wp_list_pluck( $this->build(), 'ID' ) );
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

	/**
	 * Redirect rules from Safe Redirect Manager are left out, although their
	 * post type is viewable.
	 *
	 * @since x.x.x
	 */
	public function test_skips_redirect_rules(): void {
		// The arguments Safe Redirect Manager registers the post type with.
		register_post_type(
			'redirect_rule',
			array(
				'public'             => false,
				'publicly_queryable' => true,
				'query_var'          => false,
				'rewrite'            => false,
			)
		);
		$post = $this->publish_post();
		$this->publish_post( '', array( 'post_type' => 'redirect_rule' ) );

		$this->assertSame( array( $post ), wp_list_pluck( $this->build(), 'ID' ) );
	}

	/**
	 * The simple_google_news_sitemap_post_types filter decides which post
	 * types are listed.
	 *
	 * @since x.x.x
	 */
	public function test_post_types_filter_decides_which_post_types_are_listed(): void {
		$this->publish_post();
		$hidden_type = $this->publish_post( '', array( 'post_type' => 'tsm_test_private' ) );
		add_filter(
			'simple_google_news_sitemap_post_types',
			static function () {
				return array( 'tsm_test_private' => 'tsm_test_private' );
			}
		);

		$this->assertSame( array( $hidden_type ), wp_list_pluck( $this->build(), 'ID' ) );
	}

	/**
	 * The simple_google_news_sitemap_post filter can change an item, and
	 * returning an empty value leaves the item out.
	 *
	 * @since x.x.x
	 */
	public function test_post_filter_can_change_or_drop_an_item(): void {
		$kept    = $this->publish_post();
		$dropped = $this->publish_post();
		add_filter(
			'simple_google_news_sitemap_post',
			static function ( $item ) use ( $dropped ) {
				if ( $dropped === $item['ID'] ) {
					return array();
				}

				$item['title'] = 'Changed title';

				return $item;
			}
		);

		$data = $this->build();

		$this->assertSame( array( $kept ), wp_list_pluck( $data, 'ID' ) );
		$this->assertSame( 'Changed title', $data[0]['title'] );
	}

	/**
	 * Posts are read 500 at a time; a site with more recent posts than that
	 * still lists every one of them once, newest first.
	 *
	 * @since x.x.x
	 */
	public function test_lists_every_post_once_newest_first_past_500_posts(): void {
		$expected = array();
		for ( $minutes = 0; $minutes < 501; $minutes++ ) {
			$expected[] = $this->publish_post( gmdate( 'Y-m-d H:i:s', strtotime( "-{$minutes} minutes" ) ) );
		}

		$this->assertSame( $expected, wp_list_pluck( $this->build(), 'ID' ) );
	}
}
