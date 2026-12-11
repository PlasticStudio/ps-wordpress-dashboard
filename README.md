# PS Dashboard

A WordPress health/status dashboard for PS/digital sites.

Download `ps-dashboard-X.Y.Z.zip` from [GitHub Releases](https://github.com/PlasticStudio/ps-wordpress-dashboard/releases/latest), upload it through **Plugins > Add New > Upload Plugin**, and activate it.

For a public repository, run this from the site's WordPress directory after release `v1.0.0` is published:

```sh
wp plugin install https://github.com/PlasticStudio/ps-wordpress-dashboard/releases/download/v1.0.0/ps-dashboard-1.0.0.zip --activate
```

## New releases

1. Set `Version` in `ps-dashboard.php` and `Stable tag` in `readme.txt` to the same new `X.Y.Z` version, without a `v` prefix (for example, `1.0.1`).
2. Add the release notes under that version in the `readme.txt` changelog. If dependencies changed, include the updated `composer.json` and `composer.lock`.
3. Commit and push or merge the changes to `main`.

The **Release plugin** GitHub Actions workflow installs the locked production dependencies, builds `ps-dashboard-X.Y.Z.zip`, and publishes it with a `vX.Y.Z` tag and generated release notes. The version must not already have a GitHub release; existing releases are skipped, so code changes alone do not publish a new version.

Check the workflow result and release ZIP in GitHub. A failed run can be retried, or the workflow can be run manually with `main` selected. GitHub Actions must be enabled and allowed to use the workflow's `contents: write` permission; it uses the built-in `GITHUB_TOKEN`, with no separate release token required.

## Private repository installation and updates

Private GitHub releases require an API token. SSH deploy keys only authenticate Git operations, so they cannot authenticate the updater's HTTPS API requests.

Create a [fine-grained GitHub personal access token](https://github.com/settings/personal-access-tokens/new) owned by an account with access to the repository. Select `PlasticStudio` as the resource owner, restrict access to `ps-wordpress-dashboard`, and grant **Contents: Read-only** (Metadata access is included). Complete any organisation approval required for the token.

Set the server environment variable `PS_DASHBOARD_GITHUB_TOKEN` for both PHP/web requests and the cron/WP-CLI runner. The updater reads it automatically. Alternatively, define the constant in `wp-config.php`, before WordPress loads:

```php
define('PS_DASHBOARD_GITHUB_TOKEN', getenv('PS_DASHBOARD_GITHUB_TOKEN') ?: '');
```

If the host cannot provide environment variables, the constant can contain the token directly in the server's untracked `wp-config.php`. The constant takes precedence over the environment variable. Keep the token out of the plugin repository, WordPress options, and download URLs. When a token expires or is revoked, replace it in the same location.

For the first installation, download the packaged ZIP while signed into GitHub, copy it to the server, and install the local file:

```sh
wp plugin install /path/to/ps-dashboard-1.0.0.zip --activate
```

If [GitHub CLI](https://cli.github.com/) is available on the server, download the private release directly using the configured token:

```sh
(
    set -e
    GH_TOKEN="$(wp eval 'echo defined("PS_DASHBOARD_GITHUB_TOKEN") ? PS_DASHBOARD_GITHUB_TOKEN : getenv("PS_DASHBOARD_GITHUB_TOKEN");')"
    export GH_TOKEN
    : "${GH_TOKEN:?PS_DASHBOARD_GITHUB_TOKEN is not configured}"
    plugin_download_dir="$(mktemp -d)"
    trap 'rm -rf "$plugin_download_dir"' EXIT
    gh release download v1.0.0 --repo PlasticStudio/ps-wordpress-dashboard \
        --pattern ps-dashboard-1.0.0.zip --dir "$plugin_download_dir"
    wp plugin install "$plugin_download_dir/ps-dashboard-1.0.0.zip" --activate
)
```

Subsequent updates use the same token through Plugin Update Checker and appear in WordPress. Use **Check for updates** on the Plugins page after configuring access. Sites do not need GitHub CLI for these updates.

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
