<?php
/**
 * Plugin Name: PS Dashboard
 * Description: A WordPress health/status dashboard for PS/digital sites.
 * Version: 1.0.0
 * Plugin URI: https://github.com/PlasticStudio/ps-wordpress-dashboard
 * Update URI: https://github.com/PlasticStudio/ps-wordpress-dashboard
 * Author: Brad
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ps-dashboard
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/includes/updates.php';
ps_dashboard_register_updates(__FILE__);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/checks.php';
require_once __DIR__ . '/includes/panel.php';
require_once __DIR__ . '/includes/status-page.php';

require_once __DIR__ . '/includes/panels/unauthorized-admin-users.php';
require_once __DIR__ . '/includes/panels/environment.php';
require_once __DIR__ . '/includes/panels/automatic-updates.php';
require_once __DIR__ . '/includes/panels/cron-health.php';
require_once __DIR__ . '/includes/panels/software-status.php';
require_once __DIR__ . '/includes/panels/plugin-status.php';

add_action('init', function () {
    /**
     * Register site-specific panels after plugins and the theme have loaded.
     * Use ps_dashboard_register_panel() with a unique ID and a panel definition.
     */
    do_action('ps_dashboard_register_panels');
}, 20);
