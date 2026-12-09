<?php

defined('ABSPATH') || exit;

final class PS_Minimum_Versions
{
    public const MIN_PHP_VERSION = '8.4';
    public const MIN_MYSQL_VERSION = '8.4';
}

function ps_dashboard_get_allowed_email_domain()
{
    $domain = defined('PS_DASHBOARD_ALLOWED_EMAIL_DOMAIN')
        ? PS_DASHBOARD_ALLOWED_EMAIL_DOMAIN
        : 'psdigital.co.nz';
    $domain = is_string($domain) ? strtolower(ltrim(trim($domain), '@')) : '';

    return '@' . ($domain !== '' ? $domain : 'psdigital.co.nz');
}
