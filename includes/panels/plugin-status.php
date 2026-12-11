<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel('plugin-status', [
    'title' => __('Plugin status', 'ps-dashboard'),
    'rows' => 'ps_dashboard_get_plugin_status_checks',
    'description' => __('Includes active, inactive, and must-use plugins. Uses cached WordPress update information; missing data, data older than 48 hours, and data for a different installed version are shown as Unknown.', 'ps-dashboard'),
    'columns' => [
        'name' => __('Plugin', 'ps-dashboard'),
        'state' => __('State', 'ps-dashboard'),
        'version' => ['label' => __('Installed version', 'ps-dashboard'), 'empty' => __('Unknown', 'ps-dashboard')],
        'available' => __('Available version', 'ps-dashboard'),
    ],
]);

function ps_dashboard_get_plugin_status_checks()
{
    require_once ABSPATH . 'wp-admin/includes/plugin.php';

    $updates = get_site_transient('update_plugins');
    $fresh = empty($updates->last_checked) || $updates->last_checked >= time() - 2 * DAY_IN_SECONDS;
    $rows = [];
    foreach (get_plugins() as $file => $plugin) {
        $offer = $updates->response[$file] ?? null;
        $known = $updates->no_update[$file] ?? null;
        $matches_installed = !isset($updates->checked[$file]) || $updates->checked[$file] === $plugin['Version'];
        $pending = $fresh && $matches_installed && $offer
            && (empty($offer->new_version) || version_compare($offer->new_version, $plugin['Version'], '>'));
        $current = $fresh && $matches_installed && $known
            && (!empty($known->new_version) && version_compare($known->new_version, $plugin['Version'], '=='));
        $rows[] = [
            'name' => $plugin['Name'] ?: $file,
            'name_detail' => $file,
            'version' => $plugin['Version'],
            'state' => is_plugin_active($file) ? __('Active', 'ps-dashboard') : __('Inactive', 'ps-dashboard'),
            'available' => $pending ? ($offer->new_version ?? '') : '',
            'passes' => $pending ? false : ($current ? true : null),
            'result' => $pending ? __('Update available', 'ps-dashboard') : ($current ? __('Up to date', 'ps-dashboard') : __('Unknown', 'ps-dashboard')),
        ];
    }
    foreach (get_mu_plugins() as $file => $plugin) {
        $rows[] = [
            'name' => $plugin['Name'] ?: $file,
            'name_detail' => $file,
            'version' => $plugin['Version'],
            'state' => __('Must-use', 'ps-dashboard'),
            'available' => '',
            'passes' => null,
            'result' => __('Managed separately', 'ps-dashboard'),
        ];
    }
    return $rows;
}
