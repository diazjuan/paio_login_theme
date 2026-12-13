<?php

/**
 * The module templates of the main screen are used all together or not at all.
 *
 * Uses the Twig library of the OpenEMR installation that holds the module. Broken templates are
 * written to a temporary folder, never to templates-shell/.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Events\Core\ScriptFilterEvent;
use OpenEMR\Events\Core\StyleFilterEvent;
use OpenEMR\Events\Core\TwigEnvironmentEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

require_once dirname(__DIR__) . '/bootstrap.php';

require_once dirname(__DIR__) . '/Support/twig.php';

const MAIN = '/openemr/interface/main/tabs/main.php';
const MENU = 'interface/main/tabs/menu_template.html.twig';
const CORE_MENU = '<script type="text/html" id="menu-action">core</script><script type="text/html" id="menu-template">core</script>';
const GOOD_MENU = '<script type="text/html" id="menu-action">{{ "Main menu"|paio_xlt }}</script><script type="text/html" id="menu-template">module</script>';

$GLOBALS['webroot'] = '/openemr';
$root = sys_get_temp_dir() . '/paiotheme_shell_' . getmypid();
register_shutdown_function(static function () use ($root): void {
    removeFolder($root);
});

function removeFolder(string $folder): void
{
    foreach (is_dir($folder) ? array_diff(scandir($folder) ?: [], ['.', '..']) : [] as $name) {
        is_dir($folder . '/' . $name) ? removeFolder($folder . '/' . $name) : unlink($folder . '/' . $name);
    }
    if (is_dir($folder)) {
        rmdir($folder);
    }
}

/** @param array<string, string> $files Name => content. @return string New folder with the files. */
function folder(string $root, string $name, array $files): string
{
    $folder = $root . '/' . $name;
    foreach ($files as $file => $content) {
        $path = $folder . '/' . $file;
        if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0700, true)) {
            throw new \RuntimeException('Cannot create ' . dirname($path));
        }
        if (file_put_contents($path, $content) === false) {
            throw new \RuntimeException('Cannot write ' . $path);
        }
    }
    return $folder;
}

/**
 * Load the main screen as OpenEMR does: create Twig, print the head, render the menu.
 *
 * @return array{menu: string, styles: string[], scripts: string[], accepted: bool, log: string}
 */
function mainScreen(string $core, string $shellFolder, string $script = MAIN, ?callable $prepare = null): array
{
    $newTwig = static fn(): Environment => new Environment(new FilesystemLoader([$core]), ['autoescape' => false]);
    $_SERVER['SCRIPT_NAME'] = $script;
    $shell = new ShellTemplates($shellFolder, $newTwig, static fn(string $s): string => $s . ' <es>');
    $dispatcher = new FakeDispatcher();
    $shell->requireFiles([MENU], ['css/variables.css'], ['css/variables.css']);
    $result = [];
    $result['log'] = captureLog(static function () use (&$result, $shell, $dispatcher, $newTwig, $script, $prepare): void {
        $shell->subscribe($dispatcher);
        if ($prepare !== null) {
            $prepare($shell, $dispatcher);
        }
        $twig = $newTwig();
        $dispatcher->dispatch(new TwigEnvironmentEvent($twig), TwigEnvironmentEvent::EVENT_CREATED);
        $context = ['script_name' => $script];
        $result['scripts'] = $dispatcher->dispatch(new ScriptFilterEvent($script, $context), ScriptFilterEvent::EVENT_NAME)->getScripts();
        $result['styles'] = $dispatcher->dispatch(new StyleFilterEvent($script, $context), StyleFilterEvent::EVENT_NAME)->getStyles();
        $result['accepted'] = $shell->isAccepted();
        // A module may add a filter after this one; the check must not have closed the environment.
        $twig->addFilter(new TwigFilter('other_module', static fn(string $s): string => $s));
        $result['menu'] = $twig->render(MENU);
    });
    return $result;
}

/** A standard menu, no style, no script, and one log line with $reason. */
function checkStandard(array $screen, string $reason, string $label): void
{
    $lines = substr_count($screen['log'], '[PAIO Theme] ');
    check(
        $screen['menu'] === CORE_MENU && $screen['styles'] === [] && $screen['scripts'] === [] && !$screen['accepted'],
        $label . ': complete standard menu without sidebar files'
    );
    check($lines === ($reason === '' ? 0 : 1) && ($reason === '' || str_contains($screen['log'], $reason)), $label . ': log, ' . $lines . ' line');
}

$core = folder($root, 'core', [MENU => CORE_MENU]);

$good = mainScreen($core, folder($root, 'good', [MENU => GOOD_MENU]));
check($good['accepted'] && str_contains($good['menu'], '>module<'), 'good template: module menu');
check(count($good['styles']) === 1 && count($good['scripts']) === 1, 'good template: styles and scripts');
check(str_contains($good['menu'], 'Main menu &lt;es&gt;'), 'paio_xlt translates and escapes');
check($good['log'] === '', 'good template: nothing logged');

$bad = [
    'syntax error' => ['{% if %}', 'Unexpected token'],
    'unknown filter' => [GOOD_MENU . '{{ "x"|no_such_filter }}', 'no_such_filter'],
    'error while rendering' => [GOOD_MENU . '{{ include("missing.twig") }}', 'missing.twig'],
    'missing block' => ['<script type="text/html" id="menu-action"></script>', 'lacks menu-template'],
    'cut off file' => [substr(GOOD_MENU, 0, -9), 'is cut off'],
    'empty file' => ['', 'lacks menu-action, menu-template'],
];
foreach ($bad as $name => [$content, $reason]) {
    checkStandard(mainScreen($core, folder($root, 'bad ' . $name, [MENU => $content])), $reason, $name);
}
checkStandard(
    mainScreen($core, folder($root, 'other', [MENU => GOOD_MENU, 'paio/part.html.twig' => '{% if %}'])),
    'Unexpected token',
    'error in another template of the folder'
);
checkStandard(mainScreen($core, folder($root, 'none', ['other.html.twig' => ''])), 'Missing module file templates-shell/', 'template file missing');
checkStandard(mainScreen($core, $root . '/no-such-folder'), 'Missing module file templates-shell/', 'folder missing');
checkStandard(
    mainScreen($core, $root . '/good', MAIN, static fn(ShellTemplates $shell) => $shell->requireFiles([], ['css/no-such-file.css'])),
    'Missing module file public/css/no-such-file.css',
    'stylesheet missing'
);
checkStandard(mainScreen($core, $root . '/good', MAIN, static fn(ShellTemplates $shell) => $shell->reject()), '', 'area rejected');
checkStandard(
    mainScreen($core, $root . '/good', MAIN, static function (ShellTemplates $shell, FakeDispatcher $dispatcher): void {
        $dispatcher->dispatch(new StyleFilterEvent(MAIN, ['script_name' => MAIN]), StyleFilterEvent::EVENT_NAME);
    }),
    '',
    'head printed before Twig exists'
);
checkStandard(mainScreen($core, $root . '/good', '/openemr/interface/main/calendar/index.php'), '', 'inner screen');

// The files that ship with the module.
$shipped = ModuleInfo::directory() . '/templates-shell';
$screen = mainScreen($core, $shipped);
check($screen['accepted'], 'the shipped templates are accepted ' . trim($screen['log']));
check(str_contains($screen['menu'], 'click: menuActionClick'), 'the shipped menu uses the OpenEMR click function');
foreach (['menuLabel', 'menuEntries', 'menuSection'] as $class) {
    check(preg_match('/class="[^"]*\b' . $class . '\b/', $screen['menu']) === 1, 'the shipped menu keeps the class ' . $class);
}
