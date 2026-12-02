<?php
/**
 * Title: Wholesale catalogue
 * Slug: ekmusta/wholesale-catalog
 * Categories: woocommerce, ekmusta-catalog
 * Block Types: core/query
 * Description: Product list with a wholesale order grid on every row.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"align":"full","className":"ekmusta-catalog-portal-shell","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|60","left":"var:preset|spacing|40","right":"var:preset|spacing|40"}}},"layout":{"type":"constrained","contentSize":"1360px","wideSize":"1360px"}} -->
<div class="wp-block-group alignfull ekmusta-catalog-portal-shell" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--60);padding-left:var(--wp--preset--spacing--40)">

	<!-- wp:group {"className":"ekmusta-sticky-order-bar","style":{"border":{"radius":"14px","width":"1px"},"spacing":{"padding":{"top":"14px","bottom":"14px","left":"20px","right":"20px"},"margin":{"bottom":"24px"}}},"borderColor":"subtle","backgroundColor":"base","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
	<div class="wp-block-group ekmusta-sticky-order-bar has-border-color has-subtle-border-color has-base-background-color has-background" style="border-width:1px;border-radius:14px;margin-bottom:24px;padding-top:14px;padding-right:20px;padding-bottom:14px;padding-left:20px" data-wp-interactive="ekmustaMatrix">
		
		<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
		<div class="wp-block-group">
			<!-- wp:heading {"level":2,"style":{"typography":{"fontSize":"1.25rem","fontWeight":"700"}}} -->
			<h2 class="wp-block-heading" style="font-size:1.25rem;font-weight:700"><?php esc_html_e( 'Wholesale catalogue', 'ekmusta' ); ?></h2>
			<!-- /wp:heading -->
			<!-- wp:search {"label":"Search products","showLabel":false,"className":"ekmusta-catalog-search","query":{"post_type":"product"},"placeholder":"Search products","buttonText":"Search","buttonUseIcon":true,"style":{"border":{"radius":"6px"}}} /-->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
		<div class="wp-block-group">
			<!-- wp:html -->
			<div class="ekmusta-live-Order-metrics">
				<span class="ekmusta-metric-label"><?php esc_html_e( 'Units in cart:', 'ekmusta' ); ?></span>
				<strong data-wp-text="state.cartCount">0</strong>
				<span class="ekmusta-metric-divider">|</span>
				<span class="ekmusta-metric-label"><?php esc_html_e( 'Subtotal:', 'ekmusta' ); ?></span>
				<strong data-wp-text="state.cartTotal"></strong>
			</div>
			<!-- /wp:html -->

			<!-- wp:buttons -->
			<div class="wp-block-buttons">
				<!-- wp:button {"backgroundColor":"brand","style":{"border":{"radius":"6px"},"spacing":{"padding":{"top":"10px","bottom":"10px","left":"20px","right":"20px"}}}} -->
				<div class="wp-block-button"><a class="wp-block-button__link has-brand-background-color has-background wp-element-button" href="<?php echo esc_url( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/' ) ); ?>" style="border-radius:6px;padding-top:10px;padding-right:20px;padding-bottom:10px;padding-left:20px"><?php esc_html_e( 'Go to checkout', 'ekmusta' ); ?></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->

	</div>
	<!-- /wp:group -->

	<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"32px"}}}} -->
	<div class="wp-block-columns alignwide">
		
		<!-- wp:column {"width":"240px","className":"ekmusta-catalog-sidebar"} -->
		<div class="wp-block-column ekmusta-catalog-sidebar" style="flex-basis:240px">
			<!-- wp:group {"style":{"border":{"width":"1px","radius":"8px"},"spacing":{"padding":{"top":"20px","bottom":"20px","left":"20px","right":"20px"}}},"borderColor":"subtle"} -->
			<div class="wp-block-group has-border-color has-subtle-border-color" style="border-width:1px;border-radius:8px;padding:20px">
				<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"0.95rem","textTransform":"uppercase","letterSpacing":"0.05em"}}} -->
				<h3 class="wp-block-heading" style="font-size:0.95rem;letter-spacing:0.05em;text-transform:uppercase"><?php esc_html_e( 'Categories', 'ekmusta' ); ?></h3>
				<!-- /wp:heading -->
				<!-- wp:woocommerce/product-categories {"isHierarchical":true} /-->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"calc(100% - 272px)"} -->
		<div class="wp-block-column" style="flex-basis:calc(100% - 272px)">
			
			<!-- wp:query {"queryId":1,"query":{"perPage":25,"pages":0,"offset":0,"postType":"product","order":"asc","orderBy":"title","inherit":false},"namespace":"woocommerce/product-query"} -->
			<div class="wp-block-query">
				
				<!-- wp:post-template {"className":"ekmusta-catalog-list","layout":{"type":"default"}} -->
					
					<!-- wp:group {"className":"ekmusta-catalog-row","style":{"border":{"bottom":{"width":"1px","color":"#e4e4e7"}},"spacing":{"padding":{"top":"16px","bottom":"16px","left":"16px","right":"16px"}}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
					<div class="wp-block-group ekmusta-catalog-row" style="border-bottom-color:#e4e4e7;border-bottom-width:1px;padding:16px">
						
						<!-- wp:group {"style":{"layout":{"selfStretch":"fixed","flexSize":"380px"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
						<div class="wp-block-group">
							<!-- wp:post-featured-image {"isLink":true,"width":"64px","height":"64px","style":{"border":{"radius":"6px"}}} /-->
							
							<!-- wp:group {"style":{"spacing":{"blockGap":"4px"}},"layout":{"type":"flex","orientation":"vertical"}} -->
							<div class="wp-block-group">
								<!-- wp:post-title {"level":4,"isLink":true,"style":{"typography":{"fontSize":"1rem","fontWeight":"600"}}} /-->
								
								<!-- wp:group {"style":{"spacing":{"blockGap":"12px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
								<div class="wp-block-group">
									<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"ekmusta/product-data","args":{"key":"sku"}}}},"style":{"typography":{"fontSize":"0.8rem","fontFamily":"monospace"}},"textColor":"muted"} -->
									<p class="has-muted-color has-text-color" style="font-family:monospace;font-size:0.8rem"></p>
									<!-- /wp:paragraph -->

									<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"ekmusta/product-data","args":{"key":"moq"}}}},"style":{"typography":{"fontSize":"0.8rem","fontWeight":"600"}},"textColor":"brand"} -->
									<p class="has-brand-color has-text-color" style="font-size:0.8rem;font-weight:600"></p>
									<!-- /wp:paragraph -->

									<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"ekmusta/product-data","args":{"key":"stock"}}}},"style":{"typography":{"fontSize":"0.8rem"}}} -->
									<p style="font-size:0.8rem"></p>
									<!-- /wp:paragraph -->
								</div>
								<!-- /wp:group -->
							</div>
							<!-- /wp:group -->
						</div>
						<!-- /wp:group -->

						<!-- wp:ekmusta/wholesale-matrix /-->

					</div>
					<!-- /wp:group -->

				<!-- /wp:post-template -->

				<!-- wp:query-pagination {"paginationArrow":"arrow","showLabel":false,"layout":{"type":"flex","justifyContent":"center"}} -->
					<!-- wp:query-pagination-previous /-->
					<!-- wp:query-pagination-numbers /-->
					<!-- wp:query-pagination-next /-->
				<!-- /wp:query-pagination -->

			</div>
			<!-- /wp:query -->

		</div>
		<!-- /wp:column -->

	</div>
	<!-- /wp:columns -->

</div>
<!-- /wp:group -->

