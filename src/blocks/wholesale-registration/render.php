<?php
/**
 * Wholesale application form.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Ekmusta\Buyer;
use Ekmusta\Settings;

$ekmusta_user_id      = get_current_user_id();
$ekmusta_logged_in    = is_user_logged_in();
$ekmusta_status       = Buyer::status( $ekmusta_user_id );
$ekmusta_tax_id_label = (string) Settings::get( 'tax_id_label' );
$ekmusta_portal_url   = Settings::portal_url();
$ekmusta_show_tiers   = (bool) apply_filters( 'ekmusta_registration_show_tiers', ! empty( $attributes['showTiers'] ) );

$ekmusta_status_labels = [
	'pending'  => __( 'Pending review', 'ekmusta' ),
	'approved' => __( 'Approved', 'ekmusta' ),
	'rejected' => __( 'Not approved', 'ekmusta' ),
];

wp_interactivity_state( 'ekmustaRegistration', [
	'restUrl' => esc_url_raw( rest_url( 'ekmusta/v1/register' ) ),
	// Logged-in customers apply with their own account, which needs the REST nonce.
	'nonce'   => $ekmusta_logged_in ? wp_create_nonce( 'wp_rest' ) : '',
	'i18n'    => [
		'genericError' => __( 'We could not process your application. Please try again.', 'ekmusta' ),
		'networkError' => __( 'Connection problem. Please try again.', 'ekmusta' ),
	],
] );

$ekmusta_context = [
	'companyName'    => '',
	'taxId'          => '',
	'email'          => '',
	'password'       => '',
	'website'        => '',
	'isSubmitting'   => false,
	'isSuccess'      => false,
	'errorMessage'   => '',
	'successMessage' => '',
];

include \Ekmusta\Templates::locate( 'blocks/application-form.php' );
