<?php

defined('ABSPATH') || exit;

function ps_dashboard_count_failed_checks($checks)
{
    return count(array_filter($checks, function ($check) {
        return $check['passes'] === false;
    }));
}

function ps_dashboard_format_timestamp($timestamp)
{
    return wp_date(get_option('date_format') . ' ' . get_option('time_format'), $timestamp);
}
