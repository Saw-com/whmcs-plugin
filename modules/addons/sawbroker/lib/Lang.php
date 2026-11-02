<?php

namespace SawBroker;

/**
 * WHMCS loads $_ADDONLANG by the *administrator's* language and hands it to
 * _output/_sidebar only, so it cannot translate the client area or the hooks
 * that render the search-results offer. This reads the same files keyed off the
 * visitor's language instead, and falls back to English per key so a partial
 * translation never shows a blank label.
 */
class Lang
{
    const FALLBACK = 'english';

    private static $strings = null;
    private static $language = null;

    public static function get($key, array $replace = [])
    {
        $strings = self::load();
        $value = isset($strings[$key]) ? $strings[$key] : $key;

        foreach ($replace as $name => $replacement) {
            $value = str_replace(':' . $name, (string) $replacement, $value);
        }

        return $value;
    }

    /**
     * Every client-facing string, for handing to the browser in one go.
     */
    public static function all()
    {
        return self::load();
    }

    public static function reset()
    {
        self::$strings = null;
        self::$language = null;
    }

    private static function load()
    {
        if (self::$strings !== null) {
            return self::$strings;
        }

        $fallback = self::read(self::FALLBACK);
        $active = self::active();

        self::$strings = $active === self::FALLBACK
            ? $fallback
            : array_merge($fallback, self::read($active));

        return self::$strings;
    }

    public static function active()
    {
        if (self::$language !== null) {
            return self::$language;
        }

        $candidates = [
            isset($_SESSION['Language']) ? $_SESSION['Language'] : '',
            isset($GLOBALS['CONFIG']['Language']) ? $GLOBALS['CONFIG']['Language'] : '',
        ];

        foreach ($candidates as $candidate) {
            $name = self::normalize($candidate);
            if ($name !== '' && is_file(self::path($name))) {
                return self::$language = $name;
            }
        }

        return self::$language = self::FALLBACK;
    }

    private static function read($language)
    {
        $file = self::path($language);

        if (!is_file($file)) {
            return [];
        }

        $_ADDONLANG = [];
        require $file;

        return is_array($_ADDONLANG) ? $_ADDONLANG : [];
    }

    private static function path($language)
    {
        return __DIR__ . '/../lang/' . $language . '.php';
    }

    /**
     * Language names become a filename, so anything outside the WHMCS naming
     * convention is discarded rather than escaped.
     */
    private static function normalize($language)
    {
        return preg_replace('/[^a-z]/', '', strtolower(trim((string) $language)));
    }
}
