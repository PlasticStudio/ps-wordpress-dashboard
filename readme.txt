=== PS Dashboard ===
Tags: dashboard, administration, status
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An opinionated WordPress dashboard for common metrics and configuration status.

== Description ==

An opinionated WordPress dashboard for common metrics and configuration status.

== Installation ==

1. Install the release ZIP through Plugins > Add New > Upload Plugin.
2. Activate plugin.

== Configuration ==

To set the email domain, add this to wp-config.php before WordPress is loaded:

    define('PS_DASHBOARD_ALLOWED_EMAIL_DOMAIN', 'example.com');

== Changelog ==

= 1.0.3 =
* Add a configurable email domain and simplify documentation.

= 1.0.1 =
* Improve translations and escaping.
* Add WordPress compatibility information and clarify the plugin description.

= 1.0.0 =
* Initial release.
