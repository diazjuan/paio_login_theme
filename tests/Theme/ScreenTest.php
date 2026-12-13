<?php

/**
 * Which pages get the theme.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Theme\Screen;

require_once dirname(__DIR__) . '/bootstrap.php';

$cases = [
    '/interface/main/tabs/main.php' => Screen::Main,
    '/interface/main/calendar/index.php' => Screen::Inner,
    '/interface/super/edit_globals.php' => Screen::Inner,
    '/controller.php' => Screen::Inner,
    '/library/ajax/upload.php' => Screen::Inner,
    '/interface/modules/custom_modules/some_module/portal/page.php' => Screen::Inner,
    '/interface/login/login.php' => Screen::Outside,
    '/interface/main/main_screen.php' => Screen::Outside,
    '/portal/home.php' => Screen::Outside,
    '/oauth2/default/authorize' => Screen::Outside,
];
foreach ($cases as $script => $expected) {
    check(Screen::fromScriptName($script, '') === $expected, $script . ' is ' . $expected->name);
    check(Screen::fromScriptName('/openemr' . $script, '/openemr') === $expected, '/openemr' . $script . ' is ' . $expected->name);
}
