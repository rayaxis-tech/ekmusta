<?php
declare(strict_types=1);

namespace Ekmusta\Api;

use Ekmusta\Buyer;
use Ekmusta\Settings;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wholesale account applications.
 *
 * Visitors create a new account; logged-in customers apply with the account they have.
 */
final class Registration {
	private const HONEYPOT_FIELD = 'website';

	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes(): void {
		register_rest_route( 'ekmusta/v1', '/register', [
			'methods'             => 'POST',
			'callback'            => [ $this, 'handle_registration' ],
			// Public by design: this is the sign-up form. Abuse is limited in the handler.
			'permission_callback' => '__return_true',
			'args'                => [
				'company_name' => [
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				],
				'tax_id' => [
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				],
				'email' => [
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_email',
				],
				'password' => [
					'type' => 'string',
				],
			],
		] );
	}

	public function handle_registration( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		// Bots fill every field; people never see this one.
		if ( '' !== trim( (string) $request->get_param( self::HONEYPOT_FIELD ) ) ) {
			return $this->received_response();
		}

		$limited = $this->check_rate_limit();
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		$company_name = trim( (string) $request->get_param( 'company_name' ) );
		$tax_id       = strtoupper( trim( (string) $request->get_param( 'tax_id' ) ) );

		if ( '' === $company_name || mb_strlen( $company_name ) > 150 ) {
			return $this->invalid( 'invalid_company', __( 'Please enter your company name.', 'ekmusta' ) );
		}

		if ( ! preg_match( '/^[A-Z0-9][A-Z0-9 .\/-]{2,39}$/', $tax_id ) ) {
			return $this->invalid( 'invalid_tax_id', __( 'Please enter a valid tax ID (letters and numbers only).', 'ekmusta' ) );
		}

		/**
		 * Extra validation, for example a CAPTCHA check. Return a WP_Error to reject.
		 */
		$extra = apply_filters( 'ekmusta_validate_registration', true, $request );
		if ( is_wp_error( $extra ) ) {
			return $extra;
		}

		$user_id = is_user_logged_in()
			? $this->apply_with_current_account()
			: $this->create_account( $request );

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		// An address that already has an account: answer exactly as for a new one.
		if ( 0 === $user_id ) {
			return $this->received_response();
		}

		$status = Settings::get( 'auto_approve' ) ? 'approved' : 'pending';

		update_user_meta( $user_id, Buyer::META_COMPANY, $company_name );
		update_user_meta( $user_id, Buyer::META_TAX_ID, $tax_id );
		update_user_meta( $user_id, Buyer::META_TIER, (string) Settings::get( 'default_tier' ) );
		update_user_meta( $user_id, Buyer::META_STATUS, 'pending' );
		if ( '' === (string) get_user_meta( $user_id, 'billing_company', true ) ) {
			update_user_meta( $user_id, 'billing_company', $company_name );
		}

		/**
		 * Fires when a wholesale application is submitted.
		 */
		do_action( 'ekmusta_new_wholesale_application', $user_id, $company_name, $tax_id );

		if ( 'approved' === $status ) {
			Buyer::set_status( $user_id, 'approved' );
		}

		return $this->received_response();
	}

	/**
	 * @return int|WP_Error User ID.
	 */
	private function apply_with_current_account(): int|WP_Error {
		$user_id = get_current_user_id();

		if ( '' !== Buyer::status( $user_id ) ) {
			return new WP_Error(
				'already_applied',
				__( 'This account already has a wholesale application.', 'ekmusta' ),
				[ 'status' => 409 ]
			);
		}

		return $user_id;
	}

	/**
	 * @return int|WP_Error New user ID, or 0 when the email already has an account.
	 */
	private function create_account( WP_REST_Request $request ): int|WP_Error {
		$email    = (string) $request->get_param( 'email' );
		$password = (string) $request->get_param( 'password' );

		if ( ! is_email( $email ) ) {
			return $this->invalid( 'invalid_email', __( 'Please enter a valid business email address.', 'ekmusta' ) );
		}

		if ( strlen( $password ) < 8 || strlen( $password ) > 4096 ) {
			return $this->invalid( 'weak_password', __( 'Password must be at least 8 characters long.', 'ekmusta' ) );
		}

		if ( email_exists( $email ) ) {
			return 0;
		}

		// Sends WooCommerce's own "new account" email and respects its username settings.
		if ( function_exists( 'wc_create_new_customer' ) ) {
			$user_id = wc_create_new_customer( $email, '', $password );
		} else {
			$user_id = wp_insert_user( [
				'user_login' => sanitize_user( current( explode( '@', $email ) ), true ) . wp_rand( 100, 999 ),
				'user_email' => $email,
				'user_pass'  => $password,
				'role'       => 'subscriber',
			] );
		}

		if ( is_wp_error( $user_id ) ) {
			return $this->invalid( 'registration_failed', __( 'We could not create your account. Please check your details and try again.', 'ekmusta' ) );
		}

		return (int) $user_id;
	}

	/**
	 * At most five applications per hour from one address.
	 */
	private function check_rate_limit(): bool|WP_Error {
		$limit = (int) apply_filters( 'ekmusta_registration_rate_limit', 5 );
		if ( $limit <= 0 ) {
			return true;
		}

		// REMOTE_ADDR only: forwarded headers can be faked to dodge the limit.
		// Sites behind a trusted proxy can supply the real client IP with this filter.
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip     = (string) apply_filters( 'ekmusta_registration_client_ip', filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '' );

		$key   = 'ekmusta_reg_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return new WP_Error(
				'too_many_requests',
				__( 'Too many applications from this connection. Please try again in an hour.', 'ekmusta' ),
				[ 'status' => 429 ]
			);
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	private function invalid( string $code, string $message ): WP_Error {
		return new WP_Error( $code, $message, [ 'status' => 400 ] );
	}

	/**
	 * One answer for every accepted submission, so the form does not reveal
	 * which email addresses already have an account.
	 */
	private function received_response(): WP_REST_Response {
		return new WP_REST_Response( [
			'success' => true,
			'message' => __( 'Thank you. Your wholesale application has been received. We will email you about the next steps. If you already have an account, please log in instead.', 'ekmusta' ),
		], 201 );
	}
}
