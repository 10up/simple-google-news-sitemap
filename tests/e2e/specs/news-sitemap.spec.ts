/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { deleteSitemapCache } from '../utils/helpers';

test.describe( 'News sitemap', () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test.afterEach( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
		deleteSitemapCache();
	} );

	test( 'serves recent posts as Google News XML', async ( {
		request,
		requestUtils,
	} ) => {
		const post = await requestUtils.createPost( {
			title: 'Fresh news post',
			status: 'publish',
		} );
		deleteSitemapCache();

		const response = await request.get( '/news-sitemap.xml', {
			maxRedirects: 0,
		} );

		expect( response.status() ).toBe( 200 );
		expect( response.headers()[ 'content-type' ] ).toBe(
			'application/xml; charset=UTF-8'
		);

		const body = await response.text();
		expect( body ).toMatch( /^<\?xml version="1\.0" encoding="UTF-8"\?>/ );
		expect( body ).toContain(
			'xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"'
		);
		expect( body ).toContain( `<loc>${ post.link }</loc>` );
		expect( body ).toContain( '<news:title>Fresh news post</news:title>' );
	} );
} );
