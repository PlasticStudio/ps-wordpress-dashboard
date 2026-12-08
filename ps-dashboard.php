<?php
/**
 * Plugin Name: PS Dashboard
 * Description: Adds a software status page to the WordPress dashboard.
 * Version: 1.0.0
 * Author: Brad
 * Text Domain: ps-dashboard
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/status-page.php';

require_once __DIR__ . '/includes/panels/unauthorized-admin-users.php';
require_once __DIR__ . '/includes/panels/software-status.php';
require_once __DIR__ . '/includes/panels/environment.php';
