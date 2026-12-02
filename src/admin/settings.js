import { useState, useEffect, useRef, Fragment } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import {
	Button,
	SelectControl,
	TextControl,
	ToggleControl,
	RadioControl,
	FormTokenField,
} from '@wordpress/components';
import { Icon, percent, people, store, cog, trash, plus } from '@wordpress/icons';
import { __, sprintf } from '@wordpress/i18n';

const TIER_HEX = {
	slate: '#64748b',
	amber: '#d97706',
	purple: '#9333ea',
	blue: '#2563eb',
	emerald: '#059669',
	rose: '#e11d48',
};

export const num = ( val, min, max, float = false ) => {
	const n = float ? parseFloat( val ) : parseInt( val, 10 );
	if ( Number.isNaN( n ) ) {
		return min;
	}
	return Math.min( max, Math.max( min, n ) );
};

const SECTIONS = [
	{ id: 'pricing', label: __( 'Pricing tiers', 'ekmusta' ), icon: people },
	{ id: 'applications', label: __( 'Applications', 'ekmusta' ), icon: percent },
	{ id: 'storefront', label: __( 'Storefront', 'ekmusta' ), icon: store },
	{ id: 'data', label: __( 'Data', 'ekmusta' ), icon: cog },
];

export const Section = ( { id, title, desc, pro, children } ) => (
	<section id={ `ekmusta-s-${ id }` } className="ekmusta-card" data-section={ id }>
		<header className="ekmusta-card__head">
			<div>
				<h2>
					{ title }
					{ pro && <span className="ekmusta-pro-chip">{ __( 'Pro', 'ekmusta' ) }</span> }
				</h2>
				{ desc && <p>{ desc }</p> }
			</div>
		</header>
		<div className="ekmusta-card__body">{ children }</div>
	</section>
);

const TierColor = ( { value, onChange } ) => (
	<div className="ekmusta-dots" role="radiogroup" aria-label={ __( 'Badge colour', 'ekmusta' ) }>
		{ Object.entries( TIER_HEX ).map( ( [ key, hex ] ) => (
			<button
				key={ key }
				type="button"
				role="radio"
				aria-checked={ value === key }
				aria-label={ key }
				className={ `ekmusta-dot ${ value === key ? 'is-on' : '' }` }
				style={ { '--dot': hex } }
				onClick={ () => onChange( key ) }
			/>
		) ) }
	</div>
);

const SettingsPanel = ( { settings, setSetting, config, isPro, onSave, isSaving, savedSnapshot, saveState, pageOptions } ) => {
	const tiers = settings.tiers || [];
	const categories = config.categories || [];
	const catName = ( id ) => categories.find( ( c ) => c.id === id )?.name || `#${ id }`;
	const catByName = ( name ) => categories.find( ( c ) => c.name === name )?.id;
	const money = config.currency || '$';
	const [ active, setActive ] = useState( 'pricing' );
	const bodyRef = useRef( null );

	const dirty = JSON.stringify( settings ) !== savedSnapshot;

	useEffect( () => {
		if ( ! dirty ) {
			return undefined;
		}
		const warn = ( e ) => {
			e.preventDefault();
			e.returnValue = '';
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ dirty ] );

	const setTier = ( index, changes ) =>
		setSetting( 'tiers', tiers.map( ( tier, i ) => ( i === index ? { ...tier, ...changes } : tier ) ) );

	// Highlight the section in view.
	useEffect( () => {
		const nodes = bodyRef.current?.querySelectorAll( '[data-section]' ) || [];
		const observer = new window.IntersectionObserver(
			( entries ) => {
				const top = entries.filter( ( e ) => e.isIntersecting ).sort( ( a, b ) => a.boundingClientRect.top - b.boundingClientRect.top )[ 0 ];
				if ( top ) {
					setActive( top.target.dataset.section );
				}
			},
			{ rootMargin: '-80px 0px -60% 0px' }
		);
		nodes.forEach( ( n ) => observer.observe( n ) );
		return () => observer.disconnect();
	}, [] );

	const go = ( id ) => {
		document.getElementById( `ekmusta-s-${ id }` )?.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		setActive( id );
	};


	const common = {};

	/**
	 * Extra settings sections: [{ after, nav: [{ id, label, icon }], render( ctx ) }].
	 * Ekmusta Pro adds its sections here; the free edition has none.
	 */
	const extra = applyFilters( 'ekmusta.settingsSections', [] );
	const ctx = { settings, setSetting, setTier, config, tiers, categories, catName, catByName, money, Section, num };
	const navItems = SECTIONS.flatMap( ( s ) => [ s, ...extra.filter( ( g ) => g.after === s.id ).flatMap( ( g ) => g.nav || [] ) ] );
	const extraAfter = ( id ) => extra.filter( ( g ) => g.after === id ).map( ( g, i ) => <Fragment key={ `${ id }-${ i }` }>{ g.render( ctx ) }</Fragment> );

	return (
		<form
			className="ekmusta-settings"
			onSubmit={ ( e ) => {
				e.preventDefault();
				onSave();
			} }
		>
			<nav className="ekmusta-settings__nav" aria-label={ __( 'Settings sections', 'ekmusta' ) }>
				{ navItems.map( ( s ) => (
					<button
						key={ s.id }
						type="button"
						className={ active === s.id ? 'is-active' : '' }
						onClick={ () => go( s.id ) }
					>
						<Icon icon={ s.icon } size={ 20 } />
						<span>{ s.label }</span>
					</button>
				) ) }
			</nav>

			<div className="ekmusta-settings__body" ref={ bodyRef }>
				<Section
					id="pricing"
					title={ __( 'Pricing tiers', 'ekmusta' ) }
					desc={ __( 'Each approved account belongs to one tier. Its discount applies to every product unless the product or its category has its own wholesale price.', 'ekmusta' ) }
					{ ...common }
				>
					<div className="ekmusta-tiers">
						{ tiers.map( ( tier, index ) => (
							<div key={ index } className="ekmusta-tier" style={ { '--tier': TIER_HEX[ tier.color ] || TIER_HEX.slate } }>
								<span className="ekmusta-tier__badge">{ tier.label || __( 'New tier', 'ekmusta' ) }</span>
								<TextControl
									__nextHasNoMarginBottom
									label={ __( 'Name', 'ekmusta' ) }
									value={ tier.label }
									onChange={ ( val ) => setTier( index, { label: val } ) }
								/>
								<div className="ekmusta-suffix">
									<TextControl
										__nextHasNoMarginBottom
										label={ __( 'Discount', 'ekmusta' ) }
										type="number"
										min={ 0 }
										max={ 90 }
										value={ tier.discount }
										onChange={ ( val ) => setTier( index, { discount: num( val, 0, 90 ) } ) }
									/>
									<span>%</span>
								</div>
								<div className="ekmusta-tier__color">
									<span className="ekmusta-label">{ __( 'Colour', 'ekmusta' ) }</span>
									<TierColor value={ tier.color || 'slate' } onChange={ ( val ) => setTier( index, { color: val } ) } />
								</div>
								{ ( isPro || tiers.length > 1 ) && (
									<Button
										className="ekmusta-icon-btn"
										icon={ trash }
										label={ __( 'Remove tier', 'ekmusta' ) }
										disabled={ tiers.length <= 1 }
										onClick={ () => setSetting( 'tiers', tiers.filter( ( _, i ) => i !== index ) ) }
									/>
								) }
							</div>
						) ) }
					</div>

					{ isPro ? (
						<Button
							variant="secondary"
							icon={ plus }
							className="ekmusta-add"
							onClick={ () => setSetting( 'tiers', [ ...tiers, { slug: '', label: '', discount: 0, color: 'blue', description: '', tax_exempt: false } ] ) }
						>
							{ __( 'Add tier', 'ekmusta' ) }
						</Button>
					) : (
						<p className="ekmusta-pro-note">
							{ tiers.length > 1 ? __( 'Want to add more tiers for different customers?', 'ekmusta' ) : __( 'Every approved account gets this tier. Want Silver, Gold and Platinum prices for different customers?', 'ekmusta' ) }{ ' ' }
							<a href={ config.upgradeUrl } target="_blank" rel="noreferrer">
								{ __( 'Multiple tiers come with Ekmusta Pro', 'ekmusta' ) }
							</a>
						</p>
					) }

					<div className="ekmusta-grid">
						{ ( isPro || tiers.length > 1 ) && (
							<SelectControl
								__nextHasNoMarginBottom
								label={ __( 'Tier for new accounts', 'ekmusta' ) }
								value={ settings.default_tier }
								options={ tiers.filter( ( t ) => t.slug ).map( ( t ) => ( { value: t.slug, label: t.label } ) ) }
								onChange={ ( val ) => setSetting( 'default_tier', val ) }
							/>
						) }
						<SelectControl
							__nextHasNoMarginBottom
							label={ __( 'Discount is calculated from', 'ekmusta' ) }
							help={ __( 'A wholesale buyer never pays more than the current retail price.', 'ekmusta' ) }
							value={ settings.price_basis }
							options={ [
								{ value: 'regular', label: __( 'The regular price', 'ekmusta' ) },
								{ value: 'active', label: __( 'The current price (including sales)', 'ekmusta' ) },
							] }
							onChange={ ( val ) => setSetting( 'price_basis', val ) }
						/>
						<TextControl
							__nextHasNoMarginBottom
							label={ __( 'Store-wide minimum order (units)', 'ekmusta' ) }
							help={ __( 'For products without their own minimum. 1 means no minimum.', 'ekmusta' ) }
							type="number"
							min={ 1 }
							value={ settings.default_moq }
							onChange={ ( val ) => setSetting( 'default_moq', num( val, 1, 100000 ) ) }
						/>
					</div>
				</Section>

				{ extraAfter( 'pricing' ) }
				{ ! isPro && ! extra.length && (
					<Section id="pro" title={ __( 'More with Ekmusta Pro', 'ekmusta' ) }>
						<p className="ekmusta-pro-note">
							{ __( 'Ekmusta Pro is a separate plugin. It adds more pricing tiers, volume and category pricing, tax-exempt tiers, payment and shipping rules per tier, quick order by SKU or CSV, catalogue import and export, a buyer dashboard with reorder, and your own brand colours.', 'ekmusta' ) }{ ' ' }
							<a href={ config.upgradeUrl } target="_blank" rel="noreferrer">
								{ __( 'See Ekmusta Pro', 'ekmusta' ) }
							</a>
						</p>
					</Section>
				) }

				<Section
					id="applications"
					title={ __( 'Applications', 'ekmusta' ) }
					desc={ __( 'How new wholesale applications are handled.', 'ekmusta' ) }
					{ ...common }
				>
					<div className="ekmusta-grid">
						<TextControl
							__nextHasNoMarginBottom
							label={ __( 'Label for the tax ID field', 'ekmusta' ) }
							value={ settings.tax_id_label }
							onChange={ ( val ) => setSetting( 'tax_id_label', val ) }
						/>
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __( 'Approve new applications automatically', 'ekmusta' ) }
							help={ __( 'Anyone who applies gets wholesale prices straight away. Leave off to review each application.', 'ekmusta' ) }
							checked={ !! settings.auto_approve }
							onChange={ ( val ) => setSetting( 'auto_approve', val ) }
						/>
					</div>
				</Section>

				<Section
					id="storefront"
					title={ __( 'Storefront', 'ekmusta' ) }
					desc={ __( 'Wholesale pages and what shoppers see.', 'ekmusta' ) }
					{ ...common }
				>
					<div className="ekmusta-grid">
						<SelectControl
							__nextHasNoMarginBottom
							label={ __( 'Wholesale catalogue page', 'ekmusta' ) }
							help={ __( 'Linked from the account area and approval emails.', 'ekmusta' ) }
							value={ settings.portal_page_id }
							options={ pageOptions }
							onChange={ ( val ) => setSetting( 'portal_page_id', parseInt( val, 10 ) || 0 ) }
						/>
						<SelectControl
							__nextHasNoMarginBottom
							label={ __( 'Application page', 'ekmusta' ) }
							help={ __( 'The page with the wholesale application form.', 'ekmusta' ) }
							value={ settings.apply_page_id }
							options={ pageOptions }
							onChange={ ( val ) => setSetting( 'apply_page_id', parseInt( val, 10 ) || 0 ) }
						/>
					</div>
					<div className="ekmusta-toggles">
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __( 'Show the order grid on product pages', 'ekmusta' ) }
							checked={ !! settings.show_matrix_on_product }
							onChange={ ( val ) => setSetting( 'show_matrix_on_product', val ) }
						/>
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __( 'Invite other shoppers to apply on product pages', 'ekmusta' ) }
							help={ __( 'A short banner with a link to the application page.', 'ekmusta' ) }
							checked={ !! settings.show_guest_notice }
							onChange={ ( val ) => setSetting( 'show_guest_notice', val ) }
						/>
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __( 'Hide prices from visitors who are not logged in', 'ekmusta' ) }
							help={ __( 'Visitors see "Log in to see prices" and cannot add to cart.', 'ekmusta' ) }
							checked={ !! settings.hide_prices_guests }
							onChange={ ( val ) => setSetting( 'hide_prices_guests', val ) }
						/>
					</div>

					<h3 className="ekmusta-sub">{ __( 'Catalogue bar', 'ekmusta' ) }</h3>
					<p className="ekmusta-muted">{ __( 'The bar at the top of the wholesale catalogue. Choose what it shows.', 'ekmusta' ) }</p>
					<div className="ekmusta-grid">
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Title', 'ekmusta' ) }
							placeholder={ __( 'Wholesale catalogue', 'ekmusta' ) }
							value={ settings.bar_title || '' }
							onChange={ ( val ) => setSetting( 'bar_title', val ) }
						/>
					</div>
					<div className="ekmusta-toggles">
						{ [
							[ 'bar_show_title', __( 'Title', 'ekmusta' ) ],
							[ 'bar_show_search', __( 'Search box', 'ekmusta' ) ],
							[ 'bar_show_totals', __( 'Units in cart and subtotal', 'ekmusta' ) ],
							// Quick order opens the Pro Order by SKU block, so the free edition does not offer it.
							isPro && [ 'bar_show_quick_order', __( 'Quick order button', 'ekmusta' ), __( 'Opens Order by SKU in a popup. Needs the Quick-Order Importer block on the page.', 'ekmusta' ) ],
							[ 'bar_show_checkout', __( 'Go to checkout button', 'ekmusta' ) ],
						].filter( Boolean ).map( ( [ key, label, help ] ) => (
							<ToggleControl
								key={ key }
								__nextHasNoMarginBottom
								label={ label }
								help={ help }
								checked={ settings[ key ] !== false }
								onChange={ ( val ) => setSetting( key, val ) }
							/>
						) ) }
					</div>
				</Section>

				{ extraAfter( 'storefront' ) }

				<Section id="data" title={ __( 'Data', 'ekmusta' ) } { ...common }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Delete all plugin data when the plugin is deleted', 'ekmusta' ) }
						help={ __( 'Off by default, so reinstalling keeps your tiers, prices and accounts.', 'ekmusta' ) }
						checked={ !! settings.delete_data_on_uninstall }
						onChange={ ( val ) => setSetting( 'delete_data_on_uninstall', val ) }
					/>
				</Section>
			</div>

			<div
				className={ `ekmusta-savebar ${ dirty ? 'is-dirty' : '' } ${ saveState?.type === 'error' ? 'is-error' : '' } ${ ! dirty && saveState?.type === 'saved' ? 'is-saved' : '' }` }
				role="status"
				aria-live="polite"
			>
				<span>
					{ saveState?.type === 'error'
						? sprintf(
								/* translators: %s: error message */
								__( 'Not saved: %s', 'ekmusta' ),
								saveState.message
						  )
						: dirty
						? __( 'You have unsaved changes', 'ekmusta' )
						: saveState?.type === 'saved'
						? __( '✓ Settings saved', 'ekmusta' )
						: __( 'All changes saved', 'ekmusta' ) }
				</span>
				<Button variant="primary" type="submit" isBusy={ isSaving } disabled={ isSaving || ! dirty }>
					{ __( 'Save settings', 'ekmusta' ) }
				</Button>
			</div>
		</form>
	);
};

export default SettingsPanel;
