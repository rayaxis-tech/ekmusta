<?php
/**
 * Wholesale application form.
 *
 * Copy to yourtheme/ekmusta/blocks/application-form.php to override. Keep the data-wp-* attributes:
 * they connect the markup to the block's script.
 *
 * Variables: $ekmusta_user_id, $ekmusta_logged_in, $ekmusta_status, $ekmusta_status_labels, $ekmusta_tax_id_label, $ekmusta_portal_url, $ekmusta_show_tiers, $ekmusta_context.
 *
 * @package Ekmusta
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div
	<?php echo wp_kses_data( get_block_wrapper_attributes( [ 'class' => 'ekmusta-registration-showcase' ] ) ); ?>
	data-wp-interactive="ekmustaRegistration"
	<?php echo wp_interactivity_data_wp_context( $ekmusta_context ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
>
	<div class="ekmusta-registration-grid">
		<div class="ekmusta-registration-benefits">
			<h2><?php esc_html_e( 'Apply for a wholesale account', 'ekmusta' ); ?></h2>
			<p class="ekmusta-benefits-lead">
				<?php esc_html_e( 'Approved trade customers see wholesale prices across the store and can place bulk orders quickly.', 'ekmusta' ); ?>
			</p>

			<?php $ekmusta_is_pro = \Ekmusta\Edition::is_pro(); ?>
			<ul class="ekmusta-benefit-list">
				<li>
					<span class="ekmusta-benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg></span>
					<span><strong><?php esc_html_e( 'Trade prices across the store', 'ekmusta' ); ?></strong><?php esc_html_e( 'Your wholesale price shows on every product, in the cart and at checkout.', 'ekmusta' ); ?></span>
				</li>
				<li>
					<span class="ekmusta-benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/></svg></span>
					<span><strong><?php esc_html_e( 'Fast bulk ordering', 'ekmusta' ); ?></strong><?php
						if ( $ekmusta_is_pro ) {
							esc_html_e( 'Order every size in one table, or paste SKUs from your spreadsheet.', 'ekmusta' );
						} else {
							esc_html_e( 'Order every size of a product in one table.', 'ekmusta' );
						}
						?>
					</span>
				</li>
				<?php if ( $ekmusta_is_pro ) : ?>
				<li>
					<span class="ekmusta-benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg></span>
					<span><strong><?php esc_html_e( 'One-click reorder', 'ekmusta' ); ?></strong><?php esc_html_e( 'Repeat a past order from your account in seconds.', 'ekmusta' ); ?></span>
				</li>
				<?php endif; ?>
			</ul>

			<ol class="ekmusta-steps">
				<li><?php esc_html_e( 'Send your business details', 'ekmusta' ); ?></li>
				<li><?php esc_html_e( 'We review your application', 'ekmusta' ); ?></li>
				<li><?php esc_html_e( 'Log in and order at trade prices', 'ekmusta' ); ?></li>
			</ol>

			<?php if ( $ekmusta_show_tiers ) : ?>
				<div class="ekmusta-tier-pill-preview-list">
					<?php foreach ( \Ekmusta\Settings::tiers() as $ekmusta_tier ) : ?>
						<div class="ekmusta-tier-pill-preview-item">
							<span class="ekmusta-tier-pill-dot ekmusta-tier-pill-dot--<?php echo esc_attr( $ekmusta_tier['color'] ); ?>"></span>
							<div>
								<strong>
									<?php
									/* translators: 1: tier name, 2: discount percentage */
									echo esc_html( sprintf( __( '%1$s: %2$d%% off', 'ekmusta' ), $ekmusta_tier['label'], $ekmusta_tier['discount'] ) );
									?>
								</strong>
								<?php if ( '' !== $ekmusta_tier['description'] ) : ?>
									<span><?php echo esc_html( $ekmusta_tier['description'] ); ?></span>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="ekmusta-registration-card">
			<?php if ( '' !== $ekmusta_status ) : ?>
				<div class="ekmusta-registration-status-banner">
					<div>
						<span class="ekmusta-status-caption"><?php esc_html_e( 'Your wholesale application', 'ekmusta' ); ?></span>
						<strong><?php echo esc_html( \Ekmusta\Buyer::company( $ekmusta_user_id ) ); ?></strong>
					</div>
					<span class="ekmusta-status-pill ekmusta-status-pill--<?php echo esc_attr( $ekmusta_status ); ?>">
						<?php echo esc_html( $ekmusta_status_labels[ $ekmusta_status ] ); ?>
					</span>
				</div>

				<?php if ( 'approved' === $ekmusta_status && '' !== $ekmusta_portal_url ) : ?>
					<p class="ekmusta-registration-next">
						<a href="<?php echo esc_url( $ekmusta_portal_url ); ?>" class="ekmusta-btn ekmusta-btn--primary ekmusta-submit-button">
							<?php esc_html_e( 'Go to the wholesale catalogue', 'ekmusta' ); ?>
						</a>
					</p>
				<?php endif; ?>
			<?php else : ?>
				<h3 class="ekmusta-form-heading"><?php esc_html_e( 'Your business details', 'ekmusta' ); ?></h3>

				<div class="ekmusta-alert ekmusta-alert--success" role="status" hidden data-wp-bind--hidden="!context.isSuccess">
					<h4><?php esc_html_e( 'Application received', 'ekmusta' ); ?></h4>
					<p data-wp-text="context.successMessage"></p>
				</div>

				<form
					class="ekmusta-registration-form"
					data-wp-on--submit="actions.submitApplication"
					data-wp-bind--hidden="context.isSuccess"
				>
					<div
						class="ekmusta-alert ekmusta-alert--error"
						role="alert"
						hidden
						data-wp-bind--hidden="!context.errorMessage"
						data-wp-text="context.errorMessage"
					></div>

					<div class="ekmusta-field-group">
						<label for="ekmusta-company-name"><?php esc_html_e( 'Company name *', 'ekmusta' ); ?></label>
						<input 
							id="ekmusta-company-name"
							type="text" 
							required
							maxlength="150"
							autocomplete="organization"
							placeholder="<?php esc_attr_e( 'Company name', 'ekmusta' ); ?>"
							data-wp-bind--value="context.companyName"
							data-wp-on--input="actions.updateField"
							data-field="companyName"
						/>
					</div>

					<div class="ekmusta-field-group">
						<label for="ekmusta-tax-id"><?php echo esc_html( $ekmusta_tax_id_label . ' *' ); ?></label>
						<input 
							id="ekmusta-tax-id"
							type="text" 
							required 
							maxlength="40"
							data-wp-bind--value="context.taxId"
							data-wp-on--input="actions.updateField"
							data-field="taxId"
						/>
					</div>

					<?php if ( ! $ekmusta_logged_in ) : ?>
						<div class="ekmusta-field-group">
							<label for="ekmusta-email"><?php esc_html_e( 'Business email *', 'ekmusta' ); ?></label>
							<input 
								id="ekmusta-email"
								type="email" 
								required 
								autocomplete="email"
								data-wp-bind--value="context.email"
								data-wp-on--input="actions.updateField"
								data-field="email"
							/>
						</div>
	
						<div class="ekmusta-field-group">
							<label for="ekmusta-password"><?php esc_html_e( 'Password (at least 8 characters) *', 'ekmusta' ); ?></label>
							<input 
								id="ekmusta-password"
								type="password" 
								required 
								minlength="8"
								autocomplete="new-password"
								data-wp-bind--value="context.password"
								data-wp-on--input="actions.updateField"
								data-field="password"
							/>
						</div>
					<?php endif; ?>

					<?php // Honeypot: hidden from people, filled in by bots. ?>
					<div style="position:absolute;left:-9999px;" aria-hidden="true">
						<label for="ekmusta-website"><?php esc_html_e( 'Leave this field empty', 'ekmusta' ); ?></label>
						<input
							id="ekmusta-website"
							type="text"
							tabindex="-1"
							autocomplete="off"
							data-wp-on--input="actions.updateField"
							data-field="website"
						/>
					</div>

					<button 
						type="submit" 
						class="ekmusta-btn ekmusta-btn--primary ekmusta-submit-button"
						data-wp-bind--disabled="context.isSubmitting"
					>
						<span data-wp-bind--hidden="context.isSubmitting"><?php esc_html_e( 'Submit application', 'ekmusta' ); ?></span>
						<span data-wp-bind--hidden="!context.isSubmitting"><?php esc_html_e( 'Submitting…', 'ekmusta' ); ?></span>
					</button>
				</form>
			<?php endif; ?>
		</div>
	</div>
</div>
