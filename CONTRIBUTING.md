# Contributing to Ekmusta

Thanks for helping. This repository is the free edition of Ekmusta, as published on WordPress.org.

## Before you start

- **Bugs:** search the [issues](https://github.com/rayaxis-tech/ekmusta/issues) first, then open one with the bug template.
- **Ideas:** open a feature request before you write a large change, so we can agree on the approach.
- **Questions about using the plugin:** use the [WordPress.org support forum](https://wordpress.org/support/plugin/ekmusta/).
- **Security problems:** do not open an issue. See [SECURITY.md](SECURITY.md).

## Set up

1. Run a local WordPress 6.8+ site with WooCommerce 9.0+ and PHP 8.1+ (for example with `wp-env`, LocalWP or DDEV).
2. Clone this repository into `wp-content/plugins/ekmusta`.
3. `npm ci && npm run start`

## Pull requests

1. Fork, then branch from `main` (`fix/short-name` or `feature/short-name`).
2. Keep each pull request to one change.
3. If you change `src/`, run `npm run build` and commit `build/` too.
4. Make sure CI passes: PHP syntax on 8.1 to 8.4, the JS build, and WordPress Plugin Check.
5. Describe how you tested it, and add screenshots for UI changes.

## Code rules

- Follow the [WordPress coding standards](https://developer.wordpress.org/coding-standards/) (tabs, Yoda conditions, escaping on output, sanitising on input).
- PHP lives under the `Ekmusta\` namespace in `includes/`.
- Every REST route needs a nonce check and a `permission_callback`.
- Every user-facing string uses the `ekmusta` text domain. Add a `/* translators: */` comment wherever there is a placeholder.
- Store settings only through `Settings::get()` and `Settings::update()`.
- Change prices through WooCommerce price filters. Never change a stored product price.
- No licence checks or locked features: everything in this repository must work fully for free (WordPress.org guidelines 5 and 6).
- Write UI text in short, plain English.
- Do not edit `vendor/`.

When you add or rename a hook, update [docs/developers.md](docs/developers.md) in the same pull request.

## Translations

Translate Ekmusta on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/ekmusta/), not with pull requests.

## Licence

By contributing you agree that your work is released under GPL-3.0-or-later, the licence of this project.
