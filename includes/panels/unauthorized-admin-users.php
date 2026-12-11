<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel('unauthorized-admin-users', [
    'title' => __('Unauthorized admin users', 'ps-dashboard'),
    'rows' => 'ps_dashboard_get_unauthorized_admin_checks',
    'columns' => [
        'name' => __('Administrator', 'ps-dashboard'),
        'email' => __('Email', 'ps-dashboard'),
    ],
    'failures_only' => true,
    'success_message' => sprintf(
        /* translators: %s: Allowed administrator email domain, including @. */
        __('Pass: all administrator emails use %s.', 'ps-dashboard'),
        ps_dashboard_get_allowed_email_domain()
    ),
]);

function ps_dashboard_get_unauthorized_admin_checks()
{
    $allowed_domain = ps_dashboard_get_allowed_email_domain();
    $checks = [];
    $admins = get_users([
        'role' => 'administrator',
        'orderby' => 'display_name',
        'order' => 'ASC',
    ]);
    foreach ($admins as $admin) {
        $email = strtolower(trim($admin->user_email));
        if (substr($email, -strlen($allowed_domain)) !== $allowed_domain) {
            $checks[] = [
                'name' => $admin->display_name,
                'email' => $admin->user_email,
                'passes' => false,
            ];
        }
    }
    return $checks;
}
