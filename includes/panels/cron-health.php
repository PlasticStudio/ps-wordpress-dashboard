<?php

defined('ABSPATH') || exit;

ps_dashboard_register_panel('cron-health', [
    'title' => __('Cron health', 'ps-dashboard'),
    'rows' => 'ps_dashboard_get_cron_checks',
    'description' => __('Inspects the existing event queue and observes cron requests and scheduled callbacks after activation. No additional events are scheduled. Callback completion does not prove an external operation succeeded. Times use the site timezone.', 'ps-dashboard'),
]);

add_action('wp_loaded', 'ps_dashboard_observe_cron', PHP_INT_MAX);

function ps_dashboard_observe_cron()
{
    $is_cron = wp_doing_cron();
    $is_cli = defined('WP_CLI') && WP_CLI;
    if (!$is_cron && !$is_cli) {
        return;
    }
    if ($is_cron) {
        update_option('ps_dashboard_cron_last_request', time(), false);
    }

    // Observe existing callbacks in HTTP cron and WP-CLI without scheduling work.
    $observed = [];
    foreach ((array) _get_cron_array() as $hooks) {
        foreach ($hooks as $hook => $events) {
            if (isset($observed[$hook]) || has_action($hook) === false) {
                continue;
            }
            $observed[$hook] = true;
            add_action($hook, function () use ($hook, $is_cli) {
                update_option('ps_dashboard_cron_last_execution', [
                    'timestamp' => time(),
                    'hook' => $hook,
                    'runner' => $is_cli ? 'WP-CLI' : 'WP-Cron',
                ], false);
            }, PHP_INT_MAX, 0);
        }
    }
}

function ps_dashboard_get_cron_checks()
{
    $now = time();
    $grace = 15 * MINUTE_IN_SECONDS;
    $disabled = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;
    $checks = [[
        'name' => __('Cron trigger', 'ps-dashboard'),
        'passes' => null,
        'result' => __('Information', 'ps-dashboard'),
        'details' => $disabled
            ? __('Visitor-triggered WP-Cron is disabled. A server cron job or WP-CLI runner must execute scheduled events.', 'ps-dashboard')
            : __('Visitor-triggered WP-Cron is enabled. Execution depends on traffic or a server runner.', 'ps-dashboard'),
    ]];

    $request = (int) get_option('ps_dashboard_cron_last_request', 0);
    $checks[] = [
        'name' => __('Last cron request observed', 'ps-dashboard'),
        'passes' => null,
        'result' => $request ? __('Observed', 'ps-dashboard') : __('Unknown', 'ps-dashboard'),
        'details' => $request
            ? ps_dashboard_format_timestamp($request)
            : __('No HTTP cron request observed since monitoring started. WP-CLI executions are recorded below when a scheduled hook runs.', 'ps-dashboard'),
    ];
    $last = get_option('ps_dashboard_cron_last_execution', []);
    $checks[] = [
        'name' => __('Last scheduled hook observed', 'ps-dashboard'),
        'passes' => null,
        'result' => empty($last['timestamp']) ? __('Unknown', 'ps-dashboard') : __('Observed', 'ps-dashboard'),
        'details' => empty($last['timestamp'])
            ? __('No scheduled callback completion observed yet. Historical runs before activation are unavailable.', 'ps-dashboard')
            : sprintf(
                /* translators: 1: Hook name, 2: Date and time, 3: Runner name. */
                __('%1$s completed its callbacks at %2$s via %3$s.', 'ps-dashboard'),
                $last['hook'],
                ps_dashboard_format_timestamp((int) $last['timestamp']),
                $last['runner']
            ),
    ];

    $overdue_count = 0;
    $overdue_hooks = [];
    $count = 0;
    $next = null;
    foreach ((array) _get_cron_array() as $timestamp => $hooks) {
        foreach ($hooks as $hook => $events) {
            $count += count($events);
            if ((int) $timestamp >= $now && ($next === null || (int) $timestamp < $next)) {
                $next = (int) $timestamp;
            }
            if ((int) $timestamp >= $now - $grace) {
                continue;
            }
            $overdue_count += count($events);
            if (count($overdue_hooks) < 10) {
                $overdue_hooks[] = $hook . ' (' . ps_dashboard_format_timestamp((int) $timestamp) . ')';
            }
        }
    }
    $checks[] = [
        'name' => __('Scheduled events', 'ps-dashboard'),
        'passes' => null,
        'result' => __('Information', 'ps-dashboard'),
        'details' => sprintf(
            /* translators: 1: Number of scheduled events, 2: Next event time or explanation. */
            __('%1$d events scheduled. %2$s', 'ps-dashboard'),
            $count,
            $next === null
                ? __('No future event is scheduled.', 'ps-dashboard')
                : sprintf(
                    /* translators: %s: Next future event date and time. */
                    __('Next future event: %s.', 'ps-dashboard'),
                    ps_dashboard_format_timestamp($next)
                )
        ),
    ];
    $checks[] = [
        'name' => __('Overdue scheduled tasks', 'ps-dashboard'),
        'passes' => $overdue_count === 0,
        'details' => $overdue_count
            ? sprintf(
                /* translators: 1: Number of overdue events, 2: Up to ten hook names and scheduled times. */
                __('%1$d events are more than 15 minutes overdue. First hooks: %2$s', 'ps-dashboard'),
                $overdue_count,
                implode(', ', $overdue_hooks)
            )
            : __('No scheduled events are more than 15 minutes overdue.', 'ps-dashboard'),
    ];

    return $checks;
}
