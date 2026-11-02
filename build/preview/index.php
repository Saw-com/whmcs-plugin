<?php

require_once __DIR__ . '/../../modules/addons/sawbroker/lib/Broker.php';
require_once __DIR__ . '/../../modules/addons/sawbroker/lib/Intro.php';

use SawBroker\Broker;
use SawBroker\Intro;
use SawBroker\Lang;

const RTL_LANGUAGES = ['arabic', 'hebrew'];
const LANGUAGE_CODES = [
    'arabic' => 'ar', 'azerbaijani' => 'az', 'chinese' => 'zh-Hant', 'croatian' => 'hr', 'czech' => 'cs',
    'danish' => 'da', 'dutch' => 'nl', 'english' => 'en', 'estonian' => 'et', 'french' => 'fr', 'german' => 'de',
    'hebrew' => 'he', 'hungarian' => 'hu', 'italian' => 'it', 'macedonian' => 'mk', 'norwegian' => 'nb',
    'portuguese' => 'pt', 'romanian' => 'ro', 'russian' => 'ru', 'spanish' => 'es', 'swedish' => 'sv',
    'turkish' => 'tr', 'ukrainian' => 'uk',
];

$settings = ['affiliateId' => 'preview-registrar-uid', 'brokerUrl' => 'https://buy.saw.com'];
$languages = array_map(function ($file) {
    return basename($file, '.php');
}, glob(__DIR__ . '/../../modules/addons/sawbroker/lang/*.php'));

$language = in_array($_GET['lang'] ?? '', $languages, true) ? $_GET['lang'] : 'english';
$domain = Broker::requestedDomain($_GET['domain'] ?? 'domaindomain.ai');
$shell = ($_GET['shell'] ?? '') === 'whmcs' ? 'whmcs' : 'bare';
$page = ($_GET['page'] ?? '') === 'search' ? 'search' : 'intro';

$_SESSION['Language'] = $language;
Lang::reset();

function esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function options(array $values, $selected)
{
    $html = '';
    foreach ($values as $value => $label) {
        $html .= '<option value="' . esc($value) . '"' . ($value === $selected ? ' selected' : '') . '>' . esc($label) . '</option>';
    }
    return $html;
}

function clientScripts($language)
{
    $config = [
        'introUrl' => '/?lang=' . rawurlencode($language),
        'injectOnSearch' => true,
        'unavailableSelectors' => Broker::unavailableSelectors([]),
        'strings' => [
            'domainStatus' => Lang::get('cardStatus'),
            'offerSubtitle' => Lang::get('offerSubtitle'),
            'hireButton' => Lang::get('hireButton'),
            'close' => Lang::get('close'),
        ],
    ];

    return '<script>window.SAWBROKER_CONFIG = ' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>'
        . '<script src="/assets/sawbroker.js" defer></script>';
}

function searchResult($domain)
{
    return '<div class="domain-checker-unavailable"><strong>' . esc($domain) . '</strong> is unavailable</div>'
        . '<div class="domain-search-result unavailable" style="margin-top:24px">' . esc($domain) . '</div>';
}

if (($_GET['a'] ?? '') === 'introhtml') {
    echo Intro::render(Broker::introVars($settings, $domain, '/assets'));
    exit;
}

$content = ($page === 'search'
    ? searchResult($domain !== '' ? $domain : 'domaindomain.ai')
    : Intro::render(Broker::introVars($settings, $domain, '/assets')))
    . clientScripts($language);
?>
<!doctype html>
<html lang="<?= LANGUAGE_CODES[$language] ?? 'en' ?>" dir="<?= in_array($language, RTL_LANGUAGES, true) ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SAW broker intro — preview</title>
    <?php if ($shell === 'whmcs') { ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <?php } ?>
    <link rel="stylesheet" href="/assets/sawbroker.css">
    <style>
        body { margin: 0; }
        .preview-bar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 8px 12px; background: #1f2937; color: #fff; font: 13px/1.4 system-ui, sans-serif; direction: ltr; }
        .preview-bar input, .preview-bar select, .preview-bar button { font: inherit; padding: 2px 6px; }
        .preview-whmcs-header { padding: 16px 0; background: #fff; border-bottom: 1px solid #dee2e6; }
        .preview-whmcs-footer { padding: 24px 0; margin-top: 32px; background: #f8f9fa; color: #6c757d; }
    </style>
</head>
<body>
<form class="preview-bar" method="get">
    <strong>Preview</strong>
    <label>Domain <input name="domain" value="<?= esc(Broker::displayDomain($domain)) ?>" size="28"></label>
    <label>Language <select name="lang"><?= options(array_combine($languages, $languages), $language) ?></select></label>
    <label>Shell <select name="shell"><?= options(['bare' => 'Bare page', 'whmcs' => 'WHMCS (Bootstrap 4)'], $shell) ?></select></label>
    <label>Page <select name="page"><?= options(['intro' => 'Intro page', 'search' => 'Domain search offer'], $page) ?></select></label>
    <button>Apply</button>
</form>
<?php if ($shell === 'whmcs') { ?>
    <header class="preview-whmcs-header"><div class="container"><h3>Example Hosting Co.</h3><p class="text-muted mb-0">A WHMCS client area with Bootstrap 4 styles.</p></div></header>
    <main class="container my-4">
        <h1>Request a Broker</h1>
        <p>Theme content before the module output.</p>
        <?= $content ?>
        <p class="mt-4">Theme content after the module output.</p>
    </main>
    <footer class="preview-whmcs-footer"><div class="container">Powered by WHMCS</div></footer>
<?php } else { ?>
    <?= $content ?>
<?php } ?>
</body>
</html>
