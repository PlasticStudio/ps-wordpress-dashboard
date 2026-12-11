<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel('automatic-updates', [
    'title' => __('Automatic updates', 'ps-dashboard'),
    'rows' => 'ps_dashboard_get_automatic_update_checks',
    'description' => __('Checks minor WordPress updates and all installed plugins, including inactive plugins, using the current WordPress filters and cached update metadata. Must-use plugins are deployed separately. No updates are installed by these checks.', 'ps-dashboard'),
]);

add_action('automatic_updates_complete', 'ps_dashboard_record_automatic_update_results');

function ps_dashboard_record_automatic_update_results($results)
{
    $failed = [];
    foreach ($results as $type => $updates) {
        foreach ($updates as $update) {
            if (is_wp_error($update->result) || !$update->result) {
                $failed[] = $update->name ?? $type;
            }
        }
    }
    update_site_option('ps_dashboard_last_automatic_updates', [
        'timestamp' => time(),
        'failed' => $failed,
    ]);
}

function ps_dashboard_get_automatic_update_checks()
{
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    require_once ABSPATH . 'wp-admin/includes/update.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

    $updater = new WP_Automatic_Updater();
    $enabled = !$updater->is_disabled();
    $checks = [[
        'name' => __('Automatic updater', 'ps-dashboard'),
        'passes' => $enabled,
        'details' => $enabled
            ? __('Enabled after WordPress constants and filters are applied.', 'ps-dashboard')
            : __('Blocked by WordPress settings, a filter, or disallowed file modifications.', 'ps-dashboard'),
    ]];

    // Use a future maintenance release, as WordPress does when testing core policy.
    // Calling should_update() for core can send notification emails; avoid that here.
    $core_item = (object) [
        'current' => get_bloginfo('version') . '.1.next.minor',
        'version' => get_bloginfo('version') . '.1.next.minor',
    ];
    $minor_enabled = (bool) apply_filters(
        'auto_update_core',
        Core_Upgrader::should_update_to_version($core_item->current),
        $core_item
    );
    $skin = new Automatic_Upgrader_Skin();
    $core_access = $enabled && $skin->request_filesystem_credentials(false, ABSPATH)
        && !$updater->is_vcs_checkout(ABSPATH);
    $checks[] = [
        'name' => __('WordPress minor updates', 'ps-dashboard'),
        'passes' => $enabled ? ($minor_enabled && $core_access) : null,
        'details' => !$enabled
            ? __('Blocked by the automatic updater setting above.', 'ps-dashboard')
            : (!$minor_enabled
                ? __('Maintenance and security updates are disabled by core policy, filters, or a recorded core failure.', 'ps-dashboard')
                : ($core_access
                    ? __('Minor-update policy is enabled and filesystem/VCS checks pass. Future release requirements are checked when an update is offered.', 'ps-dashboard')
                    : __('Unattended filesystem access is unavailable, or WordPress detected a version-control checkout.', 'ps-dashboard'))),
    ];

    $updates = get_site_transient('update_plugins');
    foreach (get_plugins() as $file => $plugin) {
        $pending = isset($updates->response[$file]);
        $offer = $updates->response[$file] ?? $updates->no_update[$file] ?? null;
        $item = (object) array_merge([
            'plugin' => $file,
            'slug' => dirname($file) === '.' ? basename($file, '.php') : dirname($file),
            'id' => $file,
            'new_version' => $plugin['Version'],
            'package' => '',
        ], (array) $offer);
        // WordPress evaluates server flags, saved preferences, filters, PHP,
        // filesystem access and VCS status. This does not install an update.
        $allowed = $enabled && $updater->should_update('plugin', $item, WP_PLUGIN_DIR);
        $details = $allowed
            ? ($pending
                ? __('The pending update is eligible for automatic installation.', 'ps-dashboard')
                : __('Enabled for the current metadata. Eligibility is checked again when a new version is offered.', 'ps-dashboard'))
            : __('Disabled by effective plugin policy, incompatible PHP requirements, filesystem access, or a version-control checkout.', 'ps-dashboard');
        if ($pending && empty($item->package)) {
            $allowed = false;
            $details = __('An update is listed, but no download package is available.', 'ps-dashboard');
        }
        $checks[] = [
            'name' => ($plugin['Name'] ?: $file) . ' (' . $file . ')',
            'passes' => $enabled ? (bool) $allowed : null,
            'details' => $enabled ? $details : __('Blocked by the automatic updater setting above.', 'ps-dashboard'),
        ];
    }

    $last = get_site_option('ps_dashboard_last_automatic_updates', []);
    $checks[] = [
        'name' => __('Last automatic-update batch', 'ps-dashboard'),
        'passes' => empty($last['timestamp']) ? null : empty($last['failed']),
        'details' => empty($last['timestamp'])
            ? __('No automatic-update results have been recorded since monitoring started. No update may have been needed.', 'ps-dashboard')
            : sprintf(
                /* translators: 1: Date and time of the latest batch, 2: Result summary. */
                __('%1$s: %2$s', 'ps-dashboard'),
                ps_dashboard_format_timestamp((int) $last['timestamp']),
                empty($last['failed'])
                    ? __('All attempted updates in that batch succeeded.', 'ps-dashboard')
                    : sprintf(
                        /* translators: %s: Names of components whose automatic updates failed. */
                        __('Failed in that batch: %s. Review the current versions and update status.', 'ps-dashboard'),
                        implode(', ', $last['failed'])
                    )
            ),
    ];

    return $checks;
}
