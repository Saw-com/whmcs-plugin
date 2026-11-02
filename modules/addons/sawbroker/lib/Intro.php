<?php

namespace SawBroker;

require_once __DIR__ . '/Lang.php';

/**
 * Rendered in PHP rather than Smarty so the standalone preview (build/preview)
 * produces exactly the markup WHMCS serves.
 */
class Intro
{
    const FEATURES = [
        ['icon' => 'list-search.svg', 'title' => 'featureResearchTitle', 'text' => 'featureResearchText'],
        ['icon' => 'chat-dollar.svg', 'title' => 'featureNegotiationTitle', 'text' => 'featureNegotiationText'],
        ['icon' => 'shield.svg', 'title' => 'featureAcquireTitle', 'text' => 'featureAcquireText'],
    ];

    // Only locales Trustpilot's widgets ship; other languages get English.
    const TRUSTPILOT_LOCALES = [
        'danish' => 'da-DK',
        'dutch' => 'nl-NL',
        'french' => 'fr-FR',
        'german' => 'de-DE',
        'italian' => 'it-IT',
        'norwegian' => 'nb-NO',
        'portuguese' => 'pt-PT',
        'russian' => 'ru-RU',
        'spanish' => 'es-ES',
        'swedish' => 'sv-SE',
    ];

    const BENEFITS = ['cardBenefitSpecialists', 'cardBenefitValue', 'cardBenefitPrivacy', 'cardBenefitUpdates'];

    public static function render(array $vars)
    {
        return '<div class="sawbroker sb:bg-gradient-1 sb:rounded-3xl sb:px-4 sb:py-6 sb:sm:px-8 sb:lg:px-12 sb:lg:py-10">'
            . '<div class="sb:@container sb:mx-auto sb:max-w-7xl">'
            . self::header($vars)
            . '<div class="sb:mt-6 sb:grid sb:gap-6 sb:@4xl:mt-8 sb:@4xl:grid-cols-[minmax(0,1fr)_minmax(0,24rem)] sb:@4xl:gap-x-8 sb:@min-[74rem]:grid-cols-[minmax(0,1fr)_minmax(0,27rem)]">'
            . self::lead($vars)
            . self::card($vars)
            . self::features($vars)
            . '</div>'
            . '</div>'
            . '</div>';
    }

    private static function header(array $vars)
    {
        return '<div class="sawbroker-intro-header sb:flex sb:flex-wrap sb:items-center sb:justify-between sb:gap-x-4 sb:gap-y-3">'
            . '<img class="sb:h-10 sb:w-auto sb:@4xl:h-14" src="' . self::asset($vars, 'logo.svg') . '" alt="SAW.com" width="129" height="52">'
            . self::trustpilot($vars)
            . '</div>';
    }

    /**
     * Trustpilot's micro TrustScore widget, as on saw.com. sawbroker.js sizes and
     * starts it; the static rating inside stays as the fallback when Trustpilot is
     * blocked or fails.
     */
    private static function trustpilot(array $vars)
    {
        return '<div class="trustpilot-widget sb:h-[52px] sb:w-20 sb:flex-none sb:sm:h-5 sb:sm:w-[240px]" data-locale="' . self::esc(self::trustpilotLocale()) . '"'
            . ' data-template-id="5419b637fa0340045cd0c936" data-businessunit-id="5e4179e55dd2990001312959"'
            . ' data-style-height="20px" data-style-width="100%" data-token="ad239576-fd4f-43cb-95a5-e2a0f354dda0">'
            . '<a class="sb:flex sb:h-full sb:flex-col sb:items-center sb:justify-center sb:text-center sb:text-[10px] sb:leading-tight sb:text-slate-900 sb:sm:flex-row sb:sm:justify-end sb:sm:gap-3 sb:sm:text-base" href="https://www.trustpilot.com/review/saw.com" target="_blank" rel="noopener">'
            . '<span class="sb:font-semibold">' . self::text('trustpilotRating') . '</span>'
            . '<span>' . self::text('trustpilotScore', ['score' => $vars['trustpilotScore']]) . '</span>'
            . '<img class="sb:h-3.5 sb:w-auto sb:sm:h-5" src="' . self::asset($vars, 'trustpilot.svg') . '" alt="Trustpilot" width="91" height="20">'
            . '</a>'
            . '</div>';
    }

    private static function trustpilotLocale()
    {
        return isset(self::TRUSTPILOT_LOCALES[Lang::active()]) ? self::TRUSTPILOT_LOCALES[Lang::active()] : 'en-US';
    }

    private static function lead(array $vars)
    {
        return '<div class="sb:@4xl:col-start-1 sb:@4xl:row-start-1">'
            . '<div class="sb:w-fit sb:rounded-lg sb:border sb:border-blue-300 sb:bg-white sb:px-4 sb:py-0.5 sb:text-base sb:font-medium sb:uppercase sb:text-blue-700 sb:@4xl:text-lg">'
            . self::text('introBadge')
            . '</div>'
            . '<h2 class="sb:mt-6 sb:w-fit sb:max-w-full sb:font-dm-sans sb:text-6xl sb:font-bold sb:text-blue-950 sb:text-gradient sb:@4xl:text-7xl">'
            . self::heading($vars)
            . '</h2>'
            . '<p class="sb:mt-5 sb:max-w-2xl sb:text-lg sb:leading-snug sb:text-slate-500">' . self::text('introDescription') . '</p>'
            . '</div>';
    }

    /**
     * :domain sits where each language wants the object; the domain gets its
     * own line, so the text around it is trimmed.
     */
    private static function heading(array $vars)
    {
        $subject = $vars['domain'] !== '' ? $vars['domain'] : Lang::get('introHeadingFallback');
        $parts = array_map('trim', explode(':domain', Lang::get('introHeading'), 2)) + [1 => ''];
        $span = '<span class="sb:block sb:text-blue-700 sb:[-webkit-text-fill-color:currentColor] sb:[overflow-wrap:anywhere]">' . self::esc($subject) . '</span>';

        return implode(' ', array_filter([self::esc($parts[0]), $span, self::esc($parts[1])], 'strlen'));
    }

    private static function card(array $vars)
    {
        return '<div class="sb:self-start sb:@4xl:col-start-2 sb:@4xl:row-start-1 sb:@5xl:row-span-2 sb:@4xl:flex sb:@4xl:flex-col sb:@4xl:self-stretch sb:@4xl:rounded-3xl sb:@4xl:bg-white sb:@4xl:p-6">'
            . self::summary($vars)
            . '<div class="sb:flex sb:items-center sb:gap-4 sb:rounded-2xl sb:border sb:border-blue-200 sb:bg-white sb:p-3 sb:shadow-xs sb:@4xl:mt-auto sb:@4xl:bg-blue-50">'
            . self::iconTile($vars, 'price-tag.svg')
            . '<div>'
            . '<div class="sb:text-xs sb:text-slate-500">' . self::text('feeLabel') . '</div>'
            . '<div class="sb:flex sb:items-center sb:gap-2">'
            . '<span class="sb:font-dm-sans sb:text-4xl sb:font-semibold sb:text-blue-950">' . self::esc($vars['fee']) . '</span>'
            . '<button type="button" class="sb:flex sb:size-6 sb:cursor-pointer sb:items-center sb:justify-center sb:rounded-full sb:bg-transparent sb:hover:bg-slate-100" popovertarget="sawbroker-fee-info" aria-label="' . self::text('feeInfoLabel') . '">'
            . '<img class="sb:size-4" src="' . self::asset($vars, 'help.svg') . '" alt="" width="16" height="16">'
            . '</button>'
            . '</div>'
            . '</div>'
            . '</div>'
            . self::feeInfo($vars)
            . '<a class="sb:mt-4 sb:flex sb:w-full sb:items-center sb:justify-center sb:rounded-xl sb:bg-orange-500 sb:px-6 sb:py-3.5 sb:text-base sb:font-medium sb:text-white sb:shadow-sm sb:transition-colors sb:hover:bg-orange-600 sb:hover:text-white sb:active:bg-orange-700 sb:focus-visible:outline-2 sb:focus-visible:outline-offset-2 sb:focus-visible:outline-orange-300" href="' . self::esc($vars['hireUrl']) . '">'
            . self::text('hireButton')
            . '</a>'
            . '</div>';
    }

    /**
     * A native popover, so it works without sawbroker.js. A <dialog>, so browsers without
     * popovers (Safari < 17) keep it hidden while closed; sawbroker.js opens it there.
     * Display and padding sit on the inner div: a display utility would unhide the closed
     * dialog, and a click on the dialog itself is then a click on the backdrop.
     */
    private static function feeInfo(array $vars)
    {
        return '<dialog id="sawbroker-fee-info" popover class="sb:m-auto sb:w-[565px] sb:max-w-[calc(100vw-2rem)] sb:rounded-2xl sb:border sb:border-slate-200 sb:bg-white sb:text-base sb:text-slate-600 sb:shadow-xl sb:backdrop:bg-slate-900/40">'
            . '<div class="sb:flex sb:items-start sb:gap-5 sb:p-6">'
            . '<p>' . self::text('feeInfo', ['fee' => $vars['fee']]) . '</p>'
            . '<button type="button" class="sb:flex sb:size-6 sb:flex-none sb:cursor-pointer sb:items-center sb:justify-center sb:rounded-md sb:bg-transparent sb:text-slate-400 sb:hover:text-slate-600" popovertarget="sawbroker-fee-info" popovertargetaction="hide" aria-label="' . self::text('close') . '">'
            . '<svg class="sb:size-4" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M12 4 4 12M4 4l8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>'
            . '</button>'
            . '</div>'
            . '</dialog>';
    }

    /**
     * The design drops the domain summary on small screens, where the heading
     * already names the domain just above.
     */
    private static function summary(array $vars)
    {
        $html = '<div class="sb:hidden sb:@4xl:mb-4 sb:@4xl:block">'
            . '<div class="sb:text-sm sb:uppercase sb:text-slate-500">' . self::text('cardLabel') . '</div>';

        if ($vars['domain'] !== '') {
            $html .= '<div class="sb:mt-1 sb:font-dm-sans sb:text-5xl sb:font-semibold sb:text-blue-700 sb:[overflow-wrap:anywhere]">' . self::esc($vars['domain']) . '</div>'
                . '<div class="sb:mt-2 sb:w-fit sb:rounded-full sb:bg-slate-100 sb:px-3 sb:py-1 sb:text-sm sb:text-slate-600">' . self::text('cardStatus') . '</div>';
        }

        $html .= '<ul class="sb:mt-4 sb:flex sb:flex-col sb:gap-3 sb:border-t sb:border-slate-200 sb:pt-5">';
        foreach (self::BENEFITS as $key) {
            $html .= '<li class="sb:flex sb:items-center sb:gap-3 sb:text-sm sb:text-slate-600">'
                . '<span class="sb:flex sb:size-5 sb:flex-none sb:items-center sb:justify-center sb:rounded-md sb:bg-gradient-5 sb:shadow-tile">'
                . '<img class="sb:size-4" src="' . self::asset($vars, 'check.svg') . '" alt="" width="16" height="16">'
                . '</span>'
                . self::text($key)
                . '</li>';
        }

        return $html . '</ul></div>';
    }

    private static function features(array $vars)
    {
        $html = '<div class="sb:grid sb:gap-3 sb:@4xl:col-span-2 sb:@4xl:row-start-2 sb:@4xl:grid-cols-3 sb:@4xl:gap-4 sb:@5xl:col-span-1 sb:@5xl:mt-6">';

        foreach (self::FEATURES as $feature) {
            $html .= '<div class="sb:flex sb:gap-4 sb:rounded-2xl sb:border sb:border-white sb:bg-white/50 sb:p-4 sb:@4xl:flex-col sb:@4xl:gap-3">'
                . self::featureIcon($vars, $feature['icon'])
                . '<div>'
                . '<div class="sb:font-dm-sans sb:text-base sb:font-semibold sb:text-slate-800">' . self::text($feature['title']) . '</div>'
                . '<p class="sb:mt-1 sb:text-xs sb:text-slate-500 sb:@4xl:text-sm">' . self::text($feature['text']) . '</p>'
                . '</div>'
                . '</div>';
        }

        return $html . '</div>';
    }

    private static function featureIcon(array $vars, $icon)
    {
        return '<div class="sb:flex sb:size-12 sb:flex-none sb:items-center sb:justify-center sb:rounded-xl sb:bg-gradient-5 sb:shadow-tile sb:@4xl:size-10 sb:@4xl:rounded-lg">'
            . '<img class="sb:size-8" src="' . self::asset($vars, $icon) . '" alt="" width="32" height="32">'
            . '</div>';
    }

    private static function iconTile(array $vars, $icon)
    {
        return '<div class="sb:flex sb:size-12 sb:flex-none sb:items-center sb:justify-center sb:rounded-xl sb:bg-blue-100 sb:shadow-sm">'
            . '<img class="sb:size-8" src="' . self::asset($vars, $icon) . '" alt="" width="32" height="32">'
            . '</div>';
    }

    private static function asset(array $vars, $file)
    {
        return self::esc($vars['assetBase'] . '/img/' . $file);
    }

    private static function text($key, array $replace = [])
    {
        return self::esc(Lang::get($key, $replace));
    }

    private static function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
