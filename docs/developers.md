# Developer guide

Everything here is in the free edition and is safe to build on. Put your code in a small plugin or your theme's `functions.php`, never in Ekmusta's own files, so updates do not remove it.

## Actions

| Action | Arguments | When it fires |
|---|---|---|
| `ekmusta_new_wholesale_application` | `int $user_id, string $company_name, string $tax_id` | Someone submits the application form |
| `ekmusta_account_status_updated` | `int $user_id, string $status, string $old_status` | An account is approved, rejected or set back to pending |
| `ekmusta_freemius_loaded` | `Freemius $fs` | The Freemius SDK has started |

Example: send new applications to your CRM.

```php
add_action( 'ekmusta_new_wholesale_application', function ( int $user_id, string $company, string $tax_id ) {
	wp_remote_post( 'https://crm.example.com/leads', [
		'body' => [ 'company' => $company, 'email' => get_userdata( $user_id )->user_email ],
	] );
}, 10, 3 );
```

## Filters

### Pricing and quantities

| Filter | Value | Extra arguments |
|---|---|---|
| `ekmusta_wholesale_price` | `float\|null` unit price | `WC_Product $product, int $user_id, string $tier` |
| `ekmusta_tier_discount` | `float` percentage off | `WC_Product $product, int $user_id, string $tier` |
| `ekmusta_tiers` | `array` price levels | |
| `ekmusta_min_order_qty` | `int` minimum quantity | `int $product_id` |

Return `null` from `ekmusta_wholesale_price` to leave the normal price in place.

```php
// Round every wholesale price to .99
add_filter( 'ekmusta_wholesale_price', function ( $price ) {
	return null === $price ? null : floor( $price ) + 0.99;
} );
```

### Registration

| Filter | Value | Extra arguments |
|---|---|---|
| `ekmusta_validate_registration` | `true\|WP_Error` | `WP_REST_Request $request` |
| `ekmusta_registration_rate_limit` | `int` applications per hour per IP (default 5) | |
| `ekmusta_registration_client_ip` | `string` IP used for the rate limit | |
| `ekmusta_application_recipient` | `string` email that gets new applications | |

Return a `WP_Error` from `ekmusta_validate_registration` to reject an application. Its message is shown to the visitor.

```php
add_filter( 'ekmusta_validate_registration', function ( $ok, WP_REST_Request $request ) {
	if ( ! preg_match( '/^GB\d{9}$/', (string) $request->get_param( 'tax_id' ) ) ) {
		return new WP_Error( 'bad_vat', __( 'Enter a UK VAT number, for example GB123456789.', 'my-plugin' ) );
	}
	return $ok;
}, 10, 2 );
```

If your site is behind a proxy or CDN, use `ekmusta_registration_client_ip` to return the visitor's real IP, so the rate limit is per visitor and not per proxy.

### Settings and appearance

| Filter | Value | Extra arguments |
|---|---|---|
| `ekmusta_default_settings` | `array` default settings | |
| `ekmusta_save_settings` | `array` settings about to be saved | `array $input` |
| `ekmusta_appearance_vars` | `array` CSS custom properties for the blocks | |
| `ekmusta_admin_script_handles` | `array` extra script handles to load on the Ekmusta admin page | |

### Layout and theme compatibility

| Filter | Value | Extra arguments |
|---|---|---|
| `ekmusta_grid_replaces_cart_form` | `bool` show the order grid instead of the add-to-cart form | `WC_Product $product` |
| `ekmusta_force_fullwidth` | `bool` make the grid full width | |
| `ekmusta_enqueue_compat_styles` | `bool` load theme compatibility CSS | |

### Templates

| Filter | Value | Extra arguments |
|---|---|---|
| `ekmusta_template_path` | `string` folder in the theme (default `ekmusta`) | |
| `ekmusta_locate_template` | `string` full path of the template to load | `string $name, string $default` |

## Override a template

Copy a file from `templates/` into an `ekmusta/` folder in your (child) theme, keeping the sub-folders, and edit the copy:

| Plugin file | Theme copy |
|---|---|
| `templates/blocks/order-grid.php` | `your-theme/ekmusta/blocks/order-grid.php` |
| `templates/blocks/application-form.php` | `your-theme/ekmusta/blocks/application-form.php` |
| `templates/wholesale-catalog-pattern.php` | `your-theme/ekmusta/wholesale-catalog-pattern.php` |

Check your copies after each Ekmusta update; the original may have changed.

## Blocks

| Block | Name |
|---|---|
| Wholesale Ordering Matrix | `ekmusta/wholesale-matrix` |
| Wholesale Registration | `ekmusta/wholesale-registration` |

Both render on the server (`render.php`) and use the Interactivity API on the front end.

## REST API

Base: `/wp-json/ekmusta/v1`. Every route checks a nonce (`X-WP-Nonce`) and a permission.

| Route | Who can call it |
|---|---|
| `POST /register` | Anyone (honeypot field, rate limited) |
| `POST /cart/bulk-add` | Approved wholesale buyers |
| `/accounts`, `/settings`, `/insights` | Users with `manage_woocommerce` |

## Check the edition

```php
if ( \Ekmusta\Edition::is_pro() ) {
	// Ekmusta Pro is active and licensed.
}
```
