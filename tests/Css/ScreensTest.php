<?php

/**
 * Safety rules of the inner screen styles: nothing hides, moves or covers an element, printing is
 * left alone, and the styles load only with the light OpenEMR themes.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Events\Core\StyleFilterEvent;
use OpenEMR\Modules\PahoLoginTheme\Area\InnerScreens;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

require_once dirname(__DIR__) . '/bootstrap.php';

/** Comments out, lower case, one space at most: the form the rules below look at. */
function plainCss(string $css): string
{
    $plain = preg_replace(['~/\*.*?\*/~s', '/\s+/'], ['', ' '], strtolower($css));
    return trim((string)$plain);
}

/** First forbidden declaration in $css, or an empty string. */
function forbiddenIn(string $css): string
{
    $hiding = '/display ?: ?none|visibility ?: ?(hidden|collapse)|opacity ?:|pointer-events/';
    return preg_match($hiding, plainCss($css), $found) === 1 ? $found[0] : '';
}

/** Properties used in $css that are not in the list of colour properties. */
function otherProperties(string $css): array
{
    $allowed = ['color', 'background', 'background-color', 'border-color', 'border-left-color', 'border-bottom-color', 'box-shadow'];
    preg_match_all('/[{;] ?(-{0,2}[a-z][a-z-]*) ?:(?=[^{}]*[;}])/', plainCss($css), $found);
    return array_values(array_diff($found[1], $allowed, ['--primary']));
}

foreach (['display:none', 'DISPLAY : none', 'visibility: hidden', 'opacity: 0', 'opacity:0.0', 'pointer-events: none'] as $bad) {
    check(forbiddenIn(".a { color: red; $bad; }") !== '', 'the check finds "' . $bad . '"');
}
check(otherProperties('.a { color: red; position: fixed; }') === ['position'], 'the check finds a property that moves things');

$css = (string)file_get_contents(ModuleInfo::directory() . '/public/css/screens.css');
$others = otherProperties($css);
check($others === ['flex-wrap'], 'screens.css sets colours only, and lets the visit toolbar wrap once: ' . implode(', ', $others));
check(forbiddenIn($css) === '', 'screens.css hides nothing');
$plain = plainCss($css);
check(str_starts_with($plain, '@media screen {') && substr_count($plain, '@media') === 1 && str_ends_with($plain, '} }'), 'screens.css applies to the screen only, not to print');
check(preg_match('/danger|warning|success|\binfo\b|event_|invalid(?!\):not\(\.is-valid\))/', $plain) === 0, 'screens.css has no rule for warning, result or event colours');

foreach (['/public/themes/style_light.css?v=83', '/oe/public/themes/compact_style_light.css', '/public/themes/rtl_style_light.css', '/public/themes/rtl_compact_style_light.css?v=1'] as $light) {
    check(InnerScreens::isLightTheme($light), 'light theme: ' . $light);
}
foreach (['', '/public/themes/style_dark.css?v=83', '/public/themes/style_solar.css', '/public/themes/style_cobalt_blue.css', '/public/themes/style_dark.css?x=style_light.css'] as $other) {
    check(!InnerScreens::isLightTheme($other), 'not a light theme: ' . $other);
}

/** Number of styles the area adds to one page. */
$stylesFor = static function (string $theme, string $script): int {
    $GLOBALS['css_header'] = $theme;
    $dispatcher = new FakeDispatcher();
    (new InnerScreens())->subscribe($dispatcher);
    $event = new StyleFilterEvent('page', [StyleFilterEvent::CONTEXT_ARGUMENT_SCRIPT_NAME => $script]);
    $dispatcher->dispatch($event, StyleFilterEvent::EVENT_NAME);
    return count($event->getStyles());
};
$light = '/public/themes/style_light.css?v=83';
check($stylesFor($light, '/interface/main/finder/dynamic_finder.php') === 1, 'loaded inside tabs');
check($stylesFor($light, '/interface/main/tabs/main.php') === 0, 'not loaded on the main screen');
check($stylesFor($light, '/interface/login/login.php') === 0, 'not loaded on the login page');
check($stylesFor('/public/themes/style_dark.css', '/interface/main/finder/dynamic_finder.php') === 0, 'not loaded with the dark theme');
