import { store, getContext } from '@wordpress/interactivity';

const { state } = store( 'ekmustaRegistration', {
	actions: {
		updateField: ( event ) => {
			const context = getContext();
			const field = event.target.dataset.field;
			if ( field ) {
				context[ field ] = event.target.value;
				context.errorMessage = '';
			}
		},
		submitApplication: async ( event ) => {
			event.preventDefault();
			const context = getContext();

			if ( context.isSubmitting ) {
				return;
			}

			context.isSubmitting = true;
			context.errorMessage = '';

			try {
				const response = await fetch( state.restUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/json',
						...( state.nonce ? { 'X-WP-Nonce': state.nonce } : {} ),
					},
					body: JSON.stringify( {
						company_name: context.companyName,
						tax_id: context.taxId,
						email: context.email,
						password: context.password,
						website: context.website,
					} ),
				} );

				const data = await response.json();

				if ( ! response.ok ) {
					context.errorMessage = data.message || state.i18n?.genericError;
					return;
				}

				context.isSuccess = true;
				context.successMessage = data.message;
			} catch ( error ) {
				context.errorMessage = state.i18n?.networkError;
			} finally {
				context.isSubmitting = false;
			}
		},
	},
} );
