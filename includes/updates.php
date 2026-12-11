<?php
/**
 * Updates from packaged GitHub releases.
 */

defined('ABSPATH') || exit;

function ps_dashboard_register_updates($plugin_file) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';

    $checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
        'https://github.com/PlasticStudio/ps-wordpress-dashboard/',
        $plugin_file,
        'ps-dashboard'
    );

    $token = defined('PS_DASHBOARD_GITHUB_TOKEN')
        ? PS_DASHBOARD_GITHUB_TOKEN
        : getenv('PS_DASHBOARD_GITHUB_TOKEN');
    if (is_string($token) && trim($token) !== '') {
        $checker->setAuthentication(trim($token));
    }

    $api = $checker->getVcsApi();
    $api->enableReleaseAssets(
        '/^ps-dashboard-\d+\.\d+\.\d+\.zip$/',
        \YahnisElsts\PluginUpdateChecker\v6p0\Vcs\Api::REQUIRE_RELEASE_ASSETS
    );

    // Never offer an unbuilt tag or branch if a release ZIP is unavailable.
    add_filter('puc_vcs_update_detection_strategies-ps-dashboard', function () use ($api) {
        return array(array($api, 'getLatestRelease'));
    });
}
