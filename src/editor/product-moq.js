import { registerPlugin } from '@wordpress/plugins';
import { PluginDocumentSettingPanel } from '@wordpress/editor';
import { useEntityProp } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import {
	__experimentalNumberControl as NumberControl,
	Notice,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const ProductMoqPanel = () => {
	const postType = useSelect(
		( select ) => select( 'core/editor' ).getCurrentPostType(),
		[]
	);

	if ( postType !== 'product' ) {
		return null;
	}

	const [ meta, setMeta ] = useEntityProp( 'postType', 'product', 'meta' );
	const currentMoq = parseInt( meta?._ekmusta_min_order_qty, 10 ) || 1;

	const updateMoq = ( newValue ) => {
		const parsed = Math.max( 1, parseInt( newValue, 10 ) || 1 );
		setMeta( {
			...meta,
			_ekmusta_min_order_qty: parsed,
		} );
	};

	return (
		<PluginDocumentSettingPanel
			name="ekmusta-product-moq-panel"
			title={ __( 'B2B Wholesale Rules', 'ekmusta' ) }
			className="ekmusta-product-moq-panel"
		>
			<NumberControl
				label={ __( 'Minimum Order Quantity (MOQ)', 'ekmusta' ) }
				help={ __(
					'Wholesale buyers must order at least this many total units (across variations) before adding to cart.',
					'ekmusta'
				) }
				value={ currentMoq }
				min={ 1 }
				step={ 1 }
				onChange={ updateMoq }
			/>

			{ currentMoq > 1 && (
				<div style={ { marginTop: '12px' } }>
					<Notice status="info" isDismissible={ false }>
						{ `${ __( 'Enforced MOQ:', 'ekmusta' ) } ${ currentMoq } ${ __( 'units', 'ekmusta' ) }` }
					</Notice>
				</div>
			) }
		</PluginDocumentSettingPanel>
	);
};

registerPlugin( 'ekmusta-product-moq', {
	render: ProductMoqPanel,
	icon: 'grid-view',
} );
