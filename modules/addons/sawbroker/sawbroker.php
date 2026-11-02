<?php

use SawBroker\Broker;
use SawBroker\Intro;
use SawBroker\Lang;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Lang.php';
require_once __DIR__ . '/lib/Broker.php';
require_once __DIR__ . '/lib/Intro.php';

function sawbroker_config()
{
    // Hooks of an active addon load before this, so the saved Broker Site URL is known.
    $settings = function_exists('sawbroker_settings') ? sawbroker_settings() : [];

    return [
        'name' => 'SAW.com Domain Acquisition',
        'description' => 'Turns unavailable domain searches into broker-assisted acquisitions handled by SAW.com brokers.',
        'author' => 'SAW.com',
        'language' => 'english',
        'version' => '1.0.0',
        'fields' => [
            'affiliateId' => [
                'FriendlyName' => 'Affiliate ID',
                'Type' => 'text',
                'Size' => '40',
                'Description' => 'Credits customers you send to you. Required. ' . sawbroker_affiliate_links($settings),
            ],
            'brokerUrl' => [
                'FriendlyName' => 'Broker Site URL',
                'Type' => 'text',
                'Size' => '40',
                'Default' => Broker::DEFAULT_BROKER_URL,
                'Description' => 'Where "Hire a broker" sends customers. Change only when SAW.com asks you to.',
            ],
            'injectOnSearch' => [
                'FriendlyName' => 'Offer On Domain Search',
                'Type' => 'yesno',
                'Default' => 'on',
                'Description' => 'Show the broker offer next to unavailable domain results.',
            ],
            'selectors' => [
                'FriendlyName' => 'Unavailable Result Selectors',
                'Type' => 'textarea',
                'Rows' => '3',
                'Default' => Broker::DEFAULT_SELECTORS,
                'Description' => 'Comma separated CSS selectors matching unavailable domain results in your theme.',
            ],
        ],
    ];
}

function sawbroker_affiliate_links(array $settings)
{
    return 'Don\'t have one? <a href="' . htmlspecialchars(Broker::affiliateSignupUrl($settings), ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">Sign up free</a> and get it instantly.'
        . ' Lost it? <a href="' . htmlspecialchars(Broker::affiliateLoginUrl($settings), ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">Log in</a> to see it.';
}

function sawbroker_activate()
{
    return ['status' => 'success', 'description' => 'SAW.com Domain Acquisition is ready. Set your Affiliate ID under Configure.'];
}

function sawbroker_deactivate()
{
    return ['status' => 'success', 'description' => 'Deactivated.'];
}

/**
 * The module hides itself from customers until it is fully configured, which
 * from the admin side is indistinguishable from it being broken. Say which.
 */
function sawbroker_status_notice($settings)
{
    $problems = Broker::configurationProblems($settings);

    if ($problems) {
        echo '<div class="errorbox"><strong>Not live yet — customers see nothing.</strong>'
            . ' No scripts, offer or menu item are served until these are fixed under Configure:<ul>';
        foreach ($problems as $problem) {
            echo '<li>' . htmlspecialchars($problem, ENT_QUOTES, 'UTF-8') . '</li>';
        }
        echo '</ul>';
        if (Broker::affiliateId($settings) === '') {
            echo sawbroker_affiliate_links($settings);
        }
        echo '</div>';
        return;
    }

    if (!Broker::affiliateIdLooksValid($settings)) {
        echo '<div class="infobox"><strong>Check your Affiliate ID.</strong>'
            . ' It does not look like an ID issued by SAW.com (format xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx).'
            . ' Customers are not credited to you if it is wrong. '
            . sawbroker_affiliate_links($settings) . '</div>';
    }

    if (!Broker::enabled($settings, 'injectOnSearch', true)) {
        echo '<div class="infobox"><strong>Offer On Domain Search is off.</strong>'
            . ' The intro page at <code>index.php?m=sawbroker</code> still works,'
            . ' but nothing appears next to unavailable domain results.</div>';
    }
}

function sawbroker_output($vars)
{
    sawbroker_status_notice($vars);

    $systemUrl = isset($GLOBALS['CONFIG']['SystemURL']) ? rtrim($GLOBALS['CONFIG']['SystemURL'], '/') : '..';
    $preview = $systemUrl . '/index.php?m=sawbroker&domain=example.com';

    echo '<p>Customers who search a taken domain are offered a SAW.com broker. The intro page explains the service;'
        . ' "Hire a broker" takes them to SAW.com to submit their request, pay the broker fee and book a call.</p>'
        . '<p><a class="btn btn-default" href="' . htmlspecialchars($preview, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">Preview intro page</a></p>';
}

function sawbroker_clientarea($vars)
{
    $configured = Broker::isConfigured($vars);
    $domain = Broker::requestedDomain(isset($_GET['domain']) ? $_GET['domain'] : '');

    if (isset($_GET['a']) && $_GET['a'] === 'introhtml') {
        header('Content-Type: text/html; charset=utf-8');
        if ($configured) {
            echo Intro::render(Broker::introVars($vars, $domain, Broker::assetBase()));
        }
        exit;
    }

    return [
        'pagetitle' => Lang::get('pageTitle'),
        'breadcrumb' => ['index.php?m=sawbroker' => Lang::get('pageTitle')],
        'templatefile' => 'intro',
        'requirelogin' => false,
        'forcessl' => true,
        'vars' => [
            'configured' => $configured,
            'introHtml' => $configured ? Intro::render(Broker::introVars($vars, $domain, Broker::assetBase())) : '',
            'unavailableMessage' => Lang::get('errorUnavailable'),
        ],
    ];
}
