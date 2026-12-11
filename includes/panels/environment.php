<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel('environment', [
    'title' => __('Environment', 'ps-dashboard'),
    'rows' => 'ps_dashboard_get_environment_checks',
    'description' => __('Checks the current constants against the expected configuration for this environment. By default, debugging is expected on in testing/development and off in production. Missing constants and incorrect values count as issues.', 'ps-dashboard'),
    'columns' => [
        'name' => ['label' => __('Constant', 'ps-dashboard'), 'code' => true],
        'expected' => ['label' => __('Expected value', 'ps-dashboard'), 'code' => true],
        'actual' => ['label' => __('Actual value', 'ps-dashboard'), 'code' => true],
    ],
]);

function ps_dashboard_get_environment_checks()
{
    $environment = ps_dashboard_get_environment();
    $expected_values = apply_filters('ps_dashboard_environment_expected_values', [
        'WP_AUTO_UPDATE_CORE' => 'minor',
        'AUTOMATIC_UPDATER_DISABLED' => false,
        'DISALLOW_FILE_EDIT' => true,
        'DISALLOW_FILE_MODS' => false,
        'FORCE_SSL_ADMIN' => true,
        'FORCE_SSL_LOGIN' => true,
        'WP_DEBUG' => in_array($environment, ['testing', 'development'], true),
    ], $environment);
    $checks = [[
        'name' => __('Environment', 'ps-dashboard'),
        'expected' => 'development, testing, production',
        'actual' => $environment,
        'passes' => in_array($environment, ['development', 'testing', 'production'], true),
    ]];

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
