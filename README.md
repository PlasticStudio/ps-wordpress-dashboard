# PS Dashboard

An opinionated WordPress dashboard for common metrics and configuration status.

To set the email domain, add this to `wp-config.php` before WordPress is loaded:

```php
define('PS_DASHBOARD_ALLOWED_EMAIL_DOMAIN', 'example.com');
```

See [RELEASING.md](RELEASING.md) for release instructions.
