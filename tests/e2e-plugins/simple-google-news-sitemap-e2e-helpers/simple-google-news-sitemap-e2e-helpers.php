<?php
/**
 * Plugin Name: Simple Google News Sitemap E2E Helpers
 * Description: Test-only support plugin for the E2E suite. Keeps the publish ping off the network. Loaded only by .wp-env.test.json.
 * Version: 0.1.0
 *
 * Lives at tests/e2e-plugins/simple-google-news-sitemap-e2e-helpers/simple-google-news-sitemap-e2e-helpers.php.
 * Kept out of the release zip by the /tests entry in .distignore.
 *
 * @package simple-google-news-sitemap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fails requests to www.google.com without touching the network.
 *
 * Publishing a post pings https://www.google.com/ping with the sitemap URL.
 * Failing that request locally keeps the suite off the network. Requests to
 * other hosts pass through.
 *
 * @param false|array|WP_Error $preempt Whether to preempt the request.
 * @param array                $args    Request arguments.
 * @param string               $url     Request URL.
 * @return false|array|WP_Error Error for www.google.com, $preempt otherwise.
 */
function simple_google_news_sitemap_e2e_block_ping( $preempt, $args, $url ) {
	if ( 'www.google.com' !== wp_parse_url( $url, PHP_URL_HOST ) ) {
		return $preempt;
	}

	return new WP_Error( 'e2e_http_blocked', 'Outbound HTTP is blocked in E2E: ' . $url );
}
add_filter( 'pre_http_request', 'simple_google_news_sitemap_e2e_block_ping', 10, 3 );
