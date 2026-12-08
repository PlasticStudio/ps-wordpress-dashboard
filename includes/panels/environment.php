<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel(
    __('Environment', 'ps-dashboard'),
    'ps_dashboard_render_environment',
    'manage_options',
    'ps_dashboard_get_environment_issue_count'
);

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
            'expected' => $expected,
            'actual' => $actual,
            'defined' => $defined,
            'passes' => $defined && $actual === $expected,
        ];
    }

    return $checks;
}

function ps_dashboard_get_environment_issue_count()
{
    $count = 0;

    foreach (ps_dashboard_get_environment_checks() as $check) {
        if (!$check['passes']) {
            $count++;
        }
    }

    return $count;
}

function ps_dashboard_render_environment()
{
    ?>
    <p><?php esc_html_e('Checks the current constant values against the expected WordPress configuration. Missing constants and incorrect values count as issues.', 'ps-dashboard'); ?></p>
    <table class="widefat striped">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e('Constant', 'ps-dashboard'); ?></th>
                <th scope="col"><?php esc_html_e('Expected value', 'ps-dashboard'); ?></th>
                <th scope="col"><?php esc_html_e('Actual value', 'ps-dashboard'); ?></th>
                <th scope="col"><?php esc_html_e('Result', 'ps-dashboard'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (ps_dashboard_get_environment_checks() as $check) : ?>
                <tr<?php if (!$check['passes']) : ?> class="ps-dashboard-panel--fail"<?php endif; ?>>
                    <th scope="row"><code><?php echo esc_html($check['name']); ?></code></th>
                    <td><code><?php echo esc_html(var_export($check['expected'], true)); ?></code></td>
                    <td>
                        <?php if ($check['defined']) : ?>
                            <code><?php echo esc_html(var_export($check['actual'], true)); ?></code>
                        <?php else : ?>
                            <?php esc_html_e('Not defined', 'ps-dashboard'); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="<?php echo $check['passes'] ? 'ps-dashboard-pass' : 'ps-dashboard-fail'; ?>">
                            <?php echo esc_html($check['passes'] ? __('Pass', 'ps-dashboard') : __('Issue', 'ps-dashboard')); ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}
