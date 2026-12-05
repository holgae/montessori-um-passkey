# Montessori Wiki – Passkey Login

A minimal WordPress plugin that adds a passkey login button to an [Ultimate Member](https://wordpress.org/plugins/ultimate-member/) login form (form ID 6). The actual WebAuthn logic is provided by the [WP 2FA](https://wordpress.org/plugins/wp-2fa/) plugin with its Passkeys add-on.

## Requirements

- WordPress with HTTPS
- [Ultimate Member](https://wordpress.org/plugins/ultimate-member/) – login form with ID `6`
- [WP 2FA](https://wordpress.org/plugins/wp-2fa/) with the Passkeys add-on enabled (provides the REST routes `/wp-2fa-passkeys/v1/singin/*`)
- PHP 7.4+
- Browser with WebAuthn Level 3 support (`PublicKeyCredential.parseRequestOptionsFromJSON`, `toJSON`)

## Installation

1. Copy the `montessori-um-passkey` folder into `wp-content/plugins/`.
2. Activate the plugin in the WordPress admin.

## How it works

**PHP (`montessori-um-passkey.php`)**

- Hooks into the Ultimate Member shortcode output via the `do_shortcode_tag` filter.
- Only activates when the form ID is `6`, the user is not logged in, HTTPS is active, and the WP 2FA REST routes are registered.
- Enqueues `passkey.js` and wraps the UM form in a `<div>` that exposes the REST endpoint URLs as data attributes.
- Adds an extra check via `rest_request_before_callbacks`: passkey login is only allowed for users with `account_status = approved` (Ultimate Member approval status).

**JavaScript (`passkey.js`)**

- Shows the passkey button once the browser supports WebAuthn.
- On click: reads the username or email from the UM form field, calls the WP 2FA request endpoint, opens the browser passkey dialog, and sends the assertion to the response endpoint.
- On success: redirects to the WordPress home page. On failure: shows a user-friendly error message.

## Security notes

- All fetch requests are restricted to the same origin.
- The PHP filter blocks passkey logins for accounts that have not been approved, regardless of whether WP 2FA itself enforces this check.
