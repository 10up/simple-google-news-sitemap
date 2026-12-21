/**
 * Helpers shared by the E2E specs.
 */

/**
 * External dependencies
 */
import { execFileSync } from 'child_process';

/**
 * Runs a WP-CLI command in the test environment's cli container.
 *
 * @param args WP-CLI arguments, without the leading `wp`.
 * @return The command's standard output.
 */
export function wpCli( args: string[] ): string {
	return execFileSync(
		'npm',
		[ 'run', '--silent', 'wp-env:test', '--', 'run', 'cli', 'wp', ...args ],
		{ encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'pipe' ] }
	);
}

/**
 * Deletes the cached sitemap data, so the next request builds the sitemap
 * from the posts that exist now.
 */
export function deleteSitemapCache() {
	wpCli( [ 'transient', 'delete', 'simple_google_news_sitemap_data' ] );
}
