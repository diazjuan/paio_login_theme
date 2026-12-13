<?php

/**
 * Sidebar: Spanish texts, and the names shared by the template, the scripts and the styles.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

require_once dirname(__DIR__) . '/bootstrap.php';

$module = ModuleInfo::directory();
$template = (string)file_get_contents($module . '/templates-shell/interface/main/tabs/menu_template.html.twig');
$script = (string)file_get_contents($module . '/public/js/sidebar-small.js');
$styles = (string)file_get_contents($module . '/public/css/sidebar-small.css');

preg_match_all("/\\{\\{ '([^']+)'\\|paio_xl[ta] \\}\\}/", $template, $matches);
$used = array_unique($matches[1]);
$spanish = require $module . '/translations/es/sidebar.php';
check($used !== [] && array_diff($used, array_keys($spanish)) === [], 'every text of the sidebar has a Spanish text');
check(array_diff(array_keys($spanish), $used) === [], 'no Spanish text of the sidebar is unused');

check(
    preg_match('/<button[^>]*class="paio-sidebar-toggle"[^>]* hidden>/', $template) === 1,
    'the collapse button is hidden until its script runs'
);
foreach (['paio-sidebar-collapsed', 'paio-sidebar-icons', 'paio-sidebar-over', 'paio-sidebar-backdrop', 'paio-sidebar-toggle'] as $class) {
    check(str_contains($script, $class) && str_contains($styles, '.' . $class), $class . ' is in the script and in the styles');
}
