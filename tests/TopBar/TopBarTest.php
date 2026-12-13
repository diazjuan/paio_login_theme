<?php

/**
 * Top bar: Spanish texts, the functions and names OpenEMR relies on, and where the shortcut loads.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Events\Core\ScriptFilterEvent;
use OpenEMR\Modules\PahoLoginTheme\Area\TopBar;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;

require_once dirname(__DIR__) . '/bootstrap.php';

$template = (string)file_get_contents(
    ModuleInfo::directory() . '/templates-shell/interface/main/tabs/user_data_template.html.twig'
);

foreach (['viewMessages', 'editSettings', 'changePassword', 'changeMFA', 'logout'] as $function) {
    check(str_contains($template, 'click: ' . $function . '"'), 'the top bar calls ' . $function . '()');
}
check(substr_count($template, "navigateTab('./../about_page.php'") === 2, 'help and About open the About page');

preg_match_all("/\\{\\{ '([^']+)'\\|paio_xl[ta] \\}\\}/", $template, $matches);
$used = array_unique($matches[1]);
$spanish = require ModuleInfo::directory() . '/translations/es/topbar.php';
check($used !== [] && array_diff($used, array_keys($spanish)) === [], 'every text of the top bar has a Spanish text');
check(array_diff(array_keys($spanish), $used) === [], 'no Spanish text of the top bar is unused');

/** @return string[] Scripts added to one page while the main screen is not accepted. */
function topBarScripts(string $page): array
{
    $GLOBALS['webroot'] = '/openemr';
    $dispatcher = new FakeDispatcher();
    $unused = static fn(): never => throw new \LogicException('not called in this test');
    (new TopBar())->subscribe($dispatcher, new ShellTemplates('/none', $unused, $unused));
    $event = new ScriptFilterEvent($page, ['script_name' => $page]);
    return $dispatcher->dispatch($event, ScriptFilterEvent::EVENT_NAME)->getScripts();
}

$inner = topBarScripts('/openemr/interface/main/finder/dynamic_finder.php');
check(count($inner) === 1 && str_contains($inner[0], 'js/topbar-inner.js'), 'pages inside tabs get the shortcut');
check(topBarScripts('/openemr/interface/login/login.php') === [], 'the login page does not get the shortcut');
check(topBarScripts('/openemr/interface/main/tabs/main.php') === [], 'a standard main screen does not get the shortcut');
