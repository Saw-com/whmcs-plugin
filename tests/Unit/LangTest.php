<?php

use PHPUnit\Framework\TestCase;
use SawBroker\Broker;
use SawBroker\Intro;
use SawBroker\Lang;

class LangTest extends TestCase
{
    const TEST_LANGUAGE = 'testlang';

    protected function tearDown(): void
    {
        @unlink($this->languageFile(self::TEST_LANGUAGE));
        $_SESSION = [];
        Lang::reset();
    }

    public function testEnglishDefault()
    {
        $this->useLanguage(null);

        $this->assertSame('Hire a broker', Lang::get('hireButton'));
        $this->assertSame('4.8 out of 5', Lang::get('trustpilotScore', ['score' => '4.8']));
        $this->assertSame('nope', Lang::get('nope'));
    }

    public function testPartialTranslationFallsBackPerKey()
    {
        file_put_contents($this->languageFile(self::TEST_LANGUAGE), "<?php\n\$_ADDONLANG['hireButton'] = 'PARTIAL';\n");
        $this->useLanguage(self::TEST_LANGUAGE);

        $this->assertSame('PARTIAL', Lang::get('hireButton'));
        $this->assertSame('Broker Consultation', Lang::get('feeLabel'));
    }

    /**
     * @dataProvider unsupportedLanguages
     */
    public function testUnsupportedLanguageFallsBackToEnglish($language)
    {
        $this->useLanguage($language);

        $this->assertSame('Hire a broker', Lang::get('hireButton'));
    }

    public function unsupportedLanguages()
    {
        return [
            'unknown' => ['klingon'],
            'path traversal' => ['../../../../etc/passwd'],
        ];
    }

    /**
     * @dataProvider translatedLanguages
     */
    public function testIntroIsTranslated($language)
    {
        $this->useLanguage($language);
        $html = Intro::render($this->introVars());

        $this->assertStringNotContainsString('Hire a broker', $html);
        $this->assertStringNotContainsString(':score', $html);
    }

    public function translatedLanguages()
    {
        return [['german'], ['arabic'], ['chinese']];
    }

    public function testTurkishDomainLeadsHeading()
    {
        $this->useLanguage('turkish');

        $this->assertStringContainsString(
            '<span class="sb:block sb:text-blue-700 sb:[-webkit-text-fill-color:currentColor] sb:[overflow-wrap:anywhere]">example.com</span> uzman desteğiyle edinin</h2>',
            Intro::render($this->introVars())
        );
    }

    public function testTrustpilotLocaleFollowsLanguage()
    {
        $this->useLanguage('german');
        $this->assertStringContainsString('data-locale="de-DE"', Intro::render($this->introVars()));

        $this->useLanguage('arabic');
        $this->assertStringContainsString('data-locale="en-US"', Intro::render($this->introVars()));
    }

    /**
     * A dropped :domain placeholder is invisible until a customer sees a broken sentence.
     *
     * @dataProvider translationFiles
     */
    public function testTranslationMatchesEnglish($file)
    {
        $english = $this->readLanguage($this->languageFile(Lang::FALLBACK));
        $translation = $this->readLanguage($file);

        $this->assertSame([], array_values(array_diff(array_keys($english), array_keys($translation))), 'missing keys');
        $this->assertSame([], array_values(array_diff(array_keys($translation), array_keys($english))), 'unknown keys');

        foreach ($translation as $key => $value) {
            $this->assertNotSame('', trim($value), "$key is empty");
            $this->assertTrue(mb_check_encoding($value, 'UTF-8'), "$key is not valid UTF-8");
            $this->assertSame($this->placeholders($english[$key]), $this->placeholders($value), "$key placeholders differ");
        }
    }

    public function translationFiles()
    {
        $files = [];
        foreach (glob(SAWBROKER_DIR . '/lang/*.php') as $file) {
            if (basename($file, '.php') !== Lang::FALLBACK) {
                $files[basename($file, '.php')] = [$file];
            }
        }

        return $files;
    }

    private function useLanguage($language)
    {
        $_SESSION = $language === null ? [] : ['Language' => $language];
        Lang::reset();
    }

    private function introVars()
    {
        return Broker::introVars(['affiliateId' => 'p'], 'example.com', '/assets');
    }

    private function languageFile($language)
    {
        return SAWBROKER_DIR . '/lang/' . $language . '.php';
    }

    private function readLanguage($file)
    {
        $_ADDONLANG = [];
        require $file;

        return $_ADDONLANG;
    }

    private function placeholders($value)
    {
        preg_match_all('/:[a-z]+/', $value, $matches);
        sort($matches[0]);

        return $matches[0];
    }
}
