<?php
/**
 * Plugin Name: PS Dashboard
 * Description: Adds a software status page to the WordPress dashboard.
 * Version: 1.0.0
 * Author: Brad
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ps-dashboard
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/status-page.php';

require_once __DIR__ . '/includes/panels/unauthorized-admin-users.php';
require_once __DIR__ . '/includes/panels/software-status.php';
require_once __DIR__ . '/includes/panels/environment.php';
