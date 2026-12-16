<?php
/**
 * Tests the cached sitemap data.
 *
 * @package simple-google-news-sitemap
 * @since   x.x.x
 */

namespace SimpleGoogleNewsSitemap\Tests\Integration;

use SimpleGoogleNewsSitemap\CacheUtils;

/**
 * Covers how the sitemap data is cached, served and cleared when posts change.
 *
 * @since x.x.x
 */
class SitemapCacheTest extends SitemapTestCase {

	/**
	 * Transient that holds the sitemap data.
	 *
	 * @since x.x.x
	 *
	 * @var string
	 */
	const CACHE_KEY = 'simple_google_news_sitemap_data';

	/**
	 * Stores sitemap data that no post on the test site would produce.
	 *
	 * @since x.x.x
	 *
	 * @return array[] The stored data.
	 */
	private function prime_cache(): array {
		$data = array(
			array(
				'ID'       => 0,
				'url'      => 'https://example.org/cached-item/',
				'title'    => 'Cached item',
				'modified' => time(),
			),
		);
		set_transient( self::CACHE_KEY, $data );

		return $data;
	}

	/**
	 * Changing a recent post clears the cached sitemap, so the next request
	 * lists the change.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_post_changes
	 *
	 * @param string   $initial_status Status the post starts in.
	 * @param callable $change         Receives the post ID and changes the post.
	 */
	public function test_changing_a_recent_post_clears_the_cache( string $initial_status, callable $change ): void {
		$post_id = self::factory()->post->create( array( 'post_status' => $initial_status ) );
		$this->prime_cache();

		$change( $post_id );

		$this->assertFalse( get_transient( self::CACHE_KEY ) );
	}

	/**
	 * Post changes that clear the cache.
	 *
	 * @since x.x.x
	 *
	 * @return array[] Initial status and change callback, by case name.
	 */
	public static function data_post_changes(): array {
		return array(
			'edit a published post'          => array(
				'publish',
				static function ( $post_id ) {
					wp_update_post(
						array(
							'ID'         => $post_id,
							'post_title' => 'Edited title',
						)
					);
				},
			),
			'publish a draft'                => array(
				'draft',
				static function ( $post_id ) {
					wp_publish_post( $post_id );
				},
			),
			'publish a new post from editor' => array(
				'auto-draft',
				static function ( $post_id ) {
					wp_update_post(
						array(
							'ID'          => $post_id,
							'post_status' => 'publish',
						)
					);
				},
			),
			'unpublish to draft'             => array(
				'publish',
				static function ( $post_id ) {
					wp_update_post(
						array(
							'ID'          => $post_id,
							'post_status' => 'draft',
						)
					);
				},
			),
			'move to trash'                  => array(
				'publish',
				static function ( $post_id ) {
					wp_trash_post( $post_id );
				},
			),
			'delete permanently'             => array(
				'publish',
				static function ( $post_id ) {
					wp_delete_post( $post_id, true );
				},
			),
		);
	}

	/**
	 * The simple_google_news_sitemap_post_statuses_to_clear filter adds
	 * statuses whose transitions clear the cache.
	 *
	 * @since x.x.x
	 */
	public function test_statuses_filter_adds_statuses_that_clear_the_cache(): void {
		$post_id = $this->publish_post();
		$this->prime_cache();
		add_filter(
			'simple_google_news_sitemap_post_statuses_to_clear',
			static function ( $statuses ) {
				$statuses[] = 'archived';

				return $statuses;
			}
		);

		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'archived',
			)
		);

		$this->assertFalse( get_transient( self::CACHE_KEY ) );
	}

	/**
	 * Cached data is served as stored, without reading the posts again.
	 *
	 * @since x.x.x
	 */
	public function test_cached_data_is_served_as_stored(): void {
		$this->publish_post();
		$cached = $this->prime_cache();

		$this->assertSame( $cached, CacheUtils::get_cache() );
	}

	/**
	 * Without cached data, the sitemap is built from the posts and stored for
	 * two days.
	 *
	 * @since x.x.x
	 */
	public function test_missing_cache_is_built_and_kept_for_two_days(): void {
		$post_id = $this->publish_post();
		delete_transient( self::CACHE_KEY );

		$data = CacheUtils::get_cache();

		$this->assertSame( array( $post_id ), wp_list_pluck( $data, 'ID' ) );
		$this->assertSame( $data, get_transient( self::CACHE_KEY ) );
		$this->assertEqualsWithDelta(
			time() + 2 * DAY_IN_SECONDS,
			(int) get_option( '_transient_timeout_' . self::CACHE_KEY ),
			60
		);
	}
}
