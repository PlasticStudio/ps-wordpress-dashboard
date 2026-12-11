<?php

defined('ABSPATH') || exit;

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
        $count += $panel->get_issue_count();
    }

    return $count;
}

function ps_dashboard_get_failed_checks()
{
    if (!ps_dashboard_is_ps_admin()) {
        return [];
    }

    global $ps_dashboard_panels;
    $failures = [];
    foreach ($ps_dashboard_panels ?: [] as $panel) {
        foreach ($panel->get_failures() as $row) {
            $failures[] = [
                'panel' => $panel->get_title(),
                'name' => $row['name'] ?? __('Check', 'ps-dashboard'),
                'details' => $panel->get_failure_details($row),
                'result' => $row['result'],
                'passes' => false,
            ];
        }
    }
    return $failures;
}

function ps_dashboard_render_failure_summary()
{
    // Render with the common component without registering/counting failures twice.
    $summary = new PS_Dashboard_Panel([
        'title' => __('Failed checks', 'ps-dashboard'),
        'rows' => 'ps_dashboard_get_failed_checks',
        'success_message' => __('No failed checks found.', 'ps-dashboard'),
        'columns' => [
            'panel' => __('Panel', 'ps-dashboard'),
            'name' => __('Check', 'ps-dashboard'),
            'details' => __('Details', 'ps-dashboard'),
        ],
    ]);
    $summary->render();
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

        <?php ps_dashboard_render_failure_summary(); ?>

        <?php foreach ($ps_dashboard_panels ?: [] as $panel) : ?>
            <?php $panel->render(); ?>
        <?php endforeach; ?>
    </div>
    <?php
}
