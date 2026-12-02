import { createRoot, useState, useEffect, useMemo } from '@wordpress/element';
import { DataViews, filterSortAndPaginate } from '@wordpress/dataviews/wp';
import {
	Button,
	Modal,
	SelectControl,
	TextControl,
	ToggleControl,
	Notice,
	Flex,
	FlexItem,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';
import SettingsPanel from './settings';
import './style.scss';
import './settings.scss';

const DEFAULT_VIEW = {
	type: 'table',
	search: '',
	page: 1,
	perPage: 10,
	sort: {
		field: 'company_name',
		direction: 'asc',
	},
	fields: [ 'company_name', 'email', 'tax_id', 'status', 'tier', 'discount_pct' ],
	filters: [],
};

const PAGE_SIZE = 200;

const formatMoney = ( amount, currency ) => {
	if ( ! currency ) {
		return String( Math.round( amount ) );
	}
	const fixed = Math.abs( Number( amount ) || 0 ).toFixed( amount >= 1000 ? 0 : currency.decimals );
	const [ whole, fraction ] = fixed.split( '.' );
	const grouped = whole.replace( /\B(?=(\d{3})+(?!\d))/g, currency.thousandSep );
	const number = fraction ? grouped + currency.decimalSep + fraction : grouped;
	return currency.format.replace( '%1$s', currency.symbol ).replace( '%2$s', number );
};
const MAX_PAGES = 10;

const STATUS_LABELS = {
	approved: __( 'Approved', 'ekmusta' ),
	pending: __( 'Pending review', 'ekmusta' ),
	rejected: __( 'Rejected', 'ekmusta' ),
};

const slugify = ( text ) =>
	String( text )
		.toLowerCase()
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-+|-+$/g, '' );

const WholesaleAdminApp = () => {
	const [ activeTab, setActiveTab ] = useState( 'accounts' );
	const [ rawData, setRawData ] = useState( [] );
	const [ isTruncated, setIsTruncated ] = useState( false );
	const [ isLoading, setIsLoading ] = useState( true );
	const [ view, setView ] = useState( DEFAULT_VIEW );
	const [ notice, setNotice ] = useState( null );
	const [ editingItem, setEditingItem ] = useState( null );
	const [ selectedTier, setSelectedTier ] = useState( '' );
	const [ settings, setSettings ] = useState( null );
	const [ isSavingSettings, setIsSavingSettings ] = useState( false );
	const [ savedSnapshot, setSavedSnapshot ] = useState( '' );
	const [ insights, setInsights ] = useState( null );
	const [ saveState, setSaveState ] = useState( null );

	const config = window.ekmustaAdminConfig || { pages: [], myAccUrl: '' };
	const money = ( amount ) => formatMoney( amount, insights?.currency );
	const isPro = !! config.isPro;

	/**
	 * Extra tabs: [{ id, label, render }]. Pro adds "Import / export" here.
	 */
	const extraTabs = applyFilters( 'ekmusta.adminTabs', [], { config } );
	const proTabs = extraTabs;
	const tiers = settings?.tiers || [];

	const fetchAccounts = async () => {
		setIsLoading( true );
		try {
			let all = [];
			let page = 1;
			let truncated = false;
			// The list is filtered and sorted in the browser, so load it in pages.
			for ( ;; ) {
				const batch = await apiFetch( {
					path: `/ekmusta/v1/accounts?per_page=${ PAGE_SIZE }&page=${ page }`,
				} );
				all = all.concat( batch );
				if ( batch.length < PAGE_SIZE ) {
					break;
				}
				if ( page >= MAX_PAGES ) {
					truncated = true;
					break;
				}
				page++;
			}
			setRawData( all );
			setIsTruncated( truncated );
		} catch ( error ) {
			setNotice( { status: 'error', message: error.message } );
		} finally {
			setIsLoading( false );
		}
	};

	const fetchSettings = async () => {
		try {
			const loaded = await apiFetch( { path: '/ekmusta/v1/settings' } );
			setSettings( loaded );
			setSavedSnapshot( JSON.stringify( loaded ) );
		} catch ( error ) {
			setNotice( { status: 'error', message: error.message } );
		}
	};

	useEffect( () => {
		fetchSettings();
		fetchAccounts();
		apiFetch( { path: '/ekmusta/v1/insights' } ).then( setInsights ).catch( () => {} );
	}, [] );

	const updateAccounts = async ( ids, payload, successMessage ) => {
		setIsLoading( true );
		try {
			await apiFetch( {
				path: '/ekmusta/v1/accounts',
				method: 'POST',
				data: { ids, ...payload },
			} );
			await fetchAccounts();
			setNotice( { status: 'success', message: successMessage } );
		} catch ( error ) {
			setNotice( { status: 'error', message: error.message } );
			setIsLoading( false );
		}
	};

	const handleSaveSettings = async () => {
		setIsSavingSettings( true );
		try {
			const payload = {
				...settings,
				tiers: settings.tiers.map( ( tier ) => ( {
					...tier,
					slug: tier.slug || slugify( tier.label ),
				} ) ),
			};
			const saved = await apiFetch( {
				path: '/ekmusta/v1/settings',
				method: 'POST',
				data: payload,
			} );
			setSettings( saved );
			setSavedSnapshot( JSON.stringify( saved ) );
			setSaveState( { type: 'saved' } );
			window.setTimeout( () => setSaveState( ( cur ) => ( cur?.type === 'saved' ? null : cur ) ), 4000 );
			await fetchAccounts();
			setNotice( {
				status: 'success',
				message: __( 'Settings saved.', 'ekmusta' ),
			} );
		} catch ( error ) {
			setSaveState( { type: 'error', message: error.message } );
			setNotice( { status: 'error', message: error.message } );
		} finally {
			setIsSavingSettings( false );
		}
	};

	const setSetting = ( key, value ) => setSettings( { ...settings, [ key ]: value } );

	const kpis = useMemo(
		() => ( {
			total: rawData.length,
			approved: rawData.filter( ( a ) => a.status === 'approved' ).length,
			pending: rawData.filter( ( a ) => a.status === 'pending' ).length,
		} ),
		[ rawData ]
	);

	const tierOptions = useMemo(
		() =>
			tiers.map( ( tier ) => ( {
				value: tier.slug,
				/* translators: 1: tier name, 2: discount percentage */
				label: sprintf( __( '%1$s (%2$d%% off)', 'ekmusta' ), tier.label, tier.discount ),
			} ) ),
		[ tiers ]
	);

	const fields = useMemo(
		() => [
			{
				id: 'company_name',
				label: __( 'Company', 'ekmusta' ),
				enableGlobalSearch: true,
				enableSorting: true,
				render: ( { item } ) => (
					<div className="ekmusta-company-cell">
						<strong>{ item.company_name }</strong>
						{ item.username && (
							<span className="ekmusta-username-sub">@{ item.username }</span>
						) }
					</div>
				),
			},
			{
				id: 'email',
				label: __( 'Email', 'ekmusta' ),
				enableGlobalSearch: true,
			},
			{
				id: 'tax_id',
				label: settings?.tax_id_label || __( 'Tax ID', 'ekmusta' ),
				enableGlobalSearch: true,
				render: ( { item } ) => <code className="ekmusta-tax-code">{ item.tax_id || '—' }</code>,
			},
			{
				id: 'status',
				label: __( 'Status', 'ekmusta' ),
				enableSorting: true,
				elements: Object.entries( STATUS_LABELS ).map( ( [ value, label ] ) => ( { value, label } ) ),
				render: ( { item } ) => (
					<span className={ `ekmusta-badge ekmusta-badge--${ item.status }` }>
						{ STATUS_LABELS[ item.status ] || item.status }
					</span>
				),
			},
			{
				id: 'tier',
				label: __( 'Pricing tier', 'ekmusta' ),
				enableSorting: true,
				elements: tierOptions,
				render: ( { item } ) => (
					<span className={ `ekmusta-tier-pill ekmusta-tier-pill--${ item.tier }` }>{ item.tier_label }</span>
				),
			},
			{
				id: 'discount_pct',
				label: __( 'Discount', 'ekmusta' ),
				enableSorting: true,
				render: ( { item } ) => (
					<strong className="ekmusta-discount-pill">{ item.discount_pct }%</strong>
				),
			},
		],
		[ settings, tierOptions ]
	);

	const actions = useMemo(
		() => [
			{
				id: 'approve-account',
				label: __( 'Approve', 'ekmusta' ),
				isPrimary: true,
				supportsBulk: true,
				isEligible: ( item ) => item.status !== 'approved',
				callback: ( items ) =>
					updateAccounts(
						items.map( ( item ) => item.id ),
						{ status: 'approved' },
						__( 'Accounts approved.', 'ekmusta' )
					),
			},
			{
				id: 'assign-tier',
				label: __( 'Change pricing tier', 'ekmusta' ),
				supportsBulk: false,
				callback: ( [ item ] ) => {
					setEditingItem( item );
					setSelectedTier( item.tier );
				},
			},
			{
				id: 'reject-account',
				label: __( 'Reject or revoke', 'ekmusta' ),
				isDestructive: true,
				supportsBulk: true,
				isEligible: ( item ) => item.status !== 'rejected',
				callback: ( items ) =>
					updateAccounts(
						items.map( ( item ) => item.id ),
						{ status: 'rejected' },
						__( 'Wholesale access removed.', 'ekmusta' )
					),
			},
		],
		[]
	);

	const { data: processedData, paginationInfo } = useMemo(
		() => filterSortAndPaginate( rawData, view, fields ),
		[ rawData, view, fields ]
	);

	const pageOptions = [
		{ value: 0, label: __( '— Not set —', 'ekmusta' ) },
		...( config.pages || [] ).map( ( page ) => ( { value: page.id, label: page.title } ) ),
	];

	const portalPage = ( config.pages || [] ).find( ( p ) => p.id === settings?.portal_page_id && p.url );
	const applyPage = ( config.pages || [] ).find( ( p ) => p.id === settings?.apply_page_id && p.url );

	return (
		<div className="ekmusta-admin-shell">
			<div className="ekmusta-admin-hero">
				<div className="ekmusta-admin-hero__left">
					<div className="ekmusta-admin-logo">
						<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
							<defs>
								<linearGradient id="ekmusta-admin-g" x1="4" y1="2" x2="28" y2="30" gradientUnits="userSpaceOnUse">
									<stop offset="0" stopColor="#4277ff" />
									<stop offset="1" stopColor="#2b2fcf" />
								</linearGradient>
							</defs>
							<rect width="32" height="32" rx="8" fill="url(#ekmusta-admin-g)" />
							<path d="M8.5 25A1.5 1.5 0 0 1 7 23.5V19.9a1.5 1.5 0 0 1 1.5-1.5h4.3v-4a1.5 1.5 0 0 1 1.5-1.5h4.3v-4A1.5 1.5 0 0 1 20.1 7.4h3.4A1.5 1.5 0 0 1 25 8.9v14.6a1.5 1.5 0 0 1-1.5 1.5z" fill="#fff" />
							<path d="M12.8 18.4V25M18.6 12.9V25" stroke="#2b2fcf" strokeOpacity=".18" strokeWidth="1" />
						</svg>
					</div>
					<div>
						<div className="ekmusta-admin-title-row">
							<h1>{ __( 'Ekmusta', 'ekmusta' ) }</h1>
							{ config.version && <span className="ekmusta-version-pill">v{ config.version }</span> }
						</div>
						<p>{ __( 'Wholesale accounts, tier pricing and minimum order quantities.', 'ekmusta' ) }</p>
					</div>
				</div>
				<div className="ekmusta-admin-hero__actions">
					{ portalPage && (
						<Button
							variant="secondary"
							href={ portalPage.url }
							target="_blank"
							rel="noreferrer"
						>
							{ __( 'View Wholesale Portal ↗', 'ekmusta' ) }
						</Button>
					) }
					{ applyPage && (
						<Button
							variant="secondary"
							href={ applyPage.url }
							target="_blank"
							rel="noreferrer"
						>
							{ __( 'Registration Form ↗', 'ekmusta' ) }
						</Button>
					) }
				</div>
			</div>

			<div className="ekmusta-kpi-grid">
				<div className="ekmusta-kpi-card ekmusta-kpi-card--brand">
					<span className="ekmusta-kpi-label">{ __( 'Wholesale revenue', 'ekmusta' ) }</span>
					<strong className="ekmusta-kpi-value">{ insights ? money( insights.revenue ) : '—' }</strong>
					<span className="ekmusta-kpi-sub">
						{ insights && insights.previous > 0 && (
							<em className={ insights.revenue >= insights.previous ? 'is-up' : 'is-down' }>
								{ insights.revenue >= insights.previous ? '▲' : '▼' }{ ' ' }
								{ Math.abs( Math.round( ( insights.revenue / insights.previous - 1 ) * 100 ) ) }%
							</em>
						) }{ ' ' }
						{ __( 'Last 30 days', 'ekmusta' ) }
					</span>
				</div>
				<div className="ekmusta-kpi-card ekmusta-kpi-card--purple">
					<span className="ekmusta-kpi-label">{ __( 'Wholesale orders', 'ekmusta' ) }</span>
					<strong className="ekmusta-kpi-value">{ insights ? insights.orders : '—' }</strong>
					<span className="ekmusta-kpi-sub">
						{ insights && insights.orders > 0
							? sprintf(
									/* translators: %s: average order value */
									__( 'Average %s · last 30 days', 'ekmusta' ),
									money( insights.revenue / insights.orders )
							  )
							: __( 'Last 30 days', 'ekmusta' ) }
					</span>
				</div>
				<div className="ekmusta-kpi-card ekmusta-kpi-card--emerald">
					<span className="ekmusta-kpi-label">{ __( 'Active buyers', 'ekmusta' ) }</span>
					<strong className="ekmusta-kpi-value">{ kpis.approved }</strong>
					<span className="ekmusta-kpi-sub">
						{ insights?.top?.[ 0 ]
							? sprintf(
									/* translators: %s: company name */
									__( 'Top buyer: %s', 'ekmusta' ),
									insights.top[ 0 ].name
							  )
							: sprintf(
									/* translators: %d: number of tiers */
									__( 'Across %d pricing tiers', 'ekmusta' ),
									tiers.length
							  ) }
					</span>
				</div>
				<button
					type="button"
					className={ `ekmusta-kpi-card ekmusta-kpi-card--amber ${ kpis.pending ? 'has-action' : '' }` }
					onClick={ () => {
						setActiveTab( 'accounts' );
						setView( { ...view, page: 1, filters: kpis.pending ? [ { field: 'status', operator: 'is', value: 'pending' } ] : [] } );
					} }
				>
					<span className="ekmusta-kpi-label">{ __( 'Waiting for approval', 'ekmusta' ) }</span>
					<strong className="ekmusta-kpi-value">{ kpis.pending }</strong>
					<span className="ekmusta-kpi-sub">
						{ kpis.pending ? __( 'Review applications →', 'ekmusta' ) : __( 'All caught up', 'ekmusta' ) }
					</span>
				</button>
			</div>

			<div className="ekmusta-admin-tabs">
				{ [
					[ 'accounts', __( 'Accounts', 'ekmusta' ) ],
					[ 'settings', __( 'Settings', 'ekmusta' ) ],
					...proTabs.map( ( tab ) => [ tab.id, tab.label ] ),
					[ 'blocks', __( 'Setup guide', 'ekmusta' ) ],
				].map( ( [ id, label ] ) => (
					<button
						key={ id }
						type="button"
						className={ `ekmusta-tab-btn ${ activeTab === id ? 'is-active' : '' }` }
						onClick={ () => setActiveTab( id ) }
					>
						{ label }
					</button>
				) ) }
			</div>

			{ notice && (
				<div style={ { marginBottom: '16px' } }>
					<Notice status={ notice.status } isDismissible onRemove={ () => setNotice( null ) }>
						{ notice.message }
					</Notice>
				</div>
			) }

			{ activeTab === 'accounts' && (
				<div className="ekmusta-dataviews-container">
					<Flex justify="space-between" align="center" className="ekmusta-dataviews-header">
						<FlexItem>
							<h2>{ __( 'Wholesale accounts', 'ekmusta' ) }</h2>
						</FlexItem>
						<FlexItem>
							<Button variant="secondary" onClick={ fetchAccounts }>
								{ __( 'Refresh', 'ekmusta' ) }
							</Button>
						</FlexItem>
					</Flex>

					{ isTruncated && (
						<Notice status="warning" isDismissible={ false }>
							{ sprintf(
								/* translators: %d: number of accounts shown */
								__( 'Showing the %d most recent accounts.', 'ekmusta' ),
								rawData.length
							) }
						</Notice>
					) }

					<DataViews
						data={ processedData }
						fields={ fields }
						view={ view }
						onChangeView={ setView }
						actions={ actions }
						paginationInfo={ paginationInfo }
						isLoading={ isLoading }
						getItemId={ ( item ) => String( item.id ) }
						defaultLayouts={ { table: {}, grid: {} } }
					/>
				</div>
			) }

			{ activeTab === 'settings' && settings && (
				<SettingsPanel
					settings={ settings }
					setSetting={ setSetting }
					config={ config }
					isPro={ isPro }
					onSave={ handleSaveSettings }
					isSaving={ isSavingSettings }
					savedSnapshot={ savedSnapshot }
					saveState={ saveState }
					pageOptions={ pageOptions }
				/>
			) }

			{ proTabs.map( ( tab ) =>
				activeTab === tab.id ? <div key={ tab.id }>{ tab.render() }</div> : null
			) }

			{ activeTab === 'blocks' && (
				<div className="ekmusta-dataviews-container ekmusta-guide-panel">
					<h2>{ __( 'Setup guide', 'ekmusta' ) }</h2>
					<div className="ekmusta-guide-grid">
						<div className="ekmusta-guide-card">
							<span className="ekmusta-guide-tag">{ __( 'Step 1', 'ekmusta' ) }</span>
							<h3>{ __( 'Application page', 'ekmusta' ) }</h3>
							<p>{ __( 'Create a page, add the "B2B Wholesale Registration Form" block, then choose that page under Settings → Storefront.', 'ekmusta' ) }</p>
						</div>
						<div className="ekmusta-guide-card">
							<span className="ekmusta-guide-tag">{ __( 'Step 2', 'ekmusta' ) }</span>
							<h3>{ __( 'Wholesale catalogue page', 'ekmusta' ) }</h3>
							<p>
								{ isPro
									? __( 'Create a page and insert the "Wholesale catalogue" pattern. Add the "SKU Importer" block for quick ordering by SKU. Choose the page under Settings → Storefront.', 'ekmusta' )
									: __( 'Create a page and insert the "Wholesale catalogue" pattern. Choose the page under Settings → Storefront.', 'ekmusta' ) }
							</p>
						</div>
						<div className="ekmusta-guide-card">
							<span className="ekmusta-guide-tag">{ __( 'Step 3', 'ekmusta' ) }</span>
							<h3>{ __( 'Prices and minimums', 'ekmusta' ) }</h3>
							<p>{ __( 'Set tier discounts under Settings. On each product you can add a fixed wholesale price per tier and a minimum order quantity.', 'ekmusta' ) }</p>
						</div>
						<div className="ekmusta-guide-card">
							<span className="ekmusta-guide-tag">{ __( 'Step 4', 'ekmusta' ) }</span>
							<h3>{ __( 'Approve accounts', 'ekmusta' ) }</h3>
							<p>
								{ isPro
									? __( 'New applications appear under Accounts. Approved buyers see wholesale prices everywhere and get a Wholesale tab in My Account.', 'ekmusta' )
									: __( 'New applications appear under Accounts. Approved buyers see wholesale prices everywhere in your store.', 'ekmusta' ) }
							</p>
							{ isPro && config.myAccUrl && (
								<a href={ config.myAccUrl } target="_blank" rel="noreferrer">
									{ __( 'Open My Account', 'ekmusta' ) }
								</a>
							) }
						</div>
					</div>
				</div>
			) }

			{ editingItem && (
				<Modal
					title={ sprintf(
						/* translators: %s: company name */
						__( 'Pricing tier for %s', 'ekmusta' ),
						editingItem.company_name
					) }
					onRequestClose={ () => setEditingItem( null ) }
				>
					<SelectControl
						label={ __( 'Pricing tier', 'ekmusta' ) }
						value={ selectedTier }
						options={ tierOptions }
						onChange={ ( value ) => setSelectedTier( value ) }
					/>
					<Flex justify="flex-end" style={ { marginTop: '20px' } }>
						<Button variant="tertiary" onClick={ () => setEditingItem( null ) }>
							{ __( 'Cancel', 'ekmusta' ) }
						</Button>
						<Button
							variant="primary"
							onClick={ () => {
								updateAccounts(
									[ editingItem.id ],
									{ tier: selectedTier },
									__( 'Pricing tier updated.', 'ekmusta' )
								);
								setEditingItem( null );
							} }
						>
							{ __( 'Save', 'ekmusta' ) }
						</Button>
					</Flex>
				</Modal>
			) }
		</div>
	);
};

document.addEventListener( 'DOMContentLoaded', () => {
	const rootElement = document.getElementById( 'ekmusta-dataviews-admin-root' );
	if ( rootElement ) {
		createRoot( rootElement ).render( <WholesaleAdminApp /> );
	}
} );
