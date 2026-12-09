<?php

defined('ABSPATH') || exit;

function ps_dashboard_register_panel($title, $callback, $capability = 'manage_options', $issue_callback = null)
{
    global $ps_dashboard_panels;

    $ps_dashboard_panels[] = [
        'title' => $title,
        'callback' => $callback,
        'capability' => $capability,
        'issue_callback' => $issue_callback,
    ];
}

function ps_dashboard_is_ps_admin()
{
    $allowed_domain = ps_dashboard_get_allowed_email_domain();
    $user = wp_get_current_user();

    if (!current_user_can('manage_options')) {
        return false;
    }

    $email = strtolower(trim($user->user_email));
    return substr($email, -strlen($allowed_domain)) === $allowed_domain;
}

function ps_dashboard_get_issue_count()
{
    if (!ps_dashboard_is_ps_admin()) {
        return 0;
    }

    global $ps_dashboard_panels;

    $count = 0;

    foreach ($ps_dashboard_panels ?: [] as $panel) {
        if (
            !empty($panel['issue_callback'])
            && is_callable($panel['issue_callback'])
            && current_user_can($panel['capability'])
        ) {
            $count += max(0, (int) call_user_func($panel['issue_callback']));
        }
    }

    return $count;
}

add_action('admin_notices', function () {
    if (!ps_dashboard_is_ps_admin()) {
        return;
    }

    $issue_count = ps_dashboard_get_issue_count();
    if ($issue_count < 1) {
        return;
    }

    $status_url = admin_url('index.php?page=ps-status');
    ?>
    <div class="notice notice-error">
        <p>
            <?php
            echo esc_html(
                sprintf(
                    /* translators: %d: Number of issues found. */
                    _n(
                        '%d issue found. Please review.',
                        '%d issues found. Please review.',
                        $issue_count,
                        'ps-dashboard'
                    ),
                    $issue_count
                )
            );
            ?>
            <a href="<?php echo esc_url($status_url); ?>">
                <?php esc_html_e('View status', 'ps-dashboard'); ?>
            </a>
        </p>
    </div>
    <?php
});

add_action('admin_menu', function () {
    if (!ps_dashboard_is_ps_admin()) {
        return;
    }

    add_dashboard_page(
        __('Status', 'ps-dashboard'),
        __('Status', 'ps-dashboard'),
        'manage_options',
        'ps-status',
        'ps_dashboard_render_status_page'
    );
});

function ps_dashboard_render_status_page()
{
    if (!ps_dashboard_is_ps_admin()) {
        wp_die(
            esc_html__('You do not have permission to view this page.', 'ps-dashboard'),
            '',
            ['response' => 403]
        );
    }

    global $ps_dashboard_panels;
    ?>
    <div class="wrap ps-dashboard-status">
        <h1><?php esc_html_e('Status', 'ps-dashboard'); ?></h1>

        <style>
            .ps-dashboard-status .ps-dashboard-panel { margin-top: 20px; }
            .ps-dashboard-status .ps-dashboard-panel--fail { background: #facfd2; }
            .ps-dashboard-status .widefat tr.ps-dashboard-panel--fail > * { background: #facfd2; }
            .ps-dashboard-status .ps-dashboard-fail { color: #b32d2e; font-weight: 600; }
            .ps-dashboard-status .ps-dashboard-pass { color: #1a7f37; font-weight: 600; }
        </style>

        <?php foreach ($ps_dashboard_panels ?: [] as $panel) : ?>
            <?php if (!current_user_can($panel['capability'])) : ?>
                <?php continue; ?>
            <?php endif; ?>

            <section class="ps-dashboard-panel">
                <h2><?php echo esc_html($panel['title']); ?></h2>
                <?php call_user_func($panel['callback']); ?>
            </section>
        <?php endforeach; ?>
    </div>
    <?php
}
