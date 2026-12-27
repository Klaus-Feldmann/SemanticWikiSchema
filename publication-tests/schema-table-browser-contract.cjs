'use strict';

const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const { JSDOM } = require( '../resources/ext.sws/node_modules/jsdom' );

async function run() {
	const dom = new JSDOM( '<div class="ext-sws-schema-table"></div>', {
		url: 'https://wiki.example/wiki/Test_SWS', runScripts: 'outside-only'
	} );
	const { window } = dom;
	const { document } = window;
	const info = document.createElement( 'div' );
	info.className = 'ext-sws-field-info';
	Object.assign( info.dataset, { schema: 'S11', restPath: '/rest.php', field: 'FK1', option: 'o123' } );
	const table = document.querySelector( '.ext-sws-schema-table' );
	table.before( info );
	const options = [ 'columns=FK1', 'heading=FK1=Klasse' ];
	Object.assign( table.dataset, {
		schema: 'S11', meta: 'id,field-ids', restPath: '/rest.php', options: JSON.stringify( options )
	} );
	const requests = [];
	let userId = 7;
	const requested = [];
	const data = [
		{
			columns: [ { key: 'FK1', label: 'Klasse', page: 'Feld:S11-FK1',
				create: { swsfieldschema: 'S11', swsfieldkey: 'FK1', swsfieldoption: '' } } ],
			rows: [ { id: 'E1', page: 'Vorlage:A', cells: [ [ { text: 'Dokumentation', page: 'Feld:S11-FK1/o123' } ] ] } ],
			nextCursor: 'test-cursor', partial: false, schemaLabel: 'Vorlage',
			filterLabel: { field: 'Quelle', value: 'AufEinWort' }, filterColumn: 'FQ1', filterColumnVisible: false
		},
		{ columns: [], rows: [], nextCursor: 'test-cursor-2', partial: true },
		{
			columns: [ { key: 'FK1', label: 'Klasse' } ],
			rows: [ { id: 'E2', page: 'Vorlage:B', cells: [ [ { text: 'Klasse B', page: 'Feld:S11-FK1/o124',
				create: { swsfieldschema: 'S11', swsfieldkey: 'FK1', swsfieldoption: 'o124' } } ] ] } ],
			nextCursor: null, partial: false
		}
	];
	window.mw = {
		util: { getUrl: ( title, params ) => '/wiki/' + title +
			( params ? '?' + new URLSearchParams( params ) : '' ) },
		config: { get: ( key ) => ( { wgUserId: userId, wgUserLanguage: 'de', wgNamespaceNumber: 7482, wgPageName: 'Feld:S11-FK1/o123' } )[ key ] },
		msg: ( key, ...params ) => [ key, ...params ].join( ' ' ),
		hook: () => ( { add: ( callback ) => callback( {
			find: ( selector ) => ( { addBack: () => ( { each: ( visit ) =>
				document.querySelectorAll( selector ).forEach( ( node ) => visit.call( node ) ) } ) } )
		} ) } )
	};
	window.fetch = async ( url ) => {
		requests.push( url );
		return { ok: true, json: async () => requested.shift() };
	};
	const settled = () => new Promise( ( resolve ) => setImmediate( resolve ) );
	const fieldInfo = { field: 'Klassenzuordnung', fieldLanguage: 'de', description: 'Klasse der Vorlage',
		type: 'Auswahl', option: 'Dokumentation' };
	requested.push( data[ 0 ], fieldInfo, ...data.slice( 1 ) );
	window.eval( fs.readFileSync( path.join( __dirname, '../resources/schemaTable/schemaTable.js' ), 'utf8' ) );
	await settled();
	assert.equal( requests[ 1 ].searchParams.get( 'field' ), 'FK1' );
	assert.equal( requests[ 1 ].searchParams.get( 'option' ), 'o123' );
	assert.match( info.textContent, /Dokumentation Klassenzuordnung Auswahl/ );
	assert.match( info.textContent, /sws-field-label-language de/ );
	const panel = document.querySelector( '.ext-sws-schema-table-field-panel' );
	assert.equal( panel.nextElementSibling, info );
	assert.match( panel.textContent, /Klasse der Vorlage/ );
	assert.equal( panel.querySelector( 'input[type=search]' ).placeholder, 'sws-table-search' );
	assert.equal( table.querySelectorAll( '.ext-sws-schema-table-column-filters input' ).length, 2 );
	assert.deepEqual( JSON.parse( requests[ 0 ].searchParams.get( 'options' ) ), options );
	assert.equal( table.querySelector( 'th:last-child a' ).textContent, 'Klasse (FK1)' );
	assert.equal( requests[ 0 ].searchParams.get( 'limit' ), '50' );
	assert.equal( requests[ 0 ].searchParams.get( 'page' ), 'Feld:S11-FK1/o123' );
	assert.match( table.querySelector( 'caption' ).textContent, /Vorlage \(S11\).*Quelle AufEinWort/ );
	const headerLink = table.querySelector( 'th:last-child a.new' );
	assert.equal( new URL( headerLink.href ).searchParams.get( 'swsfieldkey' ), 'FK1' );
	assert.equal( new URL( headerLink.href ).searchParams.get( 'action' ), 'edit' );
	assert.equal( table.querySelector( 'tbody td:last-child a' ).getAttribute( 'href' ), '/wiki/Feld:S11-FK1/o123' );
	table.querySelector( '.ext-sws-schema-table-nav button:last-child' ).click();
	await settled();
	assert.equal( requests[ 2 ].searchParams.get( 'cursor' ), 'test-cursor' );
	assert.match( table.textContent, /sws-table-partial/ );
	assert.doesNotMatch( table.textContent, /sws-table-empty/ );
	table.querySelector( '.ext-sws-schema-table-nav button:last-child' ).click();
	await settled();
	assert.equal( requests[ 3 ].searchParams.get( 'cursor' ), 'test-cursor-2' );
	const valueLink = table.querySelector( 'tbody td:last-child a.new' );
	const edit = new URL( valueLink.href );
	assert.equal( edit.searchParams.get( 'redlink' ), '1' );
	assert.equal( edit.searchParams.get( 'swsfieldoption' ), 'o124' );
	assert.equal( table.querySelector( '.ext-sws-schema-table-nav button:last-child' ).disabled, true );

	requested.push( data[ 0 ], data[ 0 ], data[ 0 ] );
	table.querySelector( 'th:last-child button' ).click();
	await settled();
	assert.equal( requests[ 4 ].searchParams.get( 'order' ), 'FK1' );
	assert.equal( requests[ 4 ].searchParams.get( 'orderkind' ), 'field' );
	assert.equal( requests[ 4 ].searchParams.get( 'direction' ), 'asc' );
	assert.equal( requests[ 4 ].searchParams.get( 'cursor' ), null );
	assert.equal( table.querySelector( 'th:last-child' ).getAttribute( 'aria-sort' ), 'ascending' );
	table.querySelector( 'th:last-child button' ).click();
	await settled();
	assert.equal( requests[ 5 ].searchParams.get( 'direction' ), 'desc' );
	const size = panel.querySelector( 'select' );
	assert.deepEqual( Array.from( size.options, ( option ) => option.value ), [ '50', '100', '200', '500', '1000' ] );
	size.value = '1000';
	size.dispatchEvent( new window.Event( 'change' ) );
	await settled();
	assert.equal( requests[ 6 ].searchParams.get( 'limit' ), '1000' );
	assert.equal( requests[ 6 ].searchParams.get( 'direction' ), 'desc' );
	assert.equal( requests[ 6 ].searchParams.get( 'cursor' ), null );
	requested.push( { ...data[ 0 ], filterColumnVisible: true } );
	const filter = panel.querySelector( 'input[type=checkbox]' );
	filter.checked = true;
	filter.dispatchEvent( new window.Event( 'change' ) );
	await settled();
	assert.equal( requests[ 7 ].searchParams.get( 'filtercolumn' ), 'show' );
	assert.equal( requests[ 7 ].searchParams.get( 'direction' ), 'desc' );
	assert.equal( filter.checked, true );
	requested.push( data[ 0 ], data[ 0 ] );
	const search = panel.querySelector( 'input[type=search]' );
	search.value = 'Dokumentation';
	panel.querySelector( 'form' ).dispatchEvent( new window.Event( 'submit', { cancelable: true } ) );
	await settled();
	assert.equal( requests[ 8 ].searchParams.get( 'search' ), 'Dokumentation' );
	assert.equal( requests[ 8 ].searchParams.get( 'cursor' ), null );
	assert.equal( requests[ 8 ].searchParams.get( 'order' ), 'FK1' );
	table.querySelector( '.ext-sws-schema-table-nav button:last-child' ).click();
	await settled();
	assert.equal( requests[ 9 ].searchParams.get( 'cursor' ), 'test-cursor' );
	assert.equal( requests[ 9 ].searchParams.get( 'search' ), 'Dokumentation' );
	requested.push( data[ 0 ], data[ 0 ], data[ 2 ] );
	function submitColumn( index, filter ) {
		const input = table.querySelectorAll( '[data-column-filter]' )[ index ];
		input.value = filter;
		input.focus();
		input.dispatchEvent( new window.Event( 'input' ) );
		input.dispatchEvent( new window.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
	}
	submitColumn( 1, 'Dokumentation' );
	await settled();
	assert.deepEqual( JSON.parse( requests[ 10 ].searchParams.get( 'columnfilters' ) ), [ [ 'field', 'FK1', 'Dokumentation' ] ] );
	assert.equal( requests[ 10 ].searchParams.get( 'cursor' ), null );
	assert.equal( document.activeElement.value, 'Dokumentation' );
	submitColumn( 0, 'E1' );
	await settled();
	assert.deepEqual( JSON.parse( requests[ 11 ].searchParams.get( 'columnfilters' ) ), [
		[ 'field', 'FK1', 'Dokumentation' ], [ 'meta', 'id', 'E1' ]
	] );
	table.querySelector( '.ext-sws-schema-table-nav button:last-child' ).click();
	await settled();
	assert.equal( requests[ 12 ].searchParams.get( 'cursor' ), 'test-cursor' );

	function reopen() {
		document.body.replaceChildren();
		const tableMount = document.createElement( 'div' );
		tableMount.className = 'ext-sws-schema-table';
		Object.assign( tableMount.dataset, { schema: 'S11', meta: 'id,field-ids', restPath: '/rest.php',
			options: JSON.stringify( options ) } );
		document.body.append( tableMount );
		requested.push( data[ 0 ] );
		window.eval( fs.readFileSync( path.join( __dirname, '../resources/schemaTable/schemaTable.js' ), 'utf8' ) );
	}
	reopen();
	await settled();
	assert.equal( requests[ 13 ].searchParams.get( 'cursor' ), 'test-cursor' );
	assert.equal( requests[ 13 ].searchParams.get( 'limit' ), '1000' );
	assert.equal( requests[ 13 ].searchParams.get( 'search' ), 'Dokumentation' );
	assert.equal( document.querySelectorAll( '[data-column-filter]' )[ 0 ].value, 'E1' );
	userId = 8;
	reopen();
	await settled();
	assert.equal( requests[ 14 ].searchParams.get( 'limit' ), '50' );
	assert.equal( requests[ 14 ].searchParams.get( 'columnfilters' ), null );
	// Test both wiki modes and the shared classification table renderer.
	async function linkedTable( schema, meta, response ) {
		document.body.replaceChildren();
		const mount = document.createElement( 'div' );
		mount.className = 'ext-sws-schema-table';
		Object.assign( mount.dataset, { schema, meta, restPath: '/rest.php', options: JSON.stringify( [ 'meta=' + meta ] ) } );
		document.body.append( mount );
		requested.push( response );
		window.eval( fs.readFileSync( path.join( __dirname, '../resources/schemaTable/schemaTable.js' ), 'utf8' ) );
		await settled();
		return mount;
	}
	const entityData = { columns: [], rows: [ { id: 'E4314', page: 'Vorlage:00a0cb',
		label: { text: '00a0cb Farbcode', language: 'de' }, cells: [] } ], nextCursor: null };
	for ( const subjectFirst of [ false, true ] ) {
		const mount = await linkedTable( 'S11', 'label,page', { ...entityData, subjectFirst } );
		const links = mount.querySelectorAll( 'tbody a' );
		assert.equal( links.length, 2 );
		assert.equal( links[ 0 ].textContent, '00a0cb Farbcode' );
		assert.equal( links[ 0 ].lang, 'de' );
		assert.equal( links[ 0 ].getAttribute( 'href' ), subjectFirst ? '/wiki/Special:Entity/E4314' :
			'/wiki/Vorlage:00a0cb?action=entities#E4314' );
		assert.equal( links[ 1 ].textContent, 'Vorlage:00a0cb' );
		assert.equal( links[ 1 ].getAttribute( 'href' ), '/wiki/Vorlage:00a0cb' );
		assert.match( mount.querySelector( 'th' ).textContent, /sws-subjects-column-subject/ );
		assert.match( mount.querySelectorAll( 'th' )[ 1 ].textContent, /sws-subjects-column-page/ );
		assert.deepEqual( JSON.parse( mount.querySelectorAll( '[data-column-filter]' )[ 1 ].dataset.columnFilter ), [ 'meta', 'page' ] );
	}
	const legacy = await linkedTable( 'S11', 'label', entityData );
	assert.equal( legacy.querySelectorAll( 'tbody a' ).length, 1 );
	assert.equal( legacy.querySelector( 'tbody a' ).getAttribute( 'href' ), '/wiki/Vorlage:00a0cb?action=entities#E4314' );
	const classifications = await linkedTable( 'Einordnungen', 'label', { columns: [], rows: [ {
		id: 123, page: 'Beispiel', label: { text: 'Beispiel', page: 'Beispiel' }, cells: [] } ], nextCursor: null } );
	assert.equal( classifications.querySelector( 'tbody a' ).getAttribute( 'href' ), '/wiki/Beispiel' );
	assert.match( classifications.querySelector( 'th' ).textContent, /sws-subjects-column-page/ );
	dom.window.close();
	console.log( 'SWS field page and browser table contract OK' );
}

run().catch( ( error ) => {
	console.error( error );
	process.exitCode = 1;
} );
