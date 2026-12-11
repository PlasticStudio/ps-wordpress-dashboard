<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel('environment', [
    'title' => __('Environment', 'ps-dashboard'),
    'rows' => 'ps_dashboard_get_environment_checks',
    'description' => __('Checks the current constant values against the expected WordPress configuration. Missing constants and incorrect values count as issues.', 'ps-dashboard'),
    'columns' => [
        'name' => ['label' => __('Constant', 'ps-dashboard'), 'code' => true],
        'expected' => ['label' => __('Expected value', 'ps-dashboard'), 'code' => true],
        'actual' => ['label' => __('Actual value', 'ps-dashboard'), 'code' => true],
    ],
]);

function ps_dashboard_get_environment_checks()
{
    $expected_values = [
        'WP_AUTO_UPDATE_CORE' => 'minor',
        'AUTOMATIC_UPDATER_DISABLED' => false,
        'DISALLOW_FILE_EDIT' => true,
        'DISALLOW_FILE_MODS' => false,
        'FORCE_SSL_ADMIN' => true,
        'FORCE_SSL_LOGIN' => true,
        'WP_DEBUG' => false,
    ];
    $checks = [];

    foreach ($expected_values as $name => $expected) {
        $defined = defined($name);
        $actual = $defined ? constant($name) : null;
        $checks[] = [
            'name' => $name,
            'expected' => var_export($expected, true),
            'actual' => $defined ? var_export($actual, true) : __('Not defined', 'ps-dashboard'),
            'passes' => $defined && $actual === $expected,
        ];
    }

    return $checks;
}
