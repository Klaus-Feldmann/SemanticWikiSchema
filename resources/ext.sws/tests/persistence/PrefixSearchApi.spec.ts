import { readFileSync } from 'node:fs';
import { afterEach, describe, expect, it, vi } from 'vitest';
const api = new Function( 'module', readFileSync( process.cwd() + '/../prefixSearch/api.js', 'utf8' ) + '\nreturn module.exports;' )( { exports: {} } );
afterEach( () => vi.unstubAllGlobals() );
describe( 'PrefixSearch Action API', () => {
	it( 'resolves the matched redirect and preserves ranking', async () => {
		const get = vi.fn().mockResolvedValue( { query: {
			redirects: [ { index: 1, from: 'Goethe', to: 'Johann Wolfgang von Goethe' } ],
			pages: [ { pageid: 2, ns: 0, title: 'Goethe als Freimaurer', index: 2 },
				{ pageid: 1, ns: 0, title: 'Johann Wolfgang von Goethe', index: 1, description: 'Dichter' } ]
		} } );
		vi.stubGlobal( 'mw', { Api: class { get = get; } } );
		const result = await api.search( 'Goethe', 10, 0 );
		expect( get.mock.calls[ 0 ][ 0 ] ).toMatchObject( { redirects: 1, prop: 'info|pageprops|pageimages|description', gpslimit: 10 } );
		expect( result.map( ( p: { title: string } ) => p.title ) ).toEqual( [ 'Johann Wolfgang von Goethe', 'Goethe als Freimaurer' ] );
		expect( result[ 0 ].redirectFrom ).toBe( 'Goethe' );
	} );
	it.each( [ 0, 14 ] )( 'enforces namespace %s, keeps canonical names and strips display markup', async ( namespace ) => {
		const get = vi.fn().mockResolvedValue( { query: { pages: [
			{ pageid: 1, ns: namespace, title: 'Canonical', index: 1, description: 'Untertitel', thumbnail: { source: 'https://example.org/image.jpg', width: 80, height: 90 }, pageprops: { displaytitle: '<b>Anzeige</b>' } },
			{ pageid: 2, ns: 102, title: 'Wrong' }
		] } } );
		vi.stubGlobal( 'mw', { Api: class { get = get; } } );
				const result = await api.search( 'a', 100, namespace );
		expect( get.mock.calls[ 0 ][ 0 ] ).toMatchObject( { gpsnamespace: namespace, gpslimit: 20 } );
		expect( result ).toHaveLength( 1 );
		expect( result[ 0 ] ).toMatchObject( { title: 'Canonical', displayTitle: 'Anzeige', description: 'Untertitel', thumbnail: { url: 'https://example.org/image.jpg', width: 80, height: 90 } } );
	} );
	it( 'reports failures', async () => {
		vi.stubGlobal( 'mw', { Api: class { get = () => Promise.resolve( { error: { info: 'Denied' } } ); } } );
		await expect( api.search( 'x', 10, 14 ) ).rejects.toThrow( 'Denied' );
	} );
} );

describe( 'Supplemental title substring lookup', () => {
	it( 'finds a Schema by localized label and keeps the canonical ID title', async () => {
		const get = vi.fn().mockResolvedValue( {} );
		const fetch = vi.fn().mockResolvedValue( { ok: true, json: async () => [ {
			pageId: 11, title: 'Schema:S11', url: '/wiki/Schema:S11', identityLanguage: 'de',
			labels: { de: 'Vorlage', en: 'Template' }, descriptions: { de: 'Vorlagenbestand' }
		} ] } );
		vi.stubGlobal( 'fetch', fetch );
		vi.stubGlobal( 'mw', {
			Api: class { get = get; },
			util: { wikiScript: () => '/w/rest.php' },
			config: { get: ( key: string ) => ( {
				wgSWSSchemaNamespace: 7474, wgUserLanguage: 'de', wgSWSPrefixSearchSubstringFallback: false
			} as Record<string, unknown> )[ key ] }
		} );
		expect( await api.search( 'Vorlage', 10, 7474 ) ).toEqual( [ {
			pageId: 11, title: 'Schema:S11', url: '/wiki/Schema:S11',
			displayTitle: 'Vorlage', description: 'Vorlagenbestand'
		} ] );
		expect( fetch ).toHaveBeenCalledWith(
			'/w/rest.php/sws/v0/schema-names/Vorlage?details=1', { credentials: 'same-origin' }
		);
	} );
	it( 'fills slots with title-only substring matches without displacing native results', async () => {
		const get = vi.fn().mockResolvedValueOnce( { query: { pages: [ { pageid: 1, ns: 14, title: 'Kategorie:Wissenschaft' } ] } } )
			.mockResolvedValueOnce( { query: { pages: [ { pageid: 1, ns: 14, title: 'Kategorie:Wissenschaft' }, { pageid: 2, ns: 14, title: 'Kategorie:Sprachwissenschaft' } ] } } );
		vi.stubGlobal( 'mw', { Api: class { get = get; } } );
		const pages = await api.search( 'wissenschaft', 10, 14 );
		expect( pages.map( ( p: { pageId: number } ) => p.pageId ) ).toEqual( [ 1, 2 ] );
		expect( get.mock.calls[ 1 ][ 0 ] ).toMatchObject( { generator: 'search', gsrsearch: 'intitle:/wissenschaft/i', gsrnamespace: 14 } );
	} );
	it( 'does not supplement short terms or an already full list', async () => {
		const get = vi.fn().mockResolvedValue( { query: { pages: [ { pageid: 1, ns: 14, title: 'Kategorie:A' } ] } } );
		vi.stubGlobal( 'mw', { Api: class { get = get; } } );
		await api.search( 'ab', 10, 14 ); expect( get ).toHaveBeenCalledTimes( 1 );
		get.mockClear(); await api.search( 'abc', 1, 14 ); expect( get ).toHaveBeenCalledTimes( 1 );
	} );
	it( 'preserves primary results if regex is disabled or rejected', async () => {
		const get = vi.fn().mockResolvedValueOnce( { query: { pages: [ { pageid: 1, ns: 14, title: 'Kategorie:Original' } ] } } )
			.mockResolvedValueOnce( { warnings: { search: 'regex disabled' }, query: { pages: [ { pageid: 2, ns: 14, title: 'Unrelated' } ] } } );
		vi.stubGlobal( 'mw', { Api: class { get = get; } } );
		expect( ( await api.search( 'abc', 10, 14 ) ).map( ( p: { pageId: number } ) => p.pageId ) ).toEqual( [ 1 ] );
	} );
	it( 'escapes regex punctuation in the input', async () => {
		const get = vi.fn().mockResolvedValue( {} );
		vi.stubGlobal( 'mw', { Api: class { get = get; } } );
		await api.search( 'A.b', 10, 14 );
		expect( get.mock.calls[ 1 ][ 0 ].gsrsearch ).toBe( 'intitle:/A\\.b/i' );
	} );
	it( 'can be disabled independently of the main search', async () => {
		const get = vi.fn().mockResolvedValue( {} );
		vi.stubGlobal( 'mw', { Api: class { get = get; }, config: { get: () => false } } );
		await api.search( 'abc', 10, 14 ); expect( get ).toHaveBeenCalledTimes( 1 );
	} );
} );

describe( 'Ranked SWS description subtitles', () => {
 it( 'uses the processed active rank instead of the native Wikidata description', async () => {
  const get = vi.fn().mockResolvedValue( { query: { pages: [ { pageid: 1, ns: 0, title: 'Person', index: 1, description: 'Wikidata', pageprops: { 'sws-description': 'SHORTDESC oder lokale Wikibase' } } ] } } );
  vi.stubGlobal( 'mw', { Api: class { get = get; } } );
  const result = await api.search( 'P', 10, 0 );
  expect( result[ 0 ].description ).toBe( 'SHORTDESC oder lokale Wikibase' );
  expect( get.mock.calls[ 0 ][ 0 ].ppprop ).toBe( 'displaytitle|sws-description' );
  expect( get ).toHaveBeenCalledTimes( 1 );
 } );
 it( 'keeps the native fallback for pages without a processed SWS description', async () => {
  vi.stubGlobal( 'mw', { Api: class { get = () => Promise.resolve( { query: { pages: [ { pageid: 1, ns: 14, title: 'Kategorie:Person', description: 'Vorhandener Untertitel' } ] } } ); } } );
  expect( ( await api.search( 'P', 10, 14 ) )[ 0 ].description ).toBe( 'Vorhandener Untertitel' );
 } );
} );

describe( 'Optional WBB search description fallback', () => {
 it( 'keeps SWS and native descriptions before WBB and accepts WBB for ordinary pages', async () => {
  const get = vi.fn().mockResolvedValue( { query: { pages: [
   { pageid: 1, ns: 0, index: 1, title: 'SWS', pageprops: { 'sws-description': 'Eigene SWS-Kurzbeschreibung', displaytitle: '<b>Anzeigename</b>' }, description: 'ShortDescription', wbbdescription: 'Wikidata' },
   { pageid: 2, ns: 0, index: 2, title: 'Short', description: 'Eigene Seitenkurzbeschreibung', wbbdescription: 'Wikidata' },
   { pageid: 3, ns: 0, index: 3, title: 'Harmonik', wbbdescription: 'Begriff der Musiktheorie' },
   { pageid: 4, ns: 0, index: 4, title: 'Hierarchie', wbbdescription: 'System von Elementen' },
   { pageid: 5, ns: 0, index: 5, title: 'No source' }
  ] } } );
  vi.stubGlobal( 'mw', { Api: class { get = get; }, config: { get: ( key: string ) => key === 'wgWBBSearchDescriptions' } } );
  const result = await api.search( 'x', 10, 0 );
  expect( get.mock.calls[ 0 ][ 0 ].prop ).toBe( 'info|pageprops|pageimages|description|wbbdescription' );
  expect( result.map( ( p: { description?: string } ) => p.description ) ).toEqual( [ 'Eigene SWS-Kurzbeschreibung', 'Eigene Seitenkurzbeschreibung', 'Begriff der Musiktheorie', 'System von Elementen', undefined ] );
  expect( result[ 0 ].displayTitle ).toBe( 'Anzeigename' );
  expect( get ).toHaveBeenCalledTimes( 1 );
 } );
 it( 'preserves native query compatibility if WBB is absent or older', async () => {
  const get = vi.fn().mockResolvedValue( { query: { pages: [ { pageid: 1, ns: 0, title: 'Existing', description: 'Native' } ] } } );
  vi.stubGlobal( 'mw', { Api: class { get = get; }, config: { get: () => undefined } } );
  expect( ( await api.search( 'x', 10, 0 ) )[ 0 ].description ).toBe( 'Native' );
  expect( get.mock.calls[ 0 ][ 0 ].prop ).toBe( 'info|pageprops|pageimages|description' );
 } );
 it( 'requests WBB on both the primary and supplemental search', async () => {
  const get = vi.fn().mockResolvedValueOnce( { query: { pages: [] } } ).mockResolvedValueOnce( { query: { pages: [ { pageid: 1, ns: 0, title: 'Supplement', wbbdescription: 'Fallback' } ] } } );
  vi.stubGlobal( 'mw', { Api: class { get = get; }, config: { get: ( key: string ) => key === 'wgWBBSearchDescriptions' ? true : undefined } } );
  expect( ( await api.search( 'abc', 10, 0 ) )[ 0 ].description ).toBe( 'Fallback' );
  expect( get.mock.calls[ 0 ][ 0 ].prop ).toContain( '|wbbdescription' );
  expect( get.mock.calls[ 1 ][ 0 ].prop ).toContain( '|wbbdescription' );
 } );
} );
