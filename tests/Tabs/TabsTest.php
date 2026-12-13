<?php

/**
 * The patient bar shows which record is open, so its styles must not hide or shorten any part of it.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

require_once dirname(__DIR__) . '/bootstrap.php';

/**
 * Rules of $css that select a part of the patient bar and hide, cut or cover text.
 *
 * @return list<string> Their selectors.
 */
function cuttingRules(string $css): array
{
    $plain = (string)preg_replace('~/\*.*?\*/~s', '', $css);
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', $plain, $rules, PREG_SET_ORDER);
    $cutting = '/display\s*:\s*none|visibility|opacity|text-overflow|line-clamp|white-space\s*:\s*nowrap|overflow[a-z-]*\s*:\s*(hidden|clip)/i';
    $found = [];
    foreach ($rules as [, $selector, $body]) {
        // The line break of the therapy group bar holds no text.
        if (str_contains($selector, '#attendantData') && !str_ends_with(trim($selector), '> br') && preg_match($cutting, $body) === 1) {
            $found[] = trim($selector);
        }
    }
    return $found;
}

foreach (['display: none', 'overflow: hidden', 'overflow-x:hidden', 'text-overflow: ellipsis', 'white-space: nowrap', 'opacity: 0'] as $bad) {
    check(cuttingRules("#attendantData .ptName { color: red; $bad; }") !== [], 'the check finds "' . $bad . '"');
}
check(cuttingRules('#tabs_div .tabTitle { overflow: hidden; }') === [], 'the check leaves the tab strip alone');

$css = (string)file_get_contents(ModuleInfo::directory() . '/public/css/tabs.css');
check(cuttingRules($css) === [], 'tabs.css hides or cuts nothing in the patient bar: ' . implode(', ', cuttingRules($css)));
