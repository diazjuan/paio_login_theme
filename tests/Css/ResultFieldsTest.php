<?php

/**
 * Safety rules of the styles that widen clinical fields: they load on their own screens only, with
 * every OpenEMR theme, set sizes only, hide nothing and leave printing alone.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Events\Core\ScriptFilterEvent;
use OpenEMR\Events\Core\StyleFilterEvent;
use OpenEMR\Modules\PahoLoginTheme\Area\ResultFields;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

require_once dirname(__DIR__) . '/bootstrap.php';

$results = '/interface/orders/orders_results.php';
check(ResultFields::filesFor($results, '') === ['css/results-review.css', 'js/full-values.js', 'js/results-review.js'], 'results screen gets its files');
check(ResultFields::filesFor('/openemr' . $results, '/openemr') === ResultFields::filesFor($results, ''), 'also below a web root');
foreach (['/interface/orders/single_order_results.php', '/interface/orders/orders_results.php.bak', '/other' . $results, '/interface/main/tabs/main.php', ''] as $other) {
    check(ResultFields::filesFor($other, '') === [], 'no files on "' . $other . '"');
}

foreach (['style_light', 'style_dark', 'style_solar'] as $theme) {
    $GLOBALS['css_header'] = '/public/themes/' . $theme . '.css';
    $dispatcher = new FakeDispatcher();
    (new ResultFields())->subscribe($dispatcher);
    $styles = new StyleFilterEvent('page', [StyleFilterEvent::CONTEXT_ARGUMENT_SCRIPT_NAME => $results]);
    $dispatcher->dispatch($styles, StyleFilterEvent::EVENT_NAME);
    $scripts = new ScriptFilterEvent('page', [ScriptFilterEvent::CONTEXT_ARGUMENT_SCRIPT_NAME => $results]);
    $dispatcher->dispatch($scripts, ScriptFilterEvent::EVENT_NAME);
    check(count($styles->getStyles()) === 1 && count($scripts->getScripts()) === 2, 'loaded with ' . $theme);
}

$sizes = ['display', 'overflow-x', 'width', 'min-width', 'max-width', 'padding-left', 'padding-right', 'font-size', 'field-sizing', 'text-overflow', 'left', 'position', 'z-index', 'flex-wrap'];
foreach (['results-review.css', 'clinical-fields.css'] as $name) {
    $css = strtolower((string)file_get_contents(ModuleInfo::directory() . '/public/css/' . $name));
    $plain = trim((string)preg_replace(['~/\*.*?\*/~s', '/\s+/'], ['', ' '], $css));
    preg_match_all('/[{;] ?([a-z-]+) ?:(?=[^{}]*[;}])/', $plain, $found);
    $others = array_diff($found[1], $sizes);
    check($found[1] !== [] && $others === [], $name . ' sets sizes only: ' . implode(', ', $others));
    check(preg_match('/: ?none/', $plain) === 0 && !str_contains($plain, 'hidden'), $name . ' hides nothing');
    check(str_starts_with($plain, '@media screen {') && substr_count($plain, '@media') === 1 && str_ends_with($plain, '} }'), $name . ' applies to the screen only');
}
