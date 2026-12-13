<?php

/**
 * Colour values live in variables.css only. login.css is apart because it works with the theme off.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

require_once dirname(__DIR__) . '/bootstrap.php';

$directory = ModuleInfo::directory() . '/public/css/';
preg_match_all('/^\s*(--paio-[a-z0-9-]+)\s*:/m', (string)file_get_contents($directory . 'variables.css'), $matches);
$defined = $matches[1];
check($defined !== [], 'variables.css defines colours');

foreach (glob($directory . '*.css') ?: [] as $file) {
    $name = basename($file);
    if (in_array($name, ['variables.css', 'login.css'], true)) {
        continue;
    }
    $css = preg_replace('~/\*.*?\*/~s', '', (string)file_get_contents($file));
    check(preg_match('/:[^;{}]*(#[0-9a-f]{3,8}\b|\brgba?\(|\bhsla?\()/i', $css) === 0, $name . ' holds no colour value');
    preg_match_all('/var\((--paio-[a-z0-9-]+)/', $css, $used);
    check(array_diff($used[1], $defined) === [], $name . ' uses only defined variables');
}
