=== ClearPH Feedback ===
Contributors: clearph
Tags: feedback, annotations
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

ClearPH Design feedback tool — embed loader + WP-bridged identity for annotated client feedback.

== Description ==

Injects the ClearPH Feedback embed loader on every front-end page. When a WordPress user is logged in, signs an HMAC-SHA256 identity token that the embed uses to authenticate the user with the feedback dashboard.

**For ClearPH Design clients only.** Requires an API key and API secret from your ClearPH contact.

Features in this release:

* Inject embed loader script on all front-end pages via wp_footer
* HMAC-SHA256 identity token generation for logged-in WP users (Path A authentication)
* Settings page under Settings → Feedback Tool (API key, API secret, embed origin)
* Bail conditions: WP admin, Customizer, Divi Builder, WPBakery edit mode, AJAX requests

== Installation ==

1. Upload the `clearph-feedback` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to Settings → Feedback Tool and enter your API key and API secret.

== Frequently Asked Questions ==

= Where do I get my API key and secret? =

Contact ClearPH Design. They will provide credentials tied to your specific site.

= Can I test against a local development server? =

Yes. Set the Embed Origin field to `http://localhost:3000` while developing.

== Changelog ==

= 0.4.1 =
* Version-bust the embed loader URL with the plugin version so plugin updates flush the browser-cached embed.js.

= 0.4.0 =
* One-click WordPress updates via self-hosted GitHub Releases (Plugin Update Checker). Updates now appear on the Plugins screen like any WP.org plugin.

= 0.3.1 =
* "Show widget to all visitors" dev-mode toggle + guest-feedback dashboard pointer.

= 0.1.0 =
* Initial MVP stub: embed injection + HMAC token signing + admin settings page.
