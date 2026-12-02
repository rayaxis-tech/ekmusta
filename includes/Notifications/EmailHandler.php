<?php
declare(strict_types=1);

namespace Ekmusta\Notifications;

use Ekmusta\Buyer;
use Ekmusta\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class EmailHandler {
	public function __construct() {
		add_action( 'ekmusta_new_wholesale_application', [ $this, 'notify_admin_new_application' ], 10, 3 );
		add_action( 'ekmusta_account_status_updated', [ $this, 'notify_buyer_status_change' ], 10, 3 );
	}

	public function notify_admin_new_application( int $user_id, string $company_name, string $tax_id ): void {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		$admin_email = (string) apply_filters( 'ekmusta_application_recipient', get_option( 'woocommerce_email_from_address' ) ?: get_option( 'admin_email' ) );
		$review_url  = admin_url( 'admin.php?page=ekmusta' );
		$site_name   = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		$subject = sprintf(
			/* translators: 1: site name, 2: company name */
			__( '[%1$s] New wholesale application: %2$s', 'ekmusta' ),
			$site_name,
			$company_name
		);

		$heading = __( 'New wholesale application', 'ekmusta' );

		$body = sprintf(
			'<p>%s</p>
			<table cellspacing="0" cellpadding="8" border="1" style="border-collapse: collapse; width: 100%%; border-color: #e4e4e7; margin: 16px 0;">
				<tr>
					<th align="left" style="background: #f4f4f5; width: 35%%;">%s</th>
					<td>%s</td>
				</tr>
				<tr>
					<th align="left" style="background: #f4f4f5;">%s</th>
					<td>%s</td>
				</tr>
				<tr>
					<th align="left" style="background: #f4f4f5;">%s</th>
					<td><a href="mailto:%s">%s</a></td>
				</tr>
			</table>
			<p style="margin-top: 24px;">
				<a href="%s" style="display: inline-block; padding: 12px 20px; background-color: #2563eb; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 600;">
					%s
				</a>
			</p>',
			esc_html__( 'A new business has applied for a wholesale buyer account and is awaiting review:', 'ekmusta' ),
			esc_html__( 'Company Name', 'ekmusta' ),
			esc_html( $company_name ),
			esc_html( (string) Settings::get( 'tax_id_label' ) ),
			esc_html( $tax_id ),
			esc_html__( 'Contact Email', 'ekmusta' ),
			esc_attr( $user->user_email ),
			esc_html( $user->user_email ),
			esc_url( $review_url ),
			esc_html__( 'Review application', 'ekmusta' )
		);

		$this->send_formatted_email( $admin_email, $subject, $heading, $body );
	}

	public function notify_buyer_status_change( int $user_id, string $new_status, string $old_status ): void {
		if ( 'approved' !== $new_status || 'approved' === $old_status ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user || ! is_email( $user->user_email ) ) {
			return;
		}

		$company_name = Buyer::company( $user_id );
		$tier         = Settings::tier_label( Buyer::tier( $user_id ) );
		$discount_pct = Buyer::discount( $user_id );
		$catalog_url  = Settings::portal_url() ?: wc_get_page_permalink( 'shop' );
		$site_name    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		$subject = sprintf(
			/* translators: %s: site name */
			__( 'Your wholesale account at %s is approved', 'ekmusta' ),
			$site_name
		);

		$heading = __( 'Your wholesale account is approved', 'ekmusta' );

		$body = sprintf(
			'<p>%s</p>
			<p>%s</p>
			<div style="padding: 16px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; margin: 16px 0;">
				<p style="margin: 0 0 6px;"><strong>%s:</strong> %s Tier</p>
				<p style="margin: 0;"><strong>%s:</strong> %d%% off all catalog items</p>
			</div>
			<p>%s</p>
			<p style="margin-top: 24px;">
				<a href="%s" style="display: inline-block; padding: 12px 20px; background-color: #2563eb; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 600;">
					%s
				</a>
			</p>',
			/* translators: %s: company name */
			sprintf( esc_html__( 'Hello %s,', 'ekmusta' ), esc_html( $company_name ) ),
			esc_html__( 'Your wholesale application has been approved. Log in to see your wholesale prices and place bulk orders.', 'ekmusta' ),
			esc_html__( 'Pricing tier', 'ekmusta' ),
			esc_html( $tier ),
			esc_html__( 'Tier discount', 'ekmusta' ),
			$discount_pct,
			esc_html__( 'Your wholesale prices are shown across the store while you are logged in.', 'ekmusta' ),
			esc_url( $catalog_url ),
			esc_html__( 'Start ordering', 'ekmusta' )
		);

		$this->send_formatted_email( $user->user_email, $subject, $heading, $body );
	}

	private function send_formatted_email( string $to, string $subject, string $heading, string $body ): bool {
		$headers = [ 'Content-Type: text/html; charset=UTF-8' ];

		if ( function_exists( 'WC' ) && WC()->mailer() ) {
			$mailer  = WC()->mailer();
			$wrapped = $mailer->wrap_message( $heading, $body );
			return (bool) $mailer->send( $to, $subject, $wrapped, $headers );
		}

		return wp_mail( $to, $subject, $body, $headers );
	}
}
