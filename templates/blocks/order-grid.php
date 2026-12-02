<?php
/**
 * Wholesale order grid.
 *
 * Copy to yourtheme/ekmusta/blocks/order-grid.php to override. Keep the data-wp-* attributes:
 * they connect the markup to the block's script.
 *
 * Variables: $ekmusta_product, $ekmusta_rows, $ekmusta_moq, $ekmusta_can_order, $ekmusta_apply_url, $ekmusta_cta_url, $ekmusta_in_list,
 * $ekmusta_retail_html, $ekmusta_context, $ekmusta_single, $ekmusta_in_stock, $ekmusta_classes.
 *
 * @package Ekmusta
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div
	<?php echo wp_kses_data( get_block_wrapper_attributes( [ 'class' => $ekmusta_classes ] ) ); ?>
	data-wp-interactive="ekmustaMatrix"
	<?php echo wp_interactivity_data_wp_context( $ekmusta_context ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
>
	<?php if ( ! $ekmusta_can_order && $ekmusta_in_list ) : ?>
		<div class="ekmusta-guest-row">
			<span class="ekmusta-guest-row__price"><?php echo wp_kses_post( $ekmusta_retail_html ); ?></span>
			<a href="<?php echo esc_url( $ekmusta_cta_url ); ?>" class="ekmusta-guest-row__cta">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
				<?php echo esc_html( '' !== $ekmusta_apply_url ? __( 'Trade price: apply for an account', 'ekmusta' ) : __( 'Log in for trade prices', 'ekmusta' ) ); ?>
			</a>
		</div>
	<?php elseif ( ! $ekmusta_can_order ) : ?>
		<div class="ekmusta-login-notice">
			<span class="ekmusta-login-notice__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20h18M6 16v-4M12 16V8M18 16V4"/></svg>
			</span>
			<div class="ekmusta-login-notice__text">
				<strong><?php esc_html_e( 'Buying for your business?', 'ekmusta' ); ?></strong>
				<span><?php esc_html_e( 'Approved trade accounts get wholesale prices and bulk ordering.', 'ekmusta' ); ?></span>
			</div>
			<a href="<?php echo esc_url( $ekmusta_cta_url ); ?>" class="ekmusta-btn ekmusta-btn--primary ekmusta-login-cta">
				<?php echo esc_html( '' !== $ekmusta_apply_url ? __( 'Apply for trade pricing', 'ekmusta' ) : __( 'Log in for trade prices', 'ekmusta' ) ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="ekmusta-matrix-head">
			<span class="ekmusta-matrix-title"><?php esc_html_e( 'Wholesale order', 'ekmusta' ); ?></span>
			<?php if ( $ekmusta_moq > 1 ) : ?>
				<span class="ekmusta-matrix-moq">
					<?php
					/* translators: %d: minimum order quantity */
					echo esc_html( sprintf( __( 'Minimum %d units', 'ekmusta' ), $ekmusta_moq ) );
					?>
				</span>
			<?php endif; ?>
		</div>

		<?php if ( ! empty( $ekmusta_context['breaks'] ) ) : ?>
			<div class="ekmusta-breaks" aria-label="<?php esc_attr_e( 'Volume pricing', 'ekmusta' ); ?>">
				<span class="ekmusta-breaks__title"><?php esc_html_e( 'Volume pricing', 'ekmusta' ); ?></span>
				<ul class="ekmusta-breaks__list">
					<template data-wp-each--item="context.breaks">
						<li class="ekmusta-break" data-wp-class--is-active="state.isBreakActive" data-wp-text="state.breakLabel"></li>
					</template>
				</ul>
				<span class="ekmusta-breaks__status" aria-live="polite" data-wp-text="state.breakStatus"></span>
			</div>
		<?php endif; ?>

		<div class="ekmusta-matrix-rows" role="table" aria-label="<?php esc_attr_e( 'Wholesale order', 'ekmusta' ); ?>">
			<div class="ekmusta-matrix-row ekmusta-matrix-row--head" role="row">
				<span role="columnheader"><?php esc_html_e( 'Option', 'ekmusta' ); ?></span>
				<span role="columnheader"><?php esc_html_e( 'Your price', 'ekmusta' ); ?></span>
				<span role="columnheader" class="ekmusta-col-qty"><?php esc_html_e( 'Quantity', 'ekmusta' ); ?></span>
				<span role="columnheader" class="ekmusta-col-total"><?php esc_html_e( 'Total', 'ekmusta' ); ?></span>
			</div>
			<template data-wp-each--row="context.rows">
				<div class="ekmusta-matrix-row" role="row" data-wp-class--is-active="state.rowHasQty" data-wp-class--is-out="!context.row.inStock">
					<span class="ekmusta-cell-item" role="cell">
						<strong class="ekmusta-variant-label" data-wp-text="context.row.label"></strong>
						<span class="ekmusta-sku" data-wp-text="context.row.sku"></span>
					</span>
					<span class="ekmusta-cell-price" role="cell">
						<span class="ekmusta-price-now" data-wp-text="state.formattedWholesale"></span>
						<span class="ekmusta-price-meta">
							<s class="ekmusta-price-was" data-wp-text="state.formattedRetail" data-wp-bind--hidden="!context.row.savePct"></s>
							<span class="ekmusta-save" data-wp-text="state.saveLabel" data-wp-bind--hidden="!context.row.savePct"></span>
						</span>
					</span>
					<span class="ekmusta-col-qty" role="cell">
						<span class="ekmusta-qty-stepper">
							<button
								type="button"
								class="ekmusta-step-btn"
								aria-label="<?php esc_attr_e( 'Decrease quantity', 'ekmusta' ); ?>"
								data-wp-on--click="actions.decrementRow"
								data-wp-bind--disabled="!context.row.inStock"
							>&minus;</button>
							<input
								type="number"
								inputmode="numeric"
								aria-label="<?php esc_attr_e( 'Quantity', 'ekmusta' ); ?>"
								min="0"
								step="1"
								placeholder="0"
								data-wp-bind--value="context.row.quantity"
								data-wp-bind--disabled="!context.row.inStock"
								data-wp-on--input="actions.updateRowQuantity"
							/>
							<button
								type="button"
								class="ekmusta-step-btn"
								aria-label="<?php esc_attr_e( 'Increase quantity', 'ekmusta' ); ?>"
								data-wp-on--click="actions.incrementRow"
								data-wp-bind--disabled="!context.row.inStock"
							>&#43;</button>
						</span>
					</span>
					<span class="ekmusta-col-total" role="cell" data-wp-text="state.formattedLineTotal"></span>
				</div>
			</template>
		</div>

		<div class="ekmusta-matrix-footer">
			<div class="ekmusta-moq-status">
				<?php if ( ! $ekmusta_in_stock ) : ?>
					<div class="ekmusta-moq-text"><strong><?php esc_html_e( 'Out of stock', 'ekmusta' ); ?></strong></div>
				<?php elseif ( $ekmusta_moq > 1 ) : ?>
					<div class="ekmusta-moq-bar" data-wp-class--is-met="state.isMoqMet" aria-hidden="true">
						<span data-wp-style--width="state.progressWidth"></span>
					</div>
					<div class="ekmusta-moq-text" aria-live="polite">
						<strong data-wp-text="state.progressLabel"></strong>
						<span data-wp-text="state.remainingLabel"></span>
						<button
							type="button"
							class="ekmusta-link-btn"
							data-wp-bind--hidden="state.isMoqMet"
							data-wp-on--click="actions.fillMoq"
						><?php esc_html_e( 'Fill to minimum', 'ekmusta' ); ?></button>
					</div>
				<?php endif; ?>
			</div>

			<div class="ekmusta-matrix-actions">
				<span class="ekmusta-matrix-subtotal" data-wp-bind--hidden="!state.matrixSubtotal">
					<span><?php esc_html_e( 'Subtotal', 'ekmusta' ); ?></span>
					<strong data-wp-text="state.matrixSubtotal"></strong>
				</span>
				<button
					type="button"
					class="ekmusta-btn ekmusta-btn--primary ekmusta-matrix-submit"
					data-wp-on--click="actions.addToCart"
					data-wp-bind--disabled="state.isButtonDisabled"
				>
					<span data-wp-bind--hidden="state.isSubmitting"><?php esc_html_e( 'Add to cart', 'ekmusta' ); ?></span>
					<span hidden data-wp-bind--hidden="!state.isSubmitting"><?php esc_html_e( 'Adding…', 'ekmusta' ); ?></span>
				</button>
			</div>
		</div>

		<p class="ekmusta-matrix-msg ekmusta-matrix-msg--error" role="alert" hidden data-wp-bind--hidden="!context.rowError" data-wp-text="context.rowError"></p>
		<p class="ekmusta-matrix-msg ekmusta-matrix-msg--success" role="status" hidden data-wp-bind--hidden="!context.rowSuccess" data-wp-text="context.rowSuccess"></p>
	<?php endif; ?>
</div>
