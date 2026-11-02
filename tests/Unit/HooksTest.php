<?php

use PHPUnit\Framework\TestCase;
use WHMCS\Module\Addon\Setting;
use WHMCS\View\Menu\Item;

/**
 * WHMCS swallows throws raised inside hooks, so a call to a missing method leaves
 * the module serving nothing with no visible error. These run the real hooks.
 * sawbroker_settings() caches per request, hence one process per test.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class HooksTest extends TestCase
{
    /**
     * @dataProvider visibility
     */
    public function testHooksServeOnlyWhenConfigured(array $settings, $visible)
    {
        sawbroker_test_settings($settings);

        $output = $GLOBALS['HOOKS']['ClientAreaHeadOutput']([]) . $GLOBALS['HOOKS']['ClientAreaFooterOutput']([]);
        $navbar = new Item();
        $GLOBALS['HOOKS']['ClientAreaPrimaryNavbar']($navbar);
        $navItem = $navbar->getChild('Broker Inquiry');

        $this->assertSame($visible, strpos($output, 'SAWBROKER_CONFIG') !== false);
        $this->assertSame($visible, strpos($output, 'sawbroker.js') !== false);
        $this->assertSame($visible, is_array($navItem) && $navItem['uri'] === 'index.php?m=sawbroker');
    }

    public function visibility()
    {
        return [
            'fully configured' => [[
                'affiliateId' => 'affiliate-1',
                'brokerUrl' => 'https://buy.saw.com',
                'injectOnSearch' => 'on',
                'selectors' => '.domain-checker-unavailable',
            ], true],
            'affiliate id alone' => [['affiliateId' => 'p'], true],
            'missing affiliate id' => [['brokerUrl' => 'https://buy.saw.com'], false],
            'http broker url' => [['affiliateId' => 'p', 'brokerUrl' => 'http://buy.saw.com'], false],
        ];
    }

    public function testHeadOutputUsesRootRelativeAssets()
    {
        sawbroker_test_settings(['affiliateId' => 'p']);
        $GLOBALS['CONFIG'] = ['SystemURL' => 'https://whmcs.example.com/'];

        $head = $GLOBALS['HOOKS']['ClientAreaHeadOutput']([]);
        $GLOBALS['HOOKS']['ClientAreaHeadOutput']([]);

        $this->assertStringContainsString('"introUrl":"\/index.php?m=sawbroker"', $head);
        $this->assertStringContainsString(
            'href="/modules/addons/sawbroker/assets/sawbroker.css?v=' . filemtime(SAWBROKER_DIR . '/assets/sawbroker.css') . '"',
            $head
        );
        $this->assertSame(['sawbroker'], Setting::$reads);
    }

    public function testSettingsFailureIsLogged()
    {
        Setting::$rows = null;

        $this->assertSame('', $GLOBALS['HOOKS']['ClientAreaHeadOutput']([]));
        $this->assertStringContainsString('could not read its settings', $GLOBALS['ACTIVITY'][0]);
    }
}
