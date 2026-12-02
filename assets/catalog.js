/**
 * Ekmusta wholesale catalogue: quick-order popup, list/grid toggle, sticky bar and live search.
 * Loaded by includes/CatalogView.php (wp_enqueue_script). Strings come from ekmustaCatalog.
 */
( function () {
var L = window.ekmustaCatalog || {};
// Quick order: the Order by SKU box opens in a popup from a button in the catalogue bar.
// Runs before the block scripts start, so the box keeps working after the move.
// Without JavaScript the box simply stays where it was placed on the page.
( function () {
	var card = document.querySelector( '.ekmusta-sku-importer-card' );
	var bar = document.querySelector( '.ekmusta-sticky-order-bar' );
	if ( ! card || ! bar || typeof HTMLDialogElement === 'undefined' || bar.classList.contains( 'ekmusta-bar-hide-quick-order' ) ) { return; }
	var dialog = document.createElement( 'dialog' );
	dialog.className = 'ekmusta-quick-order-dialog';
	dialog.setAttribute( 'aria-label', L.quickOrder );
	var close = document.createElement( 'button' );
	close.type = 'button';
	close.className = 'ekmusta-quick-order-close';
	close.setAttribute( 'aria-label', L.close );
	close.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>';
	// Spacers that only separated the box from the catalogue are no longer needed.
	[ card.previousElementSibling, card.nextElementSibling ].forEach( function ( el ) {
		if ( el && el.classList.contains( 'wp-block-spacer' ) ) { el.style.display = 'none'; }
	} );
	var slot = card.parentNode;
	slot.removeChild( card );
	// If the box sat alone in a wrapper, collapse the empty wrapper too.
	if ( slot && slot !== document.body && ! slot.children.length && ! slot.textContent.trim() ) { slot.style.display = 'none'; }
	document.documentElement.classList.add( 'ekmusta-has-quick-order' );
	dialog.appendChild( close );
	dialog.appendChild( card );
	document.body.appendChild( dialog );

	var open = document.createElement( 'button' );
	open.type = 'button';
	open.className = 'ekmusta-quick-order-open';
	open.setAttribute( 'aria-haspopup', 'dialog' );
	open.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg><span></span>';
	open.lastChild.textContent = L.quickOrder;
	var checkout = bar.querySelector( '.wp-block-buttons, .wp-block-button' );
	if ( checkout ) { checkout.parentNode.insertBefore( open, checkout ); } else { bar.appendChild( open ); }

	function show() {
		if ( ! dialog.open ) { dialog.showModal(); }
		var field = dialog.querySelector( 'textarea' );
		if ( field && ! field.closest( '[hidden]' ) ) { field.focus(); }
	}
	open.addEventListener( 'click', show );
	close.addEventListener( 'click', function () { dialog.close(); } );
	// A click on the dimmed backdrop closes it too.
	dialog.addEventListener( 'click', function ( e ) { if ( e.target === dialog ) { dialog.close(); } } );
	// Links to "#quick-order" (for example a theme header button) open the popup.
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[href$="#quick-order"]' );
		if ( a && a.pathname === window.location.pathname ) { e.preventDefault(); show(); }
	} );
	if ( window.location.hash === '#quick-order' ) { show(); }
} )();

( function () {
	var KEY = 'ekmusta-catalog-view';
	function apply( view ) {
		document.querySelectorAll( '.ekmusta-catalog-list' ).forEach( function ( list ) {
			list.classList.toggle( 'is-grid', view === 'grid' );
		} );
		document.querySelectorAll( '.ekmusta-view-toggle button' ).forEach( function ( btn ) {
			btn.setAttribute( 'aria-pressed', btn.dataset.view === view ? 'true' : 'false' );
		} );
	}
	// Sticky catalogue bar: sit just below whatever is fixed or sticky at the top of the page
	// (admin bar, a sticky theme header), on any theme and with the admin bar on or off.
	function stickyTop() {
		var top = 0;
		var bar = document.getElementById( 'wpadminbar' );
		if ( bar && getComputedStyle( bar ).position === 'fixed' ) {
			top = bar.getBoundingClientRect().bottom;
		}
		var probe = document.elementFromPoint( Math.round( window.innerWidth / 2 ), Math.round( top + 2 ) );
		for ( var el = probe; el && el !== document.body; el = el.parentElement ) {
			if ( el.closest( '.ekmusta-sticky-order-bar' ) ) { break; }
			var pos = getComputedStyle( el ).position;
			if ( pos === 'fixed' || pos === 'sticky' ) {
				var r = el.getBoundingClientRect();
				if ( r.top <= top + 2 && r.bottom > top ) { top = r.bottom; }
				break;
			}
		}
		document.documentElement.style.setProperty( '--ekmusta-sticky-top', Math.max( 0, Math.round( top ) ) + 'px' );
		// The category list sticks just below the catalogue bar, whatever its height.
		var order = document.querySelector( '.ekmusta-sticky-order-bar' );
		if ( order ) {
			document.documentElement.style.setProperty( '--ekmusta-bar-h', Math.round( order.getBoundingClientRect().height ) + 'px' );
			// Stuck to the top: themes can style that state (for example, cover the gap above it).
			var stuckAt = parseFloat( getComputedStyle( order ).top ) || 0;
			order.classList.toggle( 'is-stuck', order.getBoundingClientRect().top <= stuckAt + 1 && window.scrollY > 0 );
		}
	}
	stickyTop();
	window.addEventListener( 'resize', stickyTop );
	window.addEventListener( 'scroll', function () { window.requestAnimationFrame( stickyTop ); }, { passive: true } );

	// Grid view: products with several options get a "Choose sizes" button that opens their rows.
				var label = L.chooseOptions;
	document.querySelectorAll( '.ekmusta-catalog-list .ekmusta-matrix-wrapper' ).forEach( function ( w ) {
		var rows = w.querySelectorAll( '.ekmusta-matrix-row:not(.ekmusta-matrix-row--head)' );
		var table = w.querySelector( '.ekmusta-matrix-rows' );
		if ( rows.length < 2 || ! table || w.querySelector( '.ekmusta-sizes-toggle' ) ) { return; }
		w.classList.add( 'has-options' );
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'ekmusta-sizes-toggle';
		btn.textContent = label.replace( '%d', rows.length );
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.addEventListener( 'click', function () {
			var open = w.classList.toggle( 'is-open' );
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
		table.parentNode.insertBefore( btn, table );
	} );

	// Live filter: rows on this page narrow down as the buyer types; Enter searches the whole catalogue.
	document.querySelectorAll( 'form[data-ekmusta-catalog-search] input[name="q"]' ).forEach( function ( input ) {
		var rows = Array.prototype.slice.call( document.querySelectorAll( '.ekmusta-catalog-list > li' ) );
		var index = rows.map( function ( li ) { return li.textContent.toLowerCase().replace( /\s+/g, ' ' ); } );
		var pager = document.querySelectorAll( '.wp-block-query-pagination' );
		var list = document.querySelector( '.ekmusta-catalog-list' );
		var hint = document.createElement( 'div' );
		hint.className = 'ekmusta-live-hint';
		hint.hidden = true;
		if ( list ) { list.parentNode.insertBefore( hint, list ); }
		var applied = input.value.trim().toLowerCase();
		var timer = 0;
		var query = list ? list.closest( '.wp-block-query' ) : null;
		var loading = function () {
			if ( ! query || query.classList.contains( 'ekmusta-is-loading' ) ) { return; }
			query.classList.add( 'ekmusta-is-loading' );
			query.setAttribute( 'aria-busy', 'true' );
			// Hold the search box while results load (readonly keeps the value in the request).
			input.readOnly = true;
			input.closest( 'form' ).classList.add( 'is-busy' );
			// Skeleton rows in place of the results, shaped like the current view.
			var grid = list.classList.contains( 'is-grid' );
			var count = Math.max( 3, Math.min( grid ? 6 : 4, rows.length || 4 ) );
			var sk = document.createElement( 'div' );
			sk.className = 'ekmusta-skeleton' + ( grid ? ' is-grid' : '' );
			sk.setAttribute( 'role', 'status' );
			var label = document.createElement( 'span' );
			label.className = 'screen-reader-text';
			label.textContent = L.searching;
			sk.appendChild( label );
			var row = '<div class="ekmusta-skeleton__row"><div class="ekmusta-skeleton__info"><i class="ekmusta-sk ekmusta-sk--img"></i><div class="ekmusta-skeleton__lines"><i class="ekmusta-sk ekmusta-sk--title"></i><i class="ekmusta-sk ekmusta-sk--chip"></i><i class="ekmusta-sk ekmusta-sk--chip ekmusta-sk--short"></i></div></div><div class="ekmusta-skeleton__panel"><i class="ekmusta-sk ekmusta-sk--bar"></i><div class="ekmusta-skeleton__buy"><i class="ekmusta-sk ekmusta-sk--price"></i><i class="ekmusta-sk ekmusta-sk--qty"></i></div><i class="ekmusta-sk ekmusta-sk--btn"></i></div></div>';
			for ( var n = 0; n < count; n++ ) { sk.insertAdjacentHTML( 'beforeend', row ); }
			list.parentNode.insertBefore( sk, list );
		};
		if ( input.form ) { input.form.addEventListener( 'submit', loading ); }
		// Back/forward cache: drop the overlay if the page is restored.
		window.addEventListener( 'pageshow', function () {
			if ( ! query ) { return; }
			query.classList.remove( 'ekmusta-is-loading' );
			query.removeAttribute( 'aria-busy' );
			query.querySelectorAll( '.ekmusta-skeleton' ).forEach( function ( el ) { el.remove(); } );
			input.readOnly = false;
			if ( input.form ) { input.form.classList.remove( 'is-busy' ); }
		} );
		var msgSome = L.msgSome;
		var msgNone = L.msgNone;
		input.addEventListener( 'input', function () {
			var q = input.value.trim().toLowerCase();
			var shown = 0;
			rows.forEach( function ( li, i ) {
				li.hidden = q !== '' && index[ i ].indexOf( q ) === -1;
				if ( ! li.hidden ) { shown++; }
			} );
			// Typed but not searched yet: the page numbers belong to the old list, so hide them until Enter.
			var typing = q !== applied && q.length >= L.minLength;
			pager.forEach( function ( el ) { el.hidden = typing; } );
			hint.hidden = ! typing || q === '';
			hint.textContent = shown ? msgSome : msgNone;
			// After a short pause, search the whole catalogue so the list and page numbers match.
			clearTimeout( timer );
			if ( q !== applied && ( q.length >= L.minLength || q === '' ) && input.form ) {
				timer = setTimeout( function () {
					if ( q === '' ) { loading(); window.location.href = input.form.action; return; }
					if ( input.form.requestSubmit ) { input.form.requestSubmit(); } else { input.form.submit(); }
				}, 3000 );
			}
		} );
	} );

	var saved = 'list';
	try { saved = localStorage.getItem( KEY ) || 'list'; } catch ( e ) {}
	apply( saved );
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '.ekmusta-view-toggle button' );
		if ( ! btn ) { return; }
		apply( btn.dataset.view );
		try { localStorage.setItem( KEY, btn.dataset.view ); } catch ( err ) {}
	} );
} )();

} )();
