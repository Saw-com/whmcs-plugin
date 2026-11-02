<?php

use WHMCS\Module\Addon\Setting;
use SawBroker\Broker;
use SawBroker\Lang;
use WHMCS\View\Menu\Item as MenuItem;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Lang.php';
require_once __DIR__ . '/lib/Broker.php';

function sawbroker_settings()
{
    static $settings = null;

    if ($settings !== null) {
        return $settings;
    }

    $settings = [];

    try {
        // Setting::module() is the documented scopeModule() query scope.
        foreach (Setting::module('sawbroker')->get() as $row) {
            $settings[$row->setting] = $row->value;
        }
    } catch (\Throwable $e) {
        // WHMCS swallows throws from hooks, which would leave the module serving
        // nothing with no visible cause. Make the reason findable.
        if (function_exists('logActivity')) {
            logActivity('SAW.com Domain Acquisition could not read its settings: ' . $e->getMessage());
        }
        $settings = [];
    }

    return $settings;
}

/**
 * Activation alone populates tbladdonmodules with defaults, so presence of
 * settings is not enough — nothing may reach customers until an affiliate ID exists.
 */
function sawbroker_live_settings()
{
    $settings = sawbroker_settings();

    return $settings && Broker::isConfigured($settings) ? $settings : null;
}

function sawbroker_asset_url($file)
{
    $path = __DIR__ . '/assets/' . $file;

    return Broker::assetBase() . '/' . $file . '?v=' . (is_file($path) ? filemtime($path) : 0);
}

add_hook('ClientAreaHeadOutput', 1, function ($vars) {
    $settings = sawbroker_live_settings();
    if (!$settings) {
        return '';
    }

    $config = [
        'introUrl' => Broker::webRoot() . '/index.php?m=sawbroker',
        'injectOnSearch' => Broker::enabled($settings, 'injectOnSearch', true),
        'unavailableSelectors' => Broker::unavailableSelectors($settings),
        // The offer is built in the browser, so its strings have to travel with it.
        'strings' => [
            'domainStatus' => Lang::get('cardStatus'),
            'offerSubtitle' => Lang::get('offerSubtitle'),
            'hireButton' => Lang::get('hireButton'),
            'close' => Lang::get('close'),
        ],
    ];

    $json = json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    return '<link rel="stylesheet" href="' . sawbroker_asset_url('sawbroker.css') . '">'
        . '<script>window.SAWBROKER_CONFIG = ' . $json . ';</script>';
});

add_hook('ClientAreaFooterOutput', 1, function ($vars) {
    if (!sawbroker_live_settings()) {
        return '';
    }

    return '<script src="' . sawbroker_asset_url('sawbroker.js') . '" defer></script>';
});

// WHMCS hands this hook the navbar Item; ClientAreaNavbars gets no parameters,
// and Item has no static context(). Checked rather than type-hinted because a
// hint mismatch would throw where WHMCS swallows it.
add_hook('ClientAreaPrimaryNavbar', 1, function ($primaryNavbar) {
    if (!($primaryNavbar instanceof MenuItem) || !sawbroker_live_settings()) {
        return;
    }

    if ($primaryNavbar->getChild('Broker Inquiry')) {
        return;
    }

    $primaryNavbar->addChild('Broker Inquiry', [
        'label' => Lang::get('navLabel'),
        'uri' => 'index.php?m=sawbroker',
        'order' => 90,
    ]);
});
