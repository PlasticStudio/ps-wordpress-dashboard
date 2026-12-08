<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel(
    __('Software status', 'ps-dashboard'),
    'ps_dashboard_render_software_status',
    'manage_options',
    'ps_dashboard_get_software_issue_count'
);

function ps_dashboard_wordpress_is_up_to_date()
{
    $core = get_site_transient('update_core');
    if (!isset($core->updates) || !is_array($core->updates)) {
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
        [__('PHP', 'ps-dashboard'), PHP_VERSION, PS_Minimum_Versions::MIN_PHP_VERSION],
        [
            $is_mariadb ? __('MariaDB', 'ps-dashboard') : __('MySQL', 'ps-dashboard'),
            $database_version,
            PS_Minimum_Versions::MIN_MYSQL_VERSION,
        ],
    ];

    foreach ($checks as &$check) {
        $version = (string) $check[1];
        $known = preg_match('/^(\d+\.\d+(?:\.\d+)?(?:-(?:alpha|beta|RC)\d*)?)/i', $version, $matches);
        $check[] = $known && version_compare($matches[1], $check[2], '>=');
    }
    unset($check);

    if ($is_mariadb) {
        $checks[1] = [
            __('MariaDB', 'ps-dashboard'),
            $database_version,
            null,
            false,
            __('MySQL required; MariaDB detected', 'ps-dashboard'),
        ];
    }

    array_unshift($checks, [
        __('WordPress', 'ps-dashboard'),
        get_bloginfo('version'),
        null,
        ps_dashboard_wordpress_is_up_to_date(),
    ]);

    return $checks;
}

function ps_dashboard_get_software_issue_count()
{
    $count = 0;

    foreach (ps_dashboard_get_software_checks() as $check) {
        if ($check[3] === false) {
            $count++;
        }
    }

    return $count;
}

function ps_dashboard_render_software_status()
{
    require_once ABSPATH . 'wp-admin/includes/plugin.php';

    $theme = wp_get_theme();
    $rows = ps_dashboard_get_software_checks();
    $rows[] = [$theme->get('Name'), $theme->get('Version'), null, null];

    $active_plugins = array_filter(get_plugins(), function ($file) {
        return is_plugin_active($file);
    }, ARRAY_FILTER_USE_KEY);

    foreach ([$active_plugins, get_mu_plugins()] as $plugins) {
        foreach ($plugins as $file => $plugin) {
            $rows[] = [
                $plugin['Name'] ?: $file,
                $plugin['Version'],
                null,
                null,
            ];
        }
    }
    ?>
    <table class="widefat striped">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e('Component', 'ps-dashboard'); ?></th>
                <th scope="col"><?php esc_html_e('Version', 'ps-dashboard'); ?></th>
                <th scope="col"><?php esc_html_e('Minimum version', 'ps-dashboard'); ?></th>
                <th scope="col"><?php esc_html_e('Result', 'ps-dashboard'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row) : ?>
                <?php [$name, $version, $minimum, $passes] = $row; ?>
                <tr<?php if ($passes === false) : ?> class="ps-dashboard-panel--fail"<?php endif; ?>>
                    <th scope="row"><?php echo esc_html($name); ?></th>
                    <td><?php echo esc_html($version !== '' ? $version : __('Unknown', 'ps-dashboard')); ?></td>
                    <td><?php echo esc_html($minimum === null ? '—' : $minimum); ?></td>
                    <td>
                        <?php if ($passes === null) : ?>
                            <?php esc_html_e('Not checked', 'ps-dashboard'); ?>
                        <?php else : ?>
                            <span class="<?php echo $passes ? 'ps-dashboard-pass' : 'ps-dashboard-fail'; ?>">
                                <?php
                                if (isset($row[4])) {
                                    echo esc_html($row[4]);
                                } elseif ($minimum === null) {
                                    echo esc_html($passes ? __('Up to date', 'ps-dashboard') : __('Update available', 'ps-dashboard'));
                                } else {
                                    echo esc_html($passes ? __('Pass', 'ps-dashboard') : __('Issue', 'ps-dashboard'));
                                }
                                ?>
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}
