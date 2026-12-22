<?php
/**
 * Sitemap template
 *
 * @package  simple-google-news-sitemap
 */

use SimpleGoogleNewsSitemap\CacheUtils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$simple_google_news_sitemap_links = CacheUtils::get_cache();

/**
 * Filter all items that will be output in the sitemap.
 *
 * @since 1.0.0
 *
 * @hook simple_google_news_sitemap_data
 * @param {array} $links Array of items to be output.
 * @returns {array} Array of items to be output.
 */
$simple_google_news_sitemap_links = apply_filters( 'simple_google_news_sitemap_data', $simple_google_news_sitemap_links );

// Used for publication name and language.
$simple_google_news_sitemap_publication = get_bloginfo( 'name' );
$simple_google_news_sitemap_language    = get_bloginfo( 'language' );

if ( empty( $simple_google_news_sitemap_links ) ) {
	$simple_google_news_sitemap_links = array();
}

header( 'Content-type: application/xml; charset=UTF-8' );
echo '<?xml version="1.0" encoding="UTF-8"?>';

?>

<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
	<?php
	/**
	 * Add extra data to the start of the sitemap.
	 *
	 * @since 1.0.0
	 * @hook simple_google_news_sitemap_start
	 */
	do_action( 'simple_google_news_sitemap_start' );

	foreach ( $simple_google_news_sitemap_links as $simple_google_news_sitemap_link ) :
		if ( empty( $simple_google_news_sitemap_link['url'] ) || empty( $simple_google_news_sitemap_link['title'] ) ) {
			continue;
		}

		// Remove empty space from the beginning & end of title.
		$simple_google_news_sitemap_title = trim( str_replace( '&nbsp;', ' ', $simple_google_news_sitemap_link['title'] ) );
		?>
		<url>
			<loc><?php echo esc_url( $simple_google_news_sitemap_link['url'] ); ?></loc>
			<news:news>
				<news:publication>
					<news:name><?php echo esc_html( $simple_google_news_sitemap_publication ); ?></news:name>
					<news:language><?php echo esc_html( $simple_google_news_sitemap_language ); ?></news:language>
				</news:publication>

				<news:publication_date><?php echo esc_html( date( DATE_W3C, $simple_google_news_sitemap_link['modified'] ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date -- Uses the same timezone as strtotime() in Sitemap::build(). ?></news:publication_date>
				<news:title><?php echo esc_html( $simple_google_news_sitemap_title ); ?></news:title>
			</news:news>
		</url>
		<?php
	endforeach;

	/**
	 * Add extra data to the end of the sitemap.
	 *
	 * @since 1.0.0
	 * @hook simple_google_news_sitemap_end
	 */
	do_action( 'simple_google_news_sitemap_end' );
	?>
</urlset>
