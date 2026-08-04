/* global npCheckout */
( function () {
	'use strict';

	const CITY_IDS      = [ 'order-np-shipping-city', 'np_city' ];
	const WAREHOUSE_IDS = [ 'order-np-shipping-warehouse', 'np_warehouse' ];

	function apiFetch( url, params ) {
		const qs   = new URLSearchParams( params ).toString();
		const full = qs ? url + '?' + qs : url;
		return fetch( full, { headers: { 'Accept': 'application/json' } } )
			.then( res => res.ok ? res.json() : Promise.reject( res.statusText ) );
	}

	let cityRefMap     = {};
	let currentCityRef = null;
	let cityTimer      = null;
	let warehouseTimer = null;
	let warehouseRequestId = 0;

	function getDatalist( id ) {
		return document.getElementById( id );
	}

	function getInput( ids ) {
		return ids.map( id => document.getElementById( id ) ).find( Boolean );
	}

	function isInput( ids, id ) {
		return ids.includes( id );
	}

	function ensureDatalist( inputId, listId ) {
		const input = document.getElementById( inputId );
		if ( ! input ) return;

		input.setAttribute( 'list', listId );
		input.setAttribute( 'autocomplete', 'off' );
		if ( document.getElementById( listId ) ) return;

		const dl = document.createElement( 'datalist' );
		dl.id    = listId;
		input.parentNode.insertBefore( dl, input.nextSibling );
	}

	function setupDataLists() {
		CITY_IDS.forEach( id => ensureDatalist( id, 'np-cities-datalist' ) );
		WAREHOUSE_IDS.forEach( id => ensureDatalist( id, 'np-warehouses-datalist' ) );
	}

	// Отримати ref міста за назвою (для відновлення після перезавантаження)
	function resolveCityRef( cityName ) {
		if ( ! cityName || currentCityRef ) return Promise.resolve( currentCityRef );
		return apiFetch( npCheckout.restUrl + '/cities', { query: cityName } )
			.then( cities => {
				( cities || [] ).forEach( city => {
					cityRefMap[ city.Description ] = city.Ref;
					cityRefMap[ `${ city.Description } (${ city.AreaDescription || '' })` ] = city.Ref;
				} );
				currentCityRef = cityRefMap[ cityName ] || null;
				return currentCityRef;
			} )
			.catch( () => null );
	}

	// ── City: input ──────────────────────────────────────────────────────────
	document.addEventListener( 'input', e => {
		if ( ! isInput( CITY_IDS, e.target.id ) ) return;

		clearTimeout( cityTimer );
		currentCityRef = null; // місто змінилось
		const query = e.target.value.trim();
		if ( query.length < 2 ) return;

		cityTimer = setTimeout( () => {
			apiFetch( npCheckout.restUrl + '/cities', { query } )
				.then( cities => {
					setupDataLists();
					const dl = getDatalist( 'np-cities-datalist' );
					if ( ! dl ) return;
					dl.innerHTML = '';
					cityRefMap   = {};
					( cities || [] ).forEach( city => {
						const opt   = document.createElement( 'option' );
						const label = `${ city.Description } (${ city.AreaDescription || '' })`;
						opt.value   = label;
						cityRefMap[ label ]            = city.Ref;
						cityRefMap[ city.Description ] = city.Ref;
						dl.appendChild( opt );
					} );
					// Якщо вже є точний збіг — зберігаємо ref
					const ref = cityRefMap[ e.target.value.trim() ];
					if ( ref ) currentCityRef = ref;
				} )
				.catch( () => {} );
		}, 400 );
	} );

	// ── City: change ──────────────────────────────────────────────────────────
	document.addEventListener( 'change', e => {
		if ( ! isInput( CITY_IDS, e.target.id ) ) return;
		const ref = cityRefMap[ e.target.value.trim() ];
		if ( ref ) currentCityRef = ref;
	} );

	// ── Warehouse: input — запит на кожне введення ────────────────────────────
	document.addEventListener( 'input', e => {
		if ( ! isInput( WAREHOUSE_IDS, e.target.id ) ) return;

		clearTimeout( warehouseTimer );
		const input     = e.target;
		const query     = input.value.trim();
		const cityName  = ( getInput( CITY_IDS ) || {} ).value?.trim() || '';
		const requestId = ++warehouseRequestId;

		warehouseTimer = setTimeout( () => {
			resolveCityRef( cityName ).then( ref => {
				if ( ! ref || requestId !== warehouseRequestId ) return;

				apiFetch( npCheckout.restUrl + '/warehouses', { city_ref: ref, query } )
					.then( warehouses => {
						if ( requestId !== warehouseRequestId || input.value.trim() !== query ) return;

						setupDataLists();
						const dl = getDatalist( 'np-warehouses-datalist' );
						if ( ! dl ) return;
						dl.innerHTML = '';
						( warehouses || [] ).forEach( w => {
							const opt = document.createElement( 'option' );
							opt.value = w.Description;
							dl.appendChild( opt );
						} );
					} )
					.catch( () => {} );
			} );
		}, 350 );
	} );

	// ── Ініціалізація при появі полів ────────────────────────────────────────
	document.addEventListener( 'DOMContentLoaded', () => {
		setupDataLists();
		const observer = new MutationObserver( () => {
			if ( getInput( CITY_IDS ) ) setupDataLists();
		} );
		observer.observe( document.body, { childList: true, subtree: true } );
	} );
} )();
