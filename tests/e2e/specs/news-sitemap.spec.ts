/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { deleteSitemapCache } from '../utils/helpers';

const DAY_IN_MS = 24 * 60 * 60 * 1000;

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

	test( 'leaves out posts older than two days', async ( {
		request,
		requestUtils,
	} ) => {
		const recent = await requestUtils.createPost( {
			title: 'Yesterday post',
			status: 'publish',
			date: new Date( Date.now() - DAY_IN_MS ).toISOString(),
		} );
		const old = await requestUtils.createPost( {
			title: 'Three days old post',
			status: 'publish',
			date: new Date( Date.now() - 3 * DAY_IN_MS ).toISOString(),
		} );
		deleteSitemapCache();

		const response = await request.get( '/news-sitemap.xml' );

		expect( response.status() ).toBe( 200 );
		const body = await response.text();
		expect( body ).toContain( `<loc>${ recent.link }</loc>` );
		expect( body ).not.toContain( `<loc>${ old.link }</loc>` );
		expect( body ).not.toContain( 'Three days old post' );
	} );
} );
