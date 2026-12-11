<?php

defined('ABSPATH') || exit;

function ps_dashboard_get_environment()
{
    $environment = defined('PS_ENVIRONMENT_TYPE')
        ? PS_ENVIRONMENT_TYPE
        : (getenv('ENVIRONMENT') ?: 'production');

    return is_string($environment) ? strtolower(trim($environment)) : 'unknown';
}

final class PS_Minimum_Versions
{
    public const MIN_PHP_VERSION = '8.4';
    public const MIN_MYSQL_VERSION = '8.4';
}

function ps_dashboard_get_allowed_email_domain()
{
    return '@psdigital.co.nz';
}
