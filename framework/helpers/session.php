<?php

// The session cookie's domain (2.41.0, SESSION_DOMAIN): a pure function, loaded by initialize.php before the classes,
// by Doctor and by the tests

if (!function_exists('caligrafySessionDomain')) {
    /**
     * The domain of the session cookie for SESSION_DOMAIN (2.41.0): '.example.com' when the setting is a domain name and the
     * host of the request is that domain or one of its subdomains, '' otherwise (the cookie stays the host's own)
     * @param string $setting SESSION_DOMAIN, with or without its leading dot: example.com or .example.com
     * @param string $host the host of the request, with or without its port
     */
    function caligrafySessionDomain(string $setting, string $host): string
    {
        $domain = strtolower(trim(trim($setting), '.'));
        $host = strtolower(preg_replace('/:\d+$/', '', trim($host)));
        if ($domain === '' || $host === '' || !preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,62}$/', $domain)) {
            return '';
        }
        return $host === $domain || substr($host, -strlen($domain) - 1) === '.' . $domain ? '.' . $domain : '';
    }
}
