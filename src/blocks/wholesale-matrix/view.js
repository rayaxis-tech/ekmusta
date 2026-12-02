import { store, getContext } from '@wordpress/interactivity';

const formatNumber = ( amount, { decimals, decimalSep, thousandSep } ) => {
	const fixed = Math.abs( amount ).toFixed( decimals );
	const [ whole, fraction ] = fixed.split( '.' );
	const grouped = whole.replace( /\B(?=(\d{3})+(?!\d))/g, thousandSep );
	return fraction ? grouped + decimalSep + fraction : grouped;
};

// Formats with the store's own currency settings, passed from the server.
const formatCurrency = ( amount, currency ) => {
	if ( ! currency ) {
		return String( amount ?? '' );
	}
	const number = formatNumber( Number( amount ) || 0, currency );
	return currency.format.replace( '%1$s', currency.symbol ).replace( '%2$s', number );
};

const fill = ( template, ...values ) =>
	values.reduce(
		( text, value, index ) =>
			text.replace( `%${ index + 1 }$d`, value ).replace( '%d', value ),
		template || ''
	);

const pctText = ( pct ) => String( Math.round( pct * 100 ) / 100 );

// Extra quantity-break discount for the units selected plus those already in the cart.
const breakPct = ( context, units ) =>
	( context.breaks || [] ).reduce(
		( best, b ) => ( units + ( context.inCart || 0 ) >= b.min ? Math.max( best, b.pct ) : best ),
		0
	);

const unitPrice = ( context, row, units ) => {
	const pct = breakPct( context, units );
	return Math.round( ( row?.wholesalePrice || 0 ) * ( 100 - pct ) ) / 100;
};

const { state } = store( 'ekmustaMatrix', {
	state: {
		get hasBreaks() {
			return ( getContext().breaks || [] ).length > 0;
		},
		get activeBreakPct() {
			return breakPct( getContext(), state.totalSelectedUnits );
		},
		get breakStatus() {
			const context = getContext();
			const units = state.totalSelectedUnits + ( context.inCart || 0 );
			const next = ( context.breaks || [] ).find( ( b ) => b.min > units );
			if ( next && units > 0 ) {
				return fill( state.i18n?.breakNext, next.min - units ).replace( '%2$s', pctText( next.pct ) ).replace( '%%', '%' );
			}
			const pct = state.activeBreakPct;
			return pct > 0 ? ( state.i18n?.breakActive || '' ).replace( '%s', pctText( pct ) ).replace( '%%', '%' ) : '';
		},
		get breakLabel() {
			const { item } = getContext();
			return ( state.i18n?.breakLabel || '' )
				.replace( '%1$d', item?.min )
				.replace( '%2$s', pctText( item?.pct || 0 ) )
				.replace( '%%', '%' );
		},
		get isBreakActive() {
			const context = getContext();
			const units = state.totalSelectedUnits + ( context.inCart || 0 );
			const reached = ( context.breaks || [] ).filter( ( b ) => units >= b.min );
			return reached.length > 0 && reached[ reached.length - 1 ].min === context.item?.min;
		},
		get formattedRetail() {
			const { row } = getContext();
			return formatCurrency( row?.retailPrice, state.currency );
		},
		get formattedWholesale() {
			const context = getContext();
			return formatCurrency( unitPrice( context, context.row, state.totalSelectedUnits ), state.currency );
		},
		get totalSelectedUnits() {
			const { rows } = getContext();
			return ( rows || [] ).reduce( ( sum, r ) => sum + ( parseInt( r.quantity, 10 ) || 0 ), 0 );
		},
		get isMoqMet() {
			const { moq } = getContext();
			return state.totalSelectedUnits >= ( moq || 1 );
		},
		get matrixSubtotal() {
			const context = getContext();
			const units = state.totalSelectedUnits;
			const total = ( context.rows || [] ).reduce(
				( sum, r ) => sum + ( parseInt( r.quantity, 10 ) || 0 ) * unitPrice( context, r, units ),
				0
			);
			return total > 0 ? formatCurrency( total, state.currency ) : '';
		},
		get rowHasQty() {
			const { row } = getContext();
			return ( parseInt( row?.quantity, 10 ) || 0 ) > 0;
		},
		get saveLabel() {
			const context = getContext();
			const row = context.row;
			const unit = unitPrice( context, row, state.totalSelectedUnits );
			const pct = row?.retailPrice > 0 ? Math.round( ( 1 - unit / row.retailPrice ) * 100 ) : row?.savePct || 0;
			return fill( state.i18n?.save, pct ).replace( '%%', '%' );
		},
		get formattedLineTotal() {
			const context = getContext();
			const qty = parseInt( context.row?.quantity, 10 ) || 0;
			return qty > 0 ? formatCurrency( qty * unitPrice( context, context.row, state.totalSelectedUnits ), state.currency ) : '—';
		},
		get progressWidth() {
			const { moq } = getContext();
			const pct = Math.min( 100, Math.round( ( state.totalSelectedUnits / ( moq || 1 ) ) * 100 ) );
			return pct + '%';
		},
		get progressLabel() {
			const { moq } = getContext();
			return fill( state.i18n?.progress, state.totalSelectedUnits, moq || 1 );
		},
		get remainingLabel() {
			const { moq } = getContext();
			const left = ( moq || 1 ) - state.totalSelectedUnits;
			return left > 0 ? fill( state.i18n?.remaining, left ) : state.i18n?.met;
		},
		get isButtonDisabled() {
			return state.isSubmitting || state.totalSelectedUnits === 0;
		},
	},
	actions: {
		updateRowQuantity: ( event ) => {
			const context = getContext();
			const val = Math.max( 0, parseInt( event.target.value, 10 ) || 0 );
			context.row.quantity = val;
			context.rowError = '';
			context.rowSuccess = '';
		},
		incrementRow: () => {
			const context = getContext();
			const current = parseInt( context.row.quantity, 10 ) || 0;
			context.row.quantity = current + 1;
			context.rowError = '';
			context.rowSuccess = '';
		},
		decrementRow: () => {
			const context = getContext();
			const current = parseInt( context.row.quantity, 10 ) || 0;
			context.row.quantity = Math.max( 0, current - 1 );
			context.rowError = '';
			context.rowSuccess = '';
		},
		fillMoq: () => {
			const context = getContext();
			if ( ! context.rows || context.rows.length === 0 ) {
				return;
			}
			const needed = Math.max( 0, ( context.moq || 1 ) - state.totalSelectedUnits );
			if ( needed > 0 ) {
				context.rows[ 0 ].quantity = ( parseInt( context.rows[ 0 ].quantity, 10 ) || 0 ) + needed;
			}
			context.rowError = '';
			context.rowSuccess = '';
		},
		addToCart: async () => {
			const context = getContext();
			const totalUnits = state.totalSelectedUnits;

			if ( totalUnits === 0 ) {
				return;
			}

			if ( totalUnits < context.moq ) {
				context.rowError = fill( state.i18n?.moqError, context.moq, totalUnits );
				return;
			}

			const items = context.rows
				.filter( ( r ) => r.quantity > 0 )
				.map( ( r ) => ( {
					product_id: r.productId,
					variation_id: r.variationId,
					quantity: r.quantity,
				} ) );

			state.isSubmitting = true;
			context.rowError = '';
			context.rowSuccess = '';

			try {
				const response = await fetch( state.restUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': state.nonce,
					},
					body: JSON.stringify( { items } ),
				} );

				const data = await response.json();

				if ( ! response.ok || ! data.success ) {
					context.rowError = data.message || state.i18n?.genericError;
					return;
				}

				state.cartCount = data.cart_count;
				state.cartTotal = data.cart_total;
				const addedUnits = ( data.added || [] ).reduce( ( sum, item ) => sum + item.quantity, 0 );
				context.rowSuccess = fill( state.i18n?.added, addedUnits );
				if ( Array.isArray( data.failed ) && data.failed.length > 0 ) {
					context.rowError = data.failed[ 0 ].reason;
				}

				context.inCart = ( context.inCart || 0 ) + addedUnits;
				context.rows.forEach( ( r ) => {
					r.quantity = 0;
				} );

				document.dispatchEvent(
					new CustomEvent( 'wc-blocks_added_to_cart', {
						detail: { preserveCartData: false },
					} )
				);
			} catch ( err ) {
				context.rowError = state.i18n?.networkError;
			} finally {
				state.isSubmitting = false;
			}
		},
	},
} );
