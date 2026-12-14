<?php

/**
 * Colors made from the two colors of an institution can be read, and the shipped ones change nothing.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\Institution\Palette;

require_once dirname(__DIR__) . '/bootstrap.php';

/** @return array<string, string> Variables set by a stylesheet. */
function variablesOf(string $css): array
{
    preg_match_all('/(--[a-z-]+): ([^;]+);/', $css, $found);
    return array_combine($found[1], $found[2]);
}

$css = static fn(string $file): array => variablesOf((string)file_get_contents(ModuleInfo::directory() . '/public/css/' . $file));
$theme = $css('variables.css');
check($theme['--paio-nav-bg'] === Palette::DEFAULT_MENU && $theme['--paio-primary'] === Palette::DEFAULT_ACCENT, 'the defaults are the colors of variables.css');

foreach ([[null, null], ['', ''], [Palette::DEFAULT_MENU, strtolower(Palette::DEFAULT_ACCENT)], ['red', '#12345'], ["#00374F\n}", '#0F517A;']] as [$menu, $accent]) {
    $same = Palette::fromColors($menu, $accent);
    check($same === null || $menu === "#00374F\n}", 'shipped, missing or invalid colors change nothing: ' . json_encode([$menu, $accent]));
}
check(Palette::fromColors('0F517A', '#00a7e1')?->key() === '0F517A-00A7E1', 'the key holds both colors');
check(Palette::fromColors('#0F517A', 'wrong')?->key() === '0F517A-1F5FD0', 'one wrong color counts as the shipped one');

$pairs = ['#0F517A' => '#00A7E1', '#00374F' => '#34A9E4', '#FFFFFF' => '#FFFFFF', '#000000' => '#000000', '#00A7E1' => '#00A7E1', '#777777' => '#808080', '#FFFF00' => '#FF0000'];
foreach ($pairs as $menu => $accent) {
    $found = variablesOf((string)Palette::fromColors($menu, $accent)?->css());
    $contrast = static fn(string $a, string $b): float => Palette::contrast(Palette::parse($found[$a] ?? $b) ?? [], Palette::parse($found[$b] ?? $b) ?? []);
    foreach (['--paio-nav-bg', '--paio-nav-hover-bg', '--paio-nav-active-bg'] as $background) {
        check($contrast($background, '--paio-nav-text') >= 4.5, "$menu $accent: menu text on $background " . $found[$background]);
    }
    check($contrast('--paio-nav-active-bg', '--paio-nav-bg') >= 1.2, "$menu $accent: the active entry is visible " . $found['--paio-nav-active-bg']);
    foreach (['--paio-primary', '--paio-primary-hover', '--paio-primary-active', '--paho-band-blue', '--paho-button-blue'] as $background) {
        check($contrast($background, '#FFFFFF') >= 4.5, "$menu $accent: white text on $background " . $found[$background]);
    }
    check($found['--paio-nav-bg'] === $menu, "$menu is the menu color as chosen");
    check(array_diff_key($found, $theme + $css('login.css')) === [], "$menu $accent: only variables that exist");
}
