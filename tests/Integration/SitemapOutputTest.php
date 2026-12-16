<?php
/**
 * Tests the XML the sitemap template prints.
 *
 * @package simple-google-news-sitemap
 * @since   x.x.x
 */

namespace SimpleGoogleNewsSitemap\Tests\Integration;

use DOMDocument;
use DOMXPath;

/**
 * Covers the Google News XML printed by includes/templates/google-news-sitemap.php.
 *
 * @since x.x.x
 */
class SitemapOutputTest extends SitemapTestCase {

	/**
	 * Prints the sitemap template and parses the output.
	 *
	 * @since x.x.x
	 *
	 * @return DOMXPath Query object with the `s` (sitemap) and `n` (news)
	 *                  namespace prefixes registered.
	 */
	private function render_sitemap(): DOMXPath {
		/*
		 * The template sends a Content-Type header, which warns once PHPUnit
		 * has printed output. Core's feed tests silence the include the same
		 * way (tests/phpunit/tests/feed/rss2.php).
		 */
		ob_start();
		try {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			@include TESTS_REPO_ROOT_DIR . '/includes/templates/google-news-sitemap.php';
		} finally {
			$xml = trim( ob_get_clean() );
		}

		$previous = libxml_use_internal_errors( true );
		$document = new DOMDocument();
		$loaded   = $document->loadXML( $xml );
		$errors   = libxml_get_errors();
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$this->assertTrue( $loaded, "The sitemap is not well-formed XML:\n" . implode( '', wp_list_pluck( $errors, 'message' ) ) . $xml );

		$xpath = new DOMXPath( $document );
		$xpath->registerNamespace( 's', 'http://www.sitemaps.org/schemas/sitemap/0.9' );
		$xpath->registerNamespace( 'n', 'http://www.google.com/schemas/sitemap-news/0.9' );

		return $xpath;
	}

	/**
	 * Each listed post gets its URL, publication name, publication date and
	 * title, and characters that are special in XML come through intact.
	 *
	 * @since x.x.x
	 */
	public function test_lists_each_post_as_well_formed_google_news_xml(): void {
		update_option( 'blogname', 'Fish & Chips Daily' );
		// Store the title as a user with the unfiltered_html capability would.
		kses_remove_filters();
		$post_id = $this->publish_post( '', array( 'post_title' => '&nbsp;Q&A: "Fish" & <Chips>&nbsp;' ) );
		add_filter(
			'simple_google_news_sitemap_post',
			static function ( $item ) {
				$item['url'] = add_query_arg(
					array(
						'utm_source' => 'news',
						'utm_medium' => 'sitemap',
					),
					$item['url']
				);

				return $item;
			}
		);

		$xpath = $this->render_sitemap();
		$url   = '/s:urlset/s:url';

		$this->assertSame( 1, $xpath->query( $url )->length );
		$this->assertSame(
			get_permalink( $post_id ) . '?utm_source=news&utm_medium=sitemap',
			$xpath->evaluate( "string($url/s:loc)" )
		);
		$this->assertSame( 'Fish & Chips Daily', $xpath->evaluate( "string($url/n:news/n:publication/n:name)" ) );
		$this->assertSame( 1, $xpath->query( "$url/n:news/n:publication/n:language" )->length );
		$this->assertSame(
			gmdate( DATE_W3C, strtotime( get_post( $post_id )->post_date_gmt . ' UTC' ) ),
			$xpath->evaluate( "string($url/n:news/n:publication_date)" )
		);
		$this->assertSame( 'Q&A: "Fish" & <Chips>', $xpath->evaluate( "string($url/n:news/n:title)" ) );
	}

	/**
	 * A post without a title is left out, since Google News requires one.
	 *
	 * @since x.x.x
	 */
	public function test_leaves_out_posts_without_a_title(): void {
		$titled = get_permalink( $this->publish_post( '', array( 'post_title' => 'Titled post' ) ) );
		$this->publish_post( '', array( 'post_title' => '' ) );

		$xpath = $this->render_sitemap();
		$locs  = array();
		foreach ( $xpath->query( '/s:urlset/s:url/s:loc' ) as $loc ) {
			$locs[] = $loc->textContent; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}

		$this->assertSame( array( $titled ), $locs );
	}

	/**
	 * The simple_google_news_sitemap_data filter can add items to the
	 * printed sitemap.
	 *
	 * @since x.x.x
	 */
	public function test_data_filter_can_add_items(): void {
		add_filter(
			'simple_google_news_sitemap_data',
			static function ( $links ) {
				$links[] = array(
					'url'      => 'https://example.org/added-item/',
					'title'    => 'Added item',
					'modified' => time(),
				);

				return $links;
			}
		);

		$xpath = $this->render_sitemap();

		$this->assertSame( 'https://example.org/added-item/', $xpath->evaluate( 'string(/s:urlset/s:url/s:loc)' ) );
		$this->assertSame( 'Added item', $xpath->evaluate( 'string(/s:urlset/s:url/n:news/n:title)' ) );
	}
}
