( function () {
	'use strict';

	const messages = {
		id: 'sws-table-id',
		label: 'sws-subjects-column-subject',
		page: 'sws-subjects-column-page',
		description: 'sws-table-description',
		language: 'sws-table-language'
	};

	const pageSizes = [ 50, 100, 200, 500, 1000 ];
	const fieldDescriptions = new WeakMap();

	function settingsCookie( container, index ) {
		const identity = JSON.stringify( [
			mw.config.get( 'wgPageName' ), mw.config.get( 'wgUserLanguage' ),
			container.dataset.schema, container.dataset.options, index
		] );
		let hash = 2166136261;
		for ( let i = 0; i < identity.length; i++ ) {
			hash = Math.imul( hash ^ identity.charCodeAt( i ), 16777619 );
		}
		return 'sws-table-' + ( mw.config.get( 'wgUserId' ) || 0 ) + '-' + ( hash >>> 0 ).toString( 36 );
	}

	function savedSettings( name ) {
		try {
			const cookie = document.cookie.split( /;\s*/ ).find( ( part ) => part.startsWith( name + '=' ) );
			return cookie ? JSON.parse( decodeURIComponent( cookie.slice( name.length + 1 ) ) ) : null;
		} catch ( e ) {
			return null;
		}
	}

	function saveSettings( name, view, page, cursors ) {
		try {
			let value = encodeURIComponent( JSON.stringify( { view, page, cursors: cursors.slice( 0, page + 1 ) } ) );
			if ( value.length > 3750 ) {
				value = encodeURIComponent( JSON.stringify( { view, page: 0, cursors: [ '' ] } ) );
			}
			if ( value.length <= 3750 ) {
				document.cookie = name + '=' + value + '; Path=/; Max-Age=2592000; SameSite=Lax' +
					( location.protocol === 'https:' ? '; Secure' : '' );
			}
		} catch ( e ) {
			// Cookies may be unavailable in the browser's privacy settings.
		}
	}

	function restoredView( saved ) {
		const view = saved?.view;
		const order = view?.order;
		return {
			size: pageSizes.includes( view?.size ) ? view.size : 50,
			order: order && [ 'meta', 'field' ].includes( order.kind ) && typeof order.key === 'string' &&
				[ 'asc', 'desc' ].includes( order.direction ) ? order : null,
			filter: [ 'show', 'hide' ].includes( view?.filter ) ? view.filter : null,
			search: typeof view?.search === 'string' ? view.search.slice( 0, 250 ) : '',
			columns: Array.isArray( view?.columns ) ? view.columns.filter( ( entry ) => Array.isArray( entry ) &&
				entry.length === 3 && [ 'meta', 'field' ].includes( entry[ 0 ] ) &&
				typeof entry[ 1 ] === 'string' && typeof entry[ 2 ] === 'string' && entry[ 2 ].length <= 250 ) : []
		};
	}

	function element( tag, text ) {
		const node = document.createElement( tag );
		if ( text !== undefined && text !== null ) {
			node.textContent = text;
		}
		return node;
	}

	function linkFor( target, text ) {
		const link = element( 'a', text );
		if ( target.create ) {
			link.className = 'new';
			link.href = mw.util.getUrl( target.page, {
				action: 'edit',
				redlink: 1,
				swsfieldschema: target.create.swsfieldschema,
				swsfieldkey: target.create.swsfieldkey,
				swsfieldoption: target.create.swsfieldoption
			} );
		} else {
			link.href = mw.util.getUrl( target.page );
		}
		return link;
	}

	function sourceUrl( container ) {
		const { schema, restPath } = container.dataset;
		const url = new URL( restPath.replace( /\/$/, '' ) +
			'/sws/v0/schema-table/' + encodeURIComponent( schema ), document.baseURI );
		url.searchParams.set( 'lang', mw.config.get( 'wgUserLanguage' ) );
		return url;
	}

	async function initializeField( container ) {
		if ( container.dataset.ready ) {
			return;
		}
		container.dataset.ready = 'true';
		try {
			const url = sourceUrl( container );
			url.searchParams.set( 'field', container.dataset.field );
			url.searchParams.set( 'option', container.dataset.option );
			const response = await fetch( url );
			if ( !response.ok ) {
				throw new Error( 'field-info' );
			}
			const data = await response.json();
			const details = element( 'p', data.option === null ?
				mw.msg( 'sws-field-info', data.field, data.type ) :
				mw.msg( 'sws-field-option-info', data.option, data.field, data.type ) );
			if ( data.fieldLanguage ) {
				details.append( ' · ', mw.msg( 'sws-field-label-language', data.fieldLanguage ) );
			}
			container.replaceChildren( details );
			if ( data.description ) {
				const description = fieldDescriptions.get( container );
				if ( description ) {
					description.textContent = data.description;
					description.hidden = false;
				} else {
					container.append( element( 'p', data.description ) );
				}
			}
		} catch ( e ) {
			container.textContent = mw.msg( 'sws-field-info-error' );
		}
	}

	function appendValue( cell, value, showLanguage ) {
		if ( value === null ) {
			return;
		}
		if ( typeof value !== 'object' ) {
			cell.append( typeof value === 'boolean' ?
				mw.msg( value ? 'sws-table-yes' : 'sws-table-no' ) : String( value ) );
			return;
		}

		if ( typeof value.text === 'string' ) {
			const content = value.page ? linkFor( value, value.text ) : element( 'span', value.text );
			if ( value.language ) {
				content.lang = value.language;
				if ( showLanguage ) {
					content.append( ' (' + value.language + ')' );
				}
			}
			cell.append( content );
			if ( value.invalid === true ) {
				cell.append( ' ', element( 'small', mw.msg( 'sws-classifications-bad-value' ) ) );
			}
		} else if ( typeof value.url === 'string' ) {
			const link = element( 'a', value.label || value.url );
			const candidate = /^https?:\/\//i.test( value.url ) ? value.url : 'https://' + value.url;
			try {
				const url = new URL( candidate );
				link.href = url.href;
				cell.append( link );
			} catch ( e ) {
				cell.append( value.label || value.url );
			}
		} else if ( typeof value.page === 'string' ) {
			const link = element( 'a', value.page );
			link.href = mw.util.getUrl( value.page );
			cell.append( link );
		} else if ( typeof value.target === 'string' ) {
			cell.append( value.target );
		} else {
			cell.append( JSON.stringify( value ) );
		}
	}

	function sortButton( column, kind, key, heading, order, onSort ) {
		const active = order && order.kind === kind && order.key === key;
		const direction = active && order.direction === 'asc' ? 'desc' : 'asc';
		const button = element( 'button', active ? ( order.direction === 'asc' ? '▲' : '▼' ) : '↕' );
		button.type = 'button';
		button.className = 'ext-sws-schema-table-sort';
		const label = mw.msg( direction === 'asc' ? 'sws-table-sort-asc' : 'sws-table-sort-desc', heading );
		button.setAttribute( 'aria-label', label );
		button.title = label;
		if ( active ) {
			column.setAttribute( 'aria-sort', order.direction === 'asc' ? 'ascending' : 'descending' );
			button.dataset.activeSort = 'true';
		}
		button.addEventListener( 'click', () => onSort( { kind, key, direction } ) );
		column.append( ' ', button );
	}

	function buildTable( data, metadata, schema, view, onSort, onFilter ) {
		const table = element( 'table' );
		table.className = 'wikitable';
		const name = data.schemaLabel && data.schemaLabel !== schema ? data.schemaLabel + ' (' + schema + ')' : schema;
		const caption = data.filterLabel ?
			mw.msg( 'sws-table-caption-filter', name, data.filterLabel.field, data.filterLabel.value ) : name;
		table.append( element( 'caption', caption ) );
		const thead = table.createTHead();
		const head = thead.insertRow();
		const filters = thead.insertRow();
		filters.className = 'ext-sws-schema-table-column-filters';
		const order = view.order || data.initialOrder;
		function addFilter( kind, key, heading ) {
			const cell = filters.insertCell();
			const input = element( 'input' );
			const token = JSON.stringify( [ kind, key ] );
			input.type = 'search';
			input.maxLength = 250;
			input.dataset.columnFilter = token;
			input.placeholder = mw.msg( 'sws-table-filter-placeholder' );
			input.setAttribute( 'aria-label', mw.msg( 'sws-table-filter-column', heading ) );
			input.value = view.columns.find( ( entry ) => entry[ 0 ] === kind && entry[ 1 ] === key )?.[ 2 ] || '';
			input.addEventListener( 'input', () => onFilter( kind, key, input.value ) );
			input.addEventListener( 'keydown', ( event ) => {
				if ( event.key === 'Enter' && !event.isComposing ) {
					event.preventDefault();
					onFilter( kind, key, input.value, true );
				}
			} );
			cell.append( input );
		}
		const wanted = Object.keys( messages ).filter( ( key ) => metadata.includes( key ) );
		for ( const key of wanted ) {
			const heading = mw.msg( schema === 'Einordnungen' && key === 'label' ?
				'sws-subjects-column-page' : messages[ key ] );
			const column = element( 'th', heading );
			column.scope = 'col';
			sortButton( column, 'meta', key, heading, order, onSort );
			head.append( column );
			addFilter( 'meta', key, heading );
		}
		for ( const field of data.columns ) {
			const heading = metadata.includes( 'field-ids' ) ?
				field.label + ' (' + field.key + ')' : field.label;
			const column = element( 'th', field.page ? undefined : heading );
			if ( field.page ) {
				column.append( linkFor( field, heading ) );
			}
			column.scope = 'col';
			if ( field.description ) {
				column.title = field.description;
			}
			sortButton( column, 'field', field.key, heading, order, onSort );
			head.append( column );
			addFilter( 'field', field.key, heading );
		}
		const body = table.createTBody();
		for ( const entry of data.rows ) {
			const row = body.insertRow();
			for ( const key of wanted ) {
				const cell = row.insertCell();
				if ( key === 'page' ) {
					appendValue( cell, { page: entry.page }, false );
				} else if ( schema !== 'Einordnungen' && ( key === 'id' || key === 'label' ) ) {
					// Same destination as an entity row in the schema view (ADR 33).
					const value = key === 'id' ? { text: entry.id } : entry.label;
					const link = element( 'a', value?.text || entry.id );
					link.href = data.subjectFirst ? mw.util.getUrl( 'Special:Entity/' + entry.id ) :
						mw.util.getUrl( entry.page, { action: 'entities' } ) + '#' + entry.id;
					if ( value?.language ) {
						link.lang = value.language;
						if ( metadata.includes( 'value-languages' ) ) {
							link.append( ' (' + value.language + ')' );
						}
					}
					cell.append( link );
				} else if ( key === 'id' ) {
					const link = element( 'a', entry.id );
					link.href = mw.util.getUrl( entry.page );
					cell.append( link );
				} else {
					appendValue( cell, entry[ key ], metadata.includes( 'value-languages' ) );
				}
			}
			for ( const values of entry.cells ) {
				const cell = row.insertCell();
				for ( const [ index, value ] of values.entries() ) {
					if ( index ) {
						cell.append( element( 'br' ) );
					}
					appendValue( cell, value, metadata.includes( 'value-languages' ) );
				}
			}
		}
		return table;
	}

	function initialize( container, tableIndex ) {
		if ( container.dataset.ready ) {
			return;
		}
		container.dataset.ready = 'true';
		const { schema, meta, options } = container.dataset;
		const metadata = meta ? meta.split( ',' ) : [];
		const cookie = settingsCookie( container, tableIndex );
		const saved = savedSettings( cookie );
		let view = restoredView( saved );
		let draft = view.columns;
		let cursors = [ '' ];
		let page = 0;
		let pending;
		let filterTimer;
		let filterColumn = null;
		let filterVisible = false;
		const status = element( 'p' );
		status.setAttribute( 'role', 'status' );
		const content = element( 'div' );
		content.className = 'ext-sws-schema-table-content';
		const panel = element( 'div' );
		panel.className = 'ext-sws-schema-table-panel';
		const toolbar = element( 'div' );
		const controls = element( 'p' );
		controls.className = 'ext-sws-schema-table-nav';
		const previous = element( 'button', mw.msg( 'sws-table-previous' ) );
		const next = element( 'button', mw.msg( 'sws-table-next' ) );
		const sizeLabel = element( 'label', mw.msg( 'sws-table-page-size' ) + ' ' );
		const sizeSelect = element( 'select' );
		for ( const amount of pageSizes ) {
			const choice = element( 'option', amount );
			choice.value = String( amount );
			sizeSelect.append( choice );
		}
		sizeLabel.append( sizeSelect );
		previous.type = next.type = 'button';
		const filterToggle = element( 'input' );
		filterToggle.type = 'checkbox';
		const filterLabel = element( 'label' );
		filterLabel.append( filterToggle, ' ' + mw.msg( 'sws-table-show-filter-column' ) );
		filterLabel.hidden = true;
		const searchForm = element( 'form' );
		searchForm.className = 'ext-sws-schema-table-search';
		searchForm.setAttribute( 'role', 'search' );
		const searchLabel = element( 'label' );
		searchLabel.className = 'ext-sws-schema-table-search-input';
		const searchInput = element( 'input' );
		const searchButton = element( 'button', mw.msg( 'sws-table-search-submit' ) );
		searchInput.type = 'search';
		searchInput.maxLength = 250;
		searchInput.placeholder = mw.msg( 'sws-table-search' );
		searchInput.setAttribute( 'aria-label', searchInput.placeholder );
		searchInput.value = view.search;
		searchButton.type = 'submit';
		searchLabel.append( searchInput );
		searchForm.append( searchLabel, searchButton );
		toolbar.append( sizeLabel, ' ', filterLabel );
		controls.append( previous, ' ', next );
		panel.append( toolbar, searchForm, status );
		const field = container.previousElementSibling;
		container.removeAttribute( 'aria-live' );
		container.replaceChildren( panel, content, controls );
		if ( mw.config.get( 'wgNamespaceNumber' ) === 7482 &&
			field?.matches( '.ext-sws-field-info' ) && field.dataset.schema === schema
		) {
			const description = element( 'p' );
			description.hidden = true;
			fieldDescriptions.set( field, description );
			panel.prepend( description );
			panel.classList.add( 'ext-sws-schema-table-field-panel' );
			const labels = field.previousElementSibling;
			( labels?.matches( '.ext-sws-field-page-labels' ) ? labels : field ).before( panel );
			container.classList.add( 'ext-sws-schema-table-after-panel' );
		}
		toolbar.hidden = controls.hidden = searchForm.hidden = true;

		function updateControls() {
			previous.disabled = !page;
			next.disabled = !cursors[ page + 1 ];
			sizeSelect.value = String( view.size );
			filterToggle.checked = filterVisible;
		}

		function onFilter( kind, key, value, immediate = false ) {
			draft = draft.filter( ( entry ) => entry[ 0 ] !== kind || entry[ 1 ] !== key );
			if ( value.trim() ) {
				draft.push( [ kind, key, value ] );
			}
			clearTimeout( filterTimer );
			pending?.abort();
			previous.disabled = next.disabled = true;
			const apply = () => load( 0, [ '' ], { ...view, columns: draft } );
			if ( immediate ) {
				apply();
			} else {
				filterTimer = setTimeout( apply, 350 );
			}
		}

		function changeView( changes, focusSort = false ) {
			clearTimeout( filterTimer );
			return load( 0, [ '' ], { ...view, columns: draft, ...changes }, focusSort );
		}

		async function load( index, history, selection, focusSort = false, recovering = false ) {
			pending?.abort();
			const request = new AbortController();
			pending = request;
			previous.disabled = next.disabled = true;
			status.textContent = mw.msg( 'sws-table-loading' );
			try {
				const target = sourceUrl( container );
				if ( options && options !== '[]' ) {
					target.searchParams.set( 'options', options );
				}
				if ( selection.search ) {
					target.searchParams.set( 'search', selection.search );
				}
				if ( selection.columns.length ) {
					target.searchParams.set( 'columnfilters', JSON.stringify( selection.columns ) );
				}
				if ( history[ index ] ) {
					target.searchParams.set( 'cursor', history[ index ] );
				}
				if ( mw.config.get( 'wgNamespaceNumber' ) === 7482 ) {
					target.searchParams.set( 'page', mw.config.get( 'wgPageName' ) );
				}
				target.searchParams.set( 'limit', String( selection.size ) );
				if ( selection.filter !== null ) {
					target.searchParams.set( 'filtercolumn', selection.filter );
				}
				if ( selection.order ) {
					target.searchParams.set( 'orderkind', selection.order.kind );
					target.searchParams.set( 'order', selection.order.key );
					target.searchParams.set( 'direction', selection.order.direction );
				}
				const response = await fetch( target, { signal: request.signal } );
				if ( !response.ok ) {
					const failure = await response.json().catch( () => ( {} ) );
					throw new Error( failure.errorType || ( response.status === 400 ? 'options' : 'request' ) );
				}
				const data = await response.json();
				if ( request.signal.aborted ) {
					return;
				}
				const input = document.activeElement;
				const filterFocus = content.contains( input ) && input.dataset.columnFilter;
				const selectionStart = filterFocus ? input.selectionStart : null;
				const selectionEnd = filterFocus ? input.selectionEnd : null;
				content.replaceChildren();
				if ( data.columns.length || data.rows.length || metadata.length ) {
					content.append( buildTable( data, metadata, schema, selection,
						( chosen ) => changeView( { order: chosen }, true ), onFilter ) );
				}
				if ( !data.rows.length ) {
					content.append( element( 'p', mw.msg( data.partial ? 'sws-table-partial' : 'sws-table-empty' ) ) );
				}
				page = index;
				view = selection;
				draft = selection.columns;
				filterColumn = data.filterColumn ?? null;
				filterVisible = !!data.filterColumnVisible;
				cursors = [ ...history.slice( 0, page + 1 ), data.nextCursor ];
				updateControls();
				saveSettings( cookie, view, page, cursors );
				toolbar.hidden = controls.hidden = searchForm.hidden = false;
				filterLabel.hidden = filterColumn === null;
				status.textContent = mw.msg( 'sws-table-page', page + 1 );
				if ( data.partial && data.rows.length ) {
					status.append( ' ', mw.msg( 'sws-table-partial' ) );
				}
				if ( focusSort ) {
					content.querySelector( '[data-active-sort]' )?.focus();
				} else if ( filterFocus ) {
					const replacement = Array.from( content.querySelectorAll( '[data-column-filter]' ) )
						.find( ( candidate ) => candidate.dataset.columnFilter === filterFocus );
					replacement?.focus();
					if ( replacement && selectionStart !== null ) {
						replacement.setSelectionRange( selectionStart, selectionEnd );
					}
				}
			} catch ( e ) {
				if ( request.signal.aborted ) {
					return;
				}
				if ( recovering && e.message === 'options' ) {
					const fallback = index > 0 ? selection : restoredView( null );
					searchInput.value = fallback.search;
					return load( 0, [ '' ], fallback, false, index > 0 );
				}
				const errorKey = e.message === 'table-order-limit' ? 'sws-table-order-limit' :
					( e.message === 'options' ? 'sws-table-invalid' : 'sws-table-error' );
				status.textContent = mw.msg( errorKey );
				updateControls();
			} finally {
				if ( pending === request ) {
					pending = null;
				}
			}
		}

		searchForm.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			changeView( { search: searchInput.value.trim() } );
		} );
		previous.addEventListener( 'click', () => {
			clearTimeout( filterTimer );
			load( page - 1, cursors, view );
		} );
		next.addEventListener( 'click', () => {
			clearTimeout( filterTimer );
			load( page + 1, cursors, view );
		} );
		sizeSelect.addEventListener( 'change', () => changeView( { size: Number( sizeSelect.value ) } ) );
		filterToggle.addEventListener( 'change', () => {
			const show = filterToggle.checked;
			const sortHiddenField = !show && view.order?.kind === 'field' && view.order.key === filterColumn;
			changeView( {
				order: sortHiddenField ? null : view.order,
				filter: show ? 'show' : 'hide',
				columns: show ? draft : draft.filter( ( [ kind, key ] ) => kind !== 'field' || key !== filterColumn )
			} );
		} );

		const history = Array.isArray( saved?.cursors ) && saved.cursors[ 0 ] === '' &&
			saved.cursors.every( ( cursor ) => typeof cursor === 'string' && cursor.length <= 1000 ) ? saved.cursors : [ '' ];
		const index = Number.isInteger( saved?.page ) && saved.page >= 0 && saved.page < history.length ? saved.page : 0;
		load( index, history, view, false, !!saved );
	}

	mw.hook( 'wikipage.content' ).add( ( $content ) => {
		let index = 0;
		$content.find( '.ext-sws-schema-table' ).addBack( '.ext-sws-schema-table' ).each( function () {
			initialize( this, index++ );
		} );
		$content.find( '.ext-sws-field-info' ).addBack( '.ext-sws-field-info' ).each( function () {
			initializeField( this );
		} );
	} );
}() );
