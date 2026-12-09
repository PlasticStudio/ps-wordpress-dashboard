<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel(
    __('Unauthorized admin users', 'ps-dashboard'),
    'ps_dashboard_render_unauthorized_admin_users',
    'manage_options',
    'ps_dashboard_get_unauthorized_admin_issue_count'
);

function ps_dashboard_get_unauthorized_admin_issue_count()
{
    $allowed_domain = ps_dashboard_get_allowed_email_domain();
    $admins = get_users([
        'role' => 'administrator',
        'orderby' => 'display_name',
        'order' => 'ASC',
    ]);

    $unauthorized_count = 0;

    foreach ($admins as $admin) {
        $email = strtolower(trim($admin->user_email));
        if (substr($email, -strlen($allowed_domain)) !== $allowed_domain) {
            $unauthorized_count++;
        }
    }

    return $unauthorized_count;
}

function ps_dashboard_render_unauthorized_admin_users()
{
    $allowed_domain = ps_dashboard_get_allowed_email_domain();
    $admins = get_users([
        'role' => 'administrator',
        'orderby' => 'display_name',
        'order' => 'ASC',
    ]);

    $unauthorized = array_filter($admins, function ($admin) use ($allowed_domain) {
        $email = strtolower(trim($admin->user_email));
        return substr($email, -strlen($allowed_domain)) !== $allowed_domain;
    });
    ?>
    <?php if (!$unauthorized) : ?>
        <p class="ps-dashboard-pass">
            <?php
            echo esc_html(sprintf(
                /* translators: %s: Allowed administrator email domain, including @. */
                __('Pass: all administrator emails use %s.', 'ps-dashboard'),
                $allowed_domain
            ));
            ?>
        </p>
    <?php else : ?>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th scope="col"><?php esc_html_e('Administrator', 'ps-dashboard'); ?></th>
                    <th scope="col"><?php esc_html_e('Email', 'ps-dashboard'); ?></th>
                    <th scope="col"><?php esc_html_e('Result', 'ps-dashboard'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($unauthorized as $admin) : ?>
                    <tr class="ps-dashboard-panel--fail">
                        <th scope="row"><?php echo esc_html($admin->display_name); ?></th>
                        <td><?php echo esc_html($admin->user_email); ?></td>
                        <td><span class="ps-dashboard-fail"><?php esc_html_e('Fail', 'ps-dashboard'); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif;
}
