<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel('software-status', [
    'title' => __('Software status', 'ps-dashboard'),
    'rows' => 'ps_dashboard_get_software_checks',
    'columns' => [
        'name' => __('Component', 'ps-dashboard'),
        'version' => ['label' => __('Version', 'ps-dashboard'), 'empty' => __('Unknown', 'ps-dashboard')],
        'minimum' => __('Minimum version', 'ps-dashboard'),
    ],
]);

function ps_dashboard_wordpress_is_up_to_date()
{
    $core = get_site_transient('update_core');
    if (!isset($core->updates) || !is_array($core->updates)) {
        return null;
    }
    if ((!empty($core->last_checked) && $core->last_checked < time() - 2 * DAY_IN_SECONDS)
        || (isset($core->version_checked) && $core->version_checked !== get_bloginfo('version'))) {
        return null;
    }

    $up_to_date = null;
    foreach ($core->updates as $update) {
        if (isset($update->response) && $update->response === 'upgrade') {
            return false;
        }
        if (isset($update->response) && $update->response === 'latest') {
            $up_to_date = true;
        }
    }

    return $up_to_date;
}

function ps_dashboard_get_software_checks()
{
    global $wpdb;

    $database_version = (string) $wpdb->db_server_info();
    $is_mariadb = stripos($database_version, 'MariaDB') !== false;
    $checks = [
        [
            'name' => __('PHP', 'ps-dashboard'),
            'version' => PHP_VERSION,
            'minimum' => PS_Minimum_Versions::MIN_PHP_VERSION,
        ],
        [
            'name' => $is_mariadb ? __('MariaDB', 'ps-dashboard') : __('MySQL', 'ps-dashboard'),
            'version' => $database_version,
            'minimum' => PS_Minimum_Versions::MIN_MYSQL_VERSION,
        ],
    ];
    foreach ($checks as &$check) {
        $known = preg_match('/^(\d+\.\d+(?:\.\d+)?(?:-(?:alpha|beta|RC)\d*)?)/i', $check['version'], $matches);
        $check['passes'] = $known && version_compare($matches[1], $check['minimum'], '>=');
    }
    unset($check);

    if ($is_mariadb) {
        $checks[1]['minimum'] = null;
        $checks[1]['passes'] = false;
        $checks[1]['result'] = __('MySQL required; MariaDB detected', 'ps-dashboard');
    }

    $current = ps_dashboard_wordpress_is_up_to_date();
    array_unshift($checks, [
        'name' => __('WordPress', 'ps-dashboard'),
        'version' => get_bloginfo('version'),
        'passes' => $current,
        'result' => $current === null ? __('Unknown', 'ps-dashboard')
            : ($current ? __('Up to date', 'ps-dashboard') : __('Update available', 'ps-dashboard')),
    ]);
    $theme = wp_get_theme();
    $checks[] = [
        'name' => $theme->get('Name'),
        'version' => $theme->get('Version'),
        'passes' => null,
    ];
    return $checks;
}
