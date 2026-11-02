<?php

use PHPUnit\Framework\TestCase;

class ModuleTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_GET['domain']);
    }

    public function testConfigCollectsNoCredentials()
    {
        $config = sawbroker_config();

        $this->assertSame('1.0.0', $config['version']);
        $this->assertSame([], array_intersect(['endpoint', 'apiKey'], array_keys($config['fields'])));
        $this->assertSame('https://buy.saw.com', $config['fields']['brokerUrl']['Default']);
        $this->assertStringContainsString('href="https://buy.saw.com/affiliates"', $config['fields']['affiliateId']['Description']);
        $this->assertStringContainsString('href="https://buy.saw.com/affiliates/login"', $config['fields']['affiliateId']['Description']);
    }

    public function testStatusNoticeReportsMissingAffiliateId()
    {
        $notice = $this->statusNotice([]);

        $this->assertStringContainsString('Not live yet', $notice);
        $this->assertStringContainsString('href="https://buy.saw.com/affiliates"', $notice);
    }

    public function testStatusNoticeLinksFollowBrokerUrl()
    {
        $this->assertStringContainsString(
            'href="https://broker.example.com/affiliates/login"',
            $this->statusNotice(['brokerUrl' => 'https://broker.example.com'])
        );
    }

    public function testStatusNoticeFlagsDisabledSearchAndOddAffiliateId()
    {
        $notice = $this->statusNotice(['affiliateId' => 'p', 'injectOnSearch' => '']);

        $this->assertStringContainsString('Offer On Domain Search is off', $notice);
        $this->assertStringContainsString('Check your Affiliate ID', $notice);
    }

    public function testStatusNoticeAcceptsUuidAffiliateId()
    {
        $this->assertStringNotContainsString(
            'Check your Affiliate ID',
            $this->statusNotice(['affiliateId' => '5e4179e5-5dd2-4990-a013-12959abcdef0'])
        );
    }

    public function testClientAreaRendersIntro()
    {
        $_GET['domain'] = 'MÜNCHEN.de';
        $page = sawbroker_clientarea(['affiliateId' => 'abc-123']);
        $html = $page['vars']['introHtml'];

        $this->assertSame('intro', $page['templatefile']);
        $this->assertFalse($page['requirelogin']);
        $this->assertTrue($page['vars']['configured']);
        $this->assertStringContainsString('href="https://buy.saw.com/acquire?registrarId=abc-123&amp;domain=xn--mnchen-3ya.de"', $html);
        $this->assertStringContainsString('src="/modules/addons/sawbroker/assets/img/logo.svg"', $html);
        $this->assertStringContainsString('<h2', $html);
        $this->assertStringNotContainsString('<h1', $html);
        $this->assertStringContainsString(
            'Get Expert Help Acquiring <span class="sb:block sb:text-blue-700 sb:[-webkit-text-fill-color:currentColor] sb:[overflow-wrap:anywhere]">münchen.de</span>',
            $html
        );
    }

    public function testClientAreaStaysEmptyUntilConfigured()
    {
        $page = sawbroker_clientarea([]);

        $this->assertFalse($page['vars']['configured']);
        $this->assertSame('', $page['vars']['introHtml']);
    }

    public function testClientAreaDropsHostileDomain()
    {
        $_GET['domain'] = '"><script>alert(1)</script>';
        $html = sawbroker_clientarea(['affiliateId' => 'abc-123'])['vars']['introHtml'];

        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringContainsString('Your Dream Domain', $html);
        $this->assertStringNotContainsString('Domain Taken', $html);
    }

    private function statusNotice(array $settings)
    {
        ob_start();
        sawbroker_status_notice($settings);

        return (string) ob_get_clean();
    }
}
