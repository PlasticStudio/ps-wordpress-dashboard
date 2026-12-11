# PS Dashboard

A WordPress health/status dashboard for PS/digital sites.

Download `ps-dashboard-X.Y.Z.zip` from [GitHub Releases](https://github.com/PlasticStudio/ps-wordpress-dashboard/releases/latest), upload it through **Plugins > Add New > Upload Plugin**, and activate it.

For the first installation via WP-CLI, run this from the site's WordPress directory after release `v1.0.0` is published:

```sh
wp plugin install https://github.com/PlasticStudio/ps-wordpress-dashboard/releases/download/v1.0.0/ps-dashboard-1.0.0.zip --activate
```

## Site-specific panels

Add panels from a site's theme (`functions.php`), a site plugin, or an MU plugin. Hook into `ps_dashboard_register_panels`, which fires on `init` at priority 20, after plugins and the theme have loaded. The callback only runs when PS Dashboard is active, so plugin load order does not matter.

```php
add_action('ps_dashboard_register_panels', function () {
    ps_dashboard_register_panel('my-site-api', [
        'title' => 'Site API configuration',
        'description' => 'Checks whether this site has its API credentials configured.',
        'rows' => function () {
            $key = get_option('my_site_api_key', '');
            $configured = is_string($key) && trim($key) !== '';

            return [[
                'name' => 'API credentials',
                'details' => $configured ? 'Configured.' : 'API key is missing.',
                'passes' => $configured,
            ]];
        },
    ]);
});
```

Use a unique, site-prefixed ID. The shared panel renderer handles the heading, table, escaping, result styling, and issue count. The `rows` callback runs when the panel is first needed, and its results are reused for the rest of that request. Keep checks lightweight: they also feed the admin notice.

Panel definitions accept:

| Field | Purpose |
| --- | --- |
| `title` | Required panel heading. |
| `rows` | Required callback returning an array of associative rows. |
| `description` | Optional text below the heading. |
| `columns` | Optional map of row keys to column labels; defaults to `name` (Check) and `details` (Details). Result is always appended. |
| `capability` | Required capability to view/count this panel; defaults to `manage_options`. The dashboard remains restricted to PS/digital administrators. |
| `empty_message` | Text shown when the callback returns no rows. |

Each row's `passes` value must be `true` (Pass), `false` (Issue), or `null` (Unknown). Only `false` adds to the issue count. Optional `result` text overrides the label while keeping that status and styling. `name_detail` adds a code-formatted secondary line below the first column, such as a plugin filename. All displayed values are plain text; HTML is escaped.

For custom columns, row keys must match the column keys. A column can also specify code formatting and an empty-value label:

```php
'columns' => [
    'name' => 'Check',
    'expected' => ['label' => 'Expected', 'code' => true],
    'actual' => ['label' => 'Actual', 'code' => true, 'empty' => 'Not configured'],
],
```
