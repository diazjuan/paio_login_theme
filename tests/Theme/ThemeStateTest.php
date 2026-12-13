<?php

/**
 * Every combination of setting, OpenEMR version and theme.off.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Theme\ThemeState;

require_once dirname(__DIR__) . '/bootstrap.php';

// Stored value => counts as on. The missing row is tested as null.
$settings = [[null, true], ['1', true], ['0', false], ['', false]];
$versions = ['8.3.0' => true, '8.3.1' => false, '8.2.0' => false, '8.4.0' => false, '7.0.3' => false, '8.3' => false, '..' => false];

foreach ($settings as [$theme, $themeOn]) {
    foreach ($versions as $version => $tested) {
        foreach ([false, true] as $offFile) {
            $expected = $themeOn && $tested && !$offFile;
            $case = 'setting ' . var_export($theme, true) . ', version ' . $version . ', theme.off ' . ($offFile ? 'present' : 'absent');
            check((new ThemeState($theme, null, (string)$version, $offFile))->isThemeActive() === $expected, $case . ' => ' . ($expected ? 'active' : 'inactive'));
            foreach ($settings as [$dashboard, $dashboardOn]) {
                $state = new ThemeState($theme, $dashboard, (string)$version, $offFile);
                check($state->isDashboardActive() === ($expected && $dashboardOn), '  dashboard ' . var_export($dashboard, true));
            }
        }
    }
}
