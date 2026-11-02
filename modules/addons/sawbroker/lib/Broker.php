<?php

namespace SawBroker;

require_once __DIR__ . '/Lang.php';

class Broker
{
    const DEFAULT_BROKER_URL = 'https://buy.saw.com';
    const AFFILIATE_SIGNUP_PATH = '/affiliates';
    const AFFILIATE_LOGIN_PATH = '/affiliates/login';
    const AFFILIATE_ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    const DEFAULT_SELECTORS = '.domain-checker-unavailable, .domain-lookup-result.unavailable, .domain-search-result.unavailable';
    // Shown on the intro page only; the charged amount is the Stripe price on buy.saw.com.
    const FEE = '$19.95';
    const TRUSTPILOT_SCORE = '4.9';
    const MAX_DOMAIN = 253;

    public static function unavailableSelectors(array $settings)
    {
        $raw = isset($settings['selectors']) && trim($settings['selectors']) !== ''
            ? $settings['selectors']
            : self::DEFAULT_SELECTORS;

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public static function isConfigured(array $settings)
    {
        return self::configurationProblems($settings) === [];
    }

    /**
     * Why the module is dormant, in words an admin can act on. Staying silent
     * for customers is deliberate; staying silent for the admin is not.
     */
    public static function configurationProblems(array $settings)
    {
        $problems = [];

        if (self::affiliateId($settings) === '') {
            $problems[] = 'Affiliate ID is empty — customers cannot be credited to you without it.';
        }

        if (self::brokerUrl($settings) === '') {
            $problems[] = 'Broker Site URL must be a valid https:// address.';
        }

        return $problems;
    }

    /**
     * WHMCS writes 'on' for a ticked yesno field, but older saved values and
     * hand-edited rows show up as 'yes' or '1'.
     */
    public static function enabled(array $settings, $key, $default = false)
    {
        if (!isset($settings[$key])) {
            return $default;
        }

        return in_array(strtolower(trim($settings[$key])), ['on', 'yes', '1', 'true'], true);
    }

    /**
     * Not a configuration problem: older registrar IDs may predate the UUID format,
     * and blocking on them would take a working module offline.
     */
    public static function affiliateIdLooksValid(array $settings)
    {
        return (bool) preg_match(self::AFFILIATE_ID_PATTERN, self::affiliateId($settings));
    }

    public static function affiliateSignupUrl(array $settings = [])
    {
        return self::brokerSiteUrl($settings) . self::AFFILIATE_SIGNUP_PATH;
    }

    public static function affiliateLoginUrl(array $settings = [])
    {
        return self::brokerSiteUrl($settings) . self::AFFILIATE_LOGIN_PATH;
    }

    private static function brokerSiteUrl(array $settings)
    {
        $brokerUrl = self::brokerUrl($settings);

        return $brokerUrl !== '' ? $brokerUrl : self::DEFAULT_BROKER_URL;
    }

    public static function affiliateId(array $settings)
    {
        return trim((string) (isset($settings['affiliateId']) ? $settings['affiliateId'] : ''));
    }

    public static function brokerUrl(array $settings)
    {
        $url = trim((string) (isset($settings['brokerUrl']) ? $settings['brokerUrl'] : ''));
        if ($url === '') {
            $url = self::DEFAULT_BROKER_URL;
        }

        $parts = parse_url($url);
        if ($parts === false
            || filter_var($url, FILTER_VALIDATE_URL) === false
            || strtolower(isset($parts['scheme']) ? $parts['scheme'] : '') !== 'https'
            || !isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            return '';
        }

        return rtrim($url, '/');
    }

    public static function hireUrl(array $settings, $domain)
    {
        $query = ['registrarId' => self::affiliateId($settings)];
        if ($domain !== '') {
            $query['domain'] = $domain;
        }

        return self::brokerUrl($settings) . '/acquire?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    public static function requestedDomain($value)
    {
        $domain = self::normalizeDomain($value);

        return self::isValidDomain($domain) ? $domain : '';
    }

    /**
     * Unicode labels are punycoded rather than stripped — dropping non-ASCII
     * characters would turn münchen.de into the valid but wrong mnchen.de.
     */
    public static function normalizeDomain($value)
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');
        $value = preg_replace('#^https?://#', '', $value);
        $value = preg_replace('#^www\.#', '', $value);
        $value = explode('/', $value)[0];
        $value = preg_replace('/[^\p{L}\p{N}.\-]/u', '', $value);

        if ($value !== '' && !preg_match('/^[a-z0-9.\-]+$/', $value) && function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii($value, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($ascii !== false) {
                $value = $ascii;
            }
        }

        return $value;
    }

    public static function isValidDomain($domain)
    {
        if (mb_strlen($domain) > self::MAX_DOMAIN) {
            return false;
        }

        // LDH labels: no leading/trailing dash, but internal doubles are legal so
        // punycode (xn--) survives. TLD is alphabetic or itself punycoded.
        return (bool) preg_match('/^([a-z0-9]([a-z0-9\-]{0,61}[a-z0-9])?\.)+([a-z]{2,}|xn--[a-z0-9\-]{2,})$/', $domain);
    }

    /**
     * Punycode is what WHMCS and buy.saw.com work with, but people read the
     * Unicode form.
     */
    public static function displayDomain($domain)
    {
        if (strpos($domain, 'xn--') === false || !function_exists('idn_to_utf8')) {
            return $domain;
        }

        $unicode = idn_to_utf8($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);

        return $unicode !== false ? $unicode : $domain;
    }

    /**
     * Path-only, so pages served on a host alias of SystemURL (www vs bare)
     * load assets and fonts same-origin.
     */
    public static function webRoot()
    {
        $systemUrl = isset($GLOBALS['CONFIG']['SystemURL']) ? (string) $GLOBALS['CONFIG']['SystemURL'] : '';
        $path = parse_url($systemUrl, PHP_URL_PATH);

        return is_string($path) ? rtrim($path, '/') : '';
    }

    public static function assetBase()
    {
        return self::webRoot() . '/modules/addons/sawbroker/assets';
    }

    public static function introVars(array $settings, $domain, $assetBase)
    {
        return [
            'domain' => self::displayDomain($domain),
            'hireUrl' => self::hireUrl($settings, $domain),
            'assetBase' => rtrim($assetBase, '/'),
            'fee' => self::FEE,
            'trustpilotScore' => self::TRUSTPILOT_SCORE,
        ];
    }
}
