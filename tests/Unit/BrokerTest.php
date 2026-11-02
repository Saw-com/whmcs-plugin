<?php

use PHPUnit\Framework\TestCase;
use SawBroker\Broker;

class BrokerTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['CONFIG']);
    }

    /**
     * @dataProvider normalizedDomains
     */
    public function testNormalizeDomain($input, $expected)
    {
        $this->assertSame($expected, Broker::normalizeDomain($input));
    }

    public function normalizedDomains()
    {
        return [
            'plain' => ['Example.COM', 'example.com'],
            'strips scheme and www' => ['https://www.Example.com/path?x=1', 'example.com'],
            'idn punycoded' => ['münchen.de', 'xn--mnchen-3ya.de'],
            'idn uppercase' => ['MÜNCHEN.de', 'xn--mnchen-3ya.de'],
            'markup stripped' => ['a<script>.com', 'ascript.com'],
        ];
    }

    /**
     * @dataProvider domainValidity
     */
    public function testIsValidDomain($domain, $expected)
    {
        $this->assertSame($expected, Broker::isValidDomain($domain));
    }

    public function domainValidity()
    {
        return [
            'valid' => ['example.com', true],
            'punycode' => ['xn--mnchen-3ya.de', true],
            'punycode tld' => ['xn--p1ai.xn--p1ai', true],
            'no tld' => ['example', false],
            'trailing dash' => ['exa-.com', false],
            'leading dash' => ['-abc.com', false],
            'over 253 chars' => [str_repeat('a', 250) . '.com', false],
            'label over 63' => [str_repeat('a', 64) . '.com', false],
        ];
    }

    public function testRequestedDomainKeepsOnlyValidDomains()
    {
        $this->assertSame('example.com', Broker::requestedDomain('Example.com'));
        $this->assertSame('', Broker::requestedDomain('not a domain'));
        $this->assertSame('', Broker::requestedDomain(''));
    }

    public function testDisplayDomainShowsUnicode()
    {
        $this->assertSame('münchen.de', Broker::displayDomain('xn--mnchen-3ya.de'));
        $this->assertSame('example.com', Broker::displayDomain('example.com'));
    }

    /**
     * @dataProvider brokerUrls
     */
    public function testBrokerUrl($configured, $expected)
    {
        $this->assertSame($expected, Broker::brokerUrl($configured === null ? [] : ['brokerUrl' => $configured]));
    }

    public function brokerUrls()
    {
        return [
            'default' => [null, 'https://buy.saw.com'],
            'trailing slash' => ['https://broker.example.com/', 'https://broker.example.com'],
            'http rejected' => ['http://buy.saw.com', ''],
            'javascript rejected' => ['javascript:alert(1)', ''],
            'query rejected' => ['https://buy.saw.com/?registrarId=x', ''],
            'credentials rejected' => ['https://u:p@buy.saw.com', ''],
        ];
    }

    public function testHireUrl()
    {
        $settings = ['affiliateId' => 'abc-123'];

        $this->assertSame('https://buy.saw.com/acquire?registrarId=abc-123&domain=example.com', Broker::hireUrl($settings, 'example.com'));
        $this->assertSame('https://buy.saw.com/acquire?registrarId=abc-123', Broker::hireUrl($settings, ''));
        $this->assertSame('https://buy.saw.com/acquire?registrarId=a%26b%3Dc%20d&domain=x.com', Broker::hireUrl(['affiliateId' => 'a&b=c d'], 'x.com'));
        $this->assertSame('https://buy.saw.com/acquire?registrarId=abc-123&domain=xn--mnchen-3ya.de', Broker::hireUrl($settings, 'xn--mnchen-3ya.de'));
    }

    public function testConfiguration()
    {
        $this->assertTrue(Broker::isConfigured(['affiliateId' => 'p']));
        $this->assertFalse(Broker::isConfigured(['affiliateId' => '  ']));
        $this->assertFalse(Broker::isConfigured(['affiliateId' => 'p', 'brokerUrl' => 'http://x']));
        $this->assertCount(1, Broker::configurationProblems([]));
        $this->assertCount(2, Broker::configurationProblems(['brokerUrl' => 'ftp://x']));
    }

    public function testAffiliateIdFormat()
    {
        $this->assertTrue(Broker::affiliateIdLooksValid(['affiliateId' => ' 5E4179E5-5dd2-4990-a013-12959abcdef0 ']));
        $this->assertFalse(Broker::affiliateIdLooksValid(['affiliateId' => 'p']));
    }

    public function testAffiliateUrlsFollowBrokerUrl()
    {
        $this->assertSame('https://buy.saw.com/affiliates', Broker::affiliateSignupUrl());
        $this->assertSame('https://broker.example.com/affiliates', Broker::affiliateSignupUrl(['brokerUrl' => 'https://broker.example.com/']));
        $this->assertSame('https://buy.saw.com/affiliates', Broker::affiliateSignupUrl(['brokerUrl' => 'http://x']));
        $this->assertSame('https://broker.example.com/affiliates/login', Broker::affiliateLoginUrl(['brokerUrl' => 'https://broker.example.com']));
    }

    public function testEnabledToleratesYesnoVariants()
    {
        $this->assertTrue(Broker::enabled(['injectOnSearch' => 'on'], 'injectOnSearch'));
        $this->assertTrue(Broker::enabled(['injectOnSearch' => 'yes'], 'injectOnSearch'));
        $this->assertFalse(Broker::enabled(['injectOnSearch' => ''], 'injectOnSearch', true));
        $this->assertTrue(Broker::enabled([], 'injectOnSearch', true));
    }

    public function testWebRootFollowsSystemUrlPath()
    {
        $GLOBALS['CONFIG'] = ['SystemURL' => 'https://example.com/whmcs/'];
        $this->assertSame('/whmcs/modules/addons/sawbroker/assets', Broker::assetBase());

        $GLOBALS['CONFIG'] = ['SystemURL' => 'https://example.com'];
        $this->assertSame('', Broker::webRoot());

        $GLOBALS['CONFIG'] = [];
        $this->assertSame('', Broker::webRoot());
    }
}
