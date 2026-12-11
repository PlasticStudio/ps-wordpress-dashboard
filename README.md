# PS Dashboard

A WordPress health/status dashboard for PS/digital sites.

Download `ps-dashboard-X.Y.Z.zip` from [GitHub Releases](https://github.com/PlasticStudio/ps-wordpress-dashboard/releases/latest), upload it through **Plugins > Add New > Upload Plugin**, and activate it.

Install from the site's WordPress directory with WP-CLI:

```sh
wp plugin install https://github.com/PlasticStudio/ps-wordpress-dashboard/releases/download/v1.0.0/ps-dashboard-1.0.0.zip --activate
wp plugin auto-updates enable ps-dashboard
```

The repository and releases are public, so no GitHub credentials are needed. Plugin Update Checker discovers packaged GitHub releases and supplies them to WordPress's normal plugin updater. Enabling auto-updates lets WordPress install these updates automatically, subject to the site's update settings, filesystem access, and cron runner. Keep the plugin in `wp-content/plugins/ps-dashboard/` and exclude that directory from deployments that would overwrite WordPress-managed updates.

If using this code with a private repository in future, configure `PS_DASHBOARD_GITHUB_TOKEN` as a server environment variable or `wp-config.php` constant with a fine-grained token granting repository Contents read access. Download the release ZIP while authenticated and use `wp plugin install /path/to/ps-dashboard-X.Y.Z.zip --activate` for the initial installation. SSH deploy keys cannot authenticate Plugin Update Checker's HTTPS requests.

## New releases

1. Create a branch and set `Version` in `ps-dashboard.php` and `Stable tag` in `readme.txt` to the same new `X.Y.Z` version, without a `v` prefix (for example, `1.0.1`). It must be newer than `main` and must not already have a Git tag.
2. Add the release notes under that version in the `readme.txt` changelog. If dependencies changed, include the updated `composer.json` and `composer.lock`.
3. Open a pull request into `main`. The **Release metadata** check validates the version and changelog. Merge after it passes; if `main` has changed, update the branch and let the check run again.

Every merge into `main`, including documentation changes, requires a fresh version. The **Release plugin** GitHub Actions workflow installs the locked production dependencies, builds `ps-dashboard-X.Y.Z.zip`, and publishes it with a `vX.Y.Z` tag and generated release notes. Do not create release tags manually.

Check the workflow result and release ZIP in GitHub. A failed run can be retried, or the workflow can be run manually with `main` selected. Existing releases are skipped. GitHub Actions must be enabled and allowed to use the workflow's `contents: write` permission; it uses the built-in `GITHUB_TOKEN`, with no separate release token required. The PR check validates release metadata before merging; publishing happens after merging, so a publishing failure requires retrying the workflow.

### Protecting main

Import [the main ruleset](.github/rulesets/main.json) in GitHub under **Settings → Rules → Rulesets → New ruleset → Import a ruleset**, then save it. First push this branch and open its pull request so GitHub has run the **Release metadata** check before enabling the rule.

The ruleset requires pull requests, the successful GitHub Actions **Release metadata** check, and an up-to-date branch before merging. It blocks direct pushes, force pushes, and deletion of `main`, with no bypass actors (including administrators). No approving review is required, so a solo maintainer can merge their own pull requests. Administrators can still edit the ruleset itself.

The version check and release workflow together enforce the release process; a branch rule cannot guarantee that a post-merge publishing job succeeds. Workflow-only tag creation would require a separate GitHub App and tag ruleset; this setup uses the normal built-in token and does not restrict tag creation.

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
| `success_message` | Optional message shown instead of the table when no rows fail, including an empty result. |
| `failures_only` | Set to `true` to show only failing rows in the table; defaults to `false`. |

Each row's `passes` value must be `true` (Pass), `false` (Issue), or `null` (Unknown). Only `false` adds to the issue count and the summary at the top of the dashboard. Optional `result` text overrides the label while keeping that status and styling. `name_detail` adds a code-formatted secondary line below the first column. All displayed values are plain text; HTML is escaped.

For a panel like Unauthorized admin users, set `success_message` to `Pass: all administrator emails use @psdigital.co.nz.` and `failures_only` to `true`. A clear panel renders the message without a table; a failing panel lists only the failed rows. Unknown rows do not count as failures, so use this option when a no-failures message is appropriate for the check.

For custom columns, row keys must match the column keys. A column can also specify code formatting and an empty-value label:

```php
'columns' => [
    'name' => 'Check',
    'expected' => ['label' => 'Expected', 'code' => true],
    'actual' => ['label' => 'Actual', 'code' => true, 'empty' => 'Not configured'],
],
```

## Environment-specific checks

The environment comes from `PS_ENVIRONMENT_TYPE` when defined, otherwise the server's `ENVIRONMENT` variable, defaulting to `production`. Supported values are `development` (local), `testing` (UAT), and `production` (live). The Environment panel shows the detected value and flags unsupported values.

`WP_DEBUG` is expected to be `true` in development/testing and `false` in production. The other default expectations stay the same across environments. These are checks against the site's configuration; the plugin does not change WordPress constants.

Sites can adjust expected values with `ps_dashboard_environment_expected_values`. The filter runs when the checks are evaluated, so it can be added from a theme, site plugin, or MU plugin:

```php
add_filter('ps_dashboard_environment_expected_values', function ($expected, $environment) {
    if ($environment === 'development') {
        // Local sites may not use HTTPS, so omit these checks there.
        unset($expected['FORCE_SSL_ADMIN'], $expected['FORCE_SSL_LOGIN']);
    }
    if ($environment === 'testing') {
        // Keep debugging enabled on UAT, but hide errors from visitors.
        $expected['WP_DEBUG_DISPLAY'] = false;
    }
    return $expected;
}, 10, 2);
```

Expected constants must be explicitly defined and match the expected value and type. Remove a key from the array to omit that check.
