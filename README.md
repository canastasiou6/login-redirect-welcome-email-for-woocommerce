# Login Redirect & Welcome Email for WooCommerce (beta)

A small WordPress plugin for WooCommerce stores that use **Google Sign-In** or another social login plugin.

When a customer signs up with Google, the account is created by WordPress rather than WooCommerce. That means they get WordPress's plain-text "set your password" email, the reset link points at `wp-login.php`, and anyone visiting `wp-login.php` sees the WordPress login screen instead of your store. This plugin fixes all three:

1. **Login redirect:** visitors to `wp-login.php` go to the WooCommerce **My Account** page. Logout, password reset, registration and admin email confirmation keep working.
2. **Reset link rewrite:** old `wp-login.php?action=rp` links open the WooCommerce reset form, so customers stay inside your store's design.
3. **Branded welcome email:** the WordPress new-user email is replaced with an HTML email with your banner, button colour and wording, and a "Set your password" button pointing at the WooCommerce reset form. WooCommerce's own "New account" email is not affected.

> **Status: beta (0.1.0-beta).** It runs in production on one WooCommerce store. Please test it on a staging site first and [open an issue](../../issues) if something breaks.

## Requirements

- WordPress 6.3 or later, PHP 7.4 or later
- WooCommerce

## Installation

1. Download this repository as a ZIP, or clone it into `wp-content/plugins/login-redirect-welcome-email-for-woocommerce`.
2. Activate the plugin.
3. Go to **WooCommerce → Login & Welcome Email** to set the banner, colour and text, or switch any of the three features off.

## Settings

| Setting | What it does |
| --- | --- |
| Features | Turn the login redirect, reset link rewrite and welcome email on or off separately |
| Button colour | Colour of the email button and links |
| Banner image URL | Optional image at the top of the email |
| Subject, Heading, Introduction, Button text | Email wording. Use `{site}` and `{username}` as placeholders |

All other text uses WordPress translations (text domain `login-redirect-welcome-email-for-woocommerce`), so it can be translated with Loco Translate or a `.po` file.

## Developer hooks

| Hook | Type | Use |
| --- | --- | --- |
| `lrwe_default_settings` | filter | Change the default settings |
| `lrwe_allowed_login_actions` | filter | `wp-login.php` actions that are never redirected |
| `lrwe_email_html` | filter | Replace or wrap the whole email body (receives the HTML, user and reset URL) |

## Roadmap

- Send a test email from the settings page
- Use the WooCommerce email template as the wrapper
- Translation files (`.pot`)

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).
