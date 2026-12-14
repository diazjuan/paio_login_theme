<?php

/**
 * Listeners as OpenEMR calls them: theme on, theme off, and an error inside each one.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Events\Core\ScriptFilterEvent;
use OpenEMR\Events\Core\StyleFilterEvent;
use OpenEMR\Events\Core\TemplatePageEvent;
use OpenEMR\Events\Core\TwigEnvironmentEvent;
use OpenEMR\Events\Globals\GlobalsInitializedEvent;
use OpenEMR\Menu\MenuEvent;
use OpenEMR\Modules\PahoLoginTheme\Bootstrap;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

require_once __DIR__ . '/bootstrap.php';

if (is_file(ModuleInfo::directory() . '/theme.off')) {
    // The file is a real switch of this installation; the expectations below are for a theme that is on.
    check(false, 'theme.off is absent while the tests run');
}

$GLOBALS['webroot'] = '/openemr';
$GLOBALS['v_major'] = '8';
$GLOBALS['v_minor'] = '3';
$GLOBALS['v_patch'] = '0';

/** @return FakeDispatcher Dispatcher with the module connected. $setting null means no row. */
function connect(?string $setting): FakeDispatcher
{
    unset($GLOBALS['paio_theme_enabled']);
    if ($setting !== null) {
        $GLOBALS['paio_theme_enabled'] = $setting;
    }
    $dispatcher = new FakeDispatcher();
    (new Bootstrap($dispatcher))->subscribeToEvents();
    return $dispatcher;
}

/** @return string[] Styles of a page that already has one style of another module. */
function stylesOf(FakeDispatcher $dispatcher, string $script): array
{
    $event = (new StyleFilterEvent($script, ['script_name' => $script]))->setStyles(['/other.css']);
    return $dispatcher->dispatch($event, StyleFilterEvent::EVENT_NAME)->getStyles();
}

/** @return string Template chosen for the login page. */
function loginTemplate(FakeDispatcher $dispatcher, object $loader): string
{
    $twig = new class ($loader) {
        public function __construct(private readonly object $loader)
        {
        }

        public function getLoader(): object
        {
            return $this->loader;
        }
    };
    $dispatcher->dispatch(new TwigEnvironmentEvent($twig), TwigEnvironmentEvent::EVENT_CREATED);
    $event = new TemplatePageEvent('login/login.php', [], 'core.html.twig');
    return $dispatcher->dispatch($event, TemplatePageEvent::RENDER_EVENT)->getTwigTemplate();
}

$goodLoader = new class {
    public function prependPath(string $path): void
    {
        if (!is_dir($path)) {
            throw new \RuntimeException('not a folder');
        }
    }
};
$badLoader = new class {
    public function prependPath(string $path): void
    {
        throw new \RuntimeException("forced\nerror");
    }
};
$main = '/openemr/interface/main/tabs/main.php';
$inner = '/openemr/interface/main/calendar/index.php';

$on = connect(null);
$mainStyles = stylesOf($on, $main);
check($mainStyles[0] === '/other.css', 'styles of other modules are kept');
check(str_starts_with($mainStyles[1], '/openemr/interface/modules/custom_modules/' . basename(ModuleInfo::directory()) . '/public/css/variables.css'), 'variables load first');
check(preg_match('/\?m=\d+\.\d+\.\d+-\d+$/', $mainStyles[1]) === 1, 'the address has the module version and file time');
check(count(stylesOf($on, $inner)) > 1, 'inner screens get styles');
check(stylesOf($on, '/openemr/portal/home.php') === ['/other.css'], 'the patient portal gets none');
check(loginTemplate($on, $goodLoader) === 'login/paho_ops_login.html.twig', 'login branding with the theme on');

$off = connect('');
check(stylesOf($off, $main) === ['/other.css'] && stylesOf($off, $inner) === ['/other.css'], 'no styles with the theme off');
check(!isset($off->listeners[ScriptFilterEvent::EVENT_NAME]), 'no script listeners with the theme off');
check(loginTemplate($off, $goodLoader) === 'login/paho_ops_login.html.twig', 'login branding with the theme off');

$service = new FakeGlobalsService();
$off->dispatch(new GlobalsInitializedEvent($service), GlobalsInitializedEvent::EVENT_HANDLE);
$setting = $service->sections['Tema PAIO']['paio_theme_enabled'] ?? null;
check($setting !== null && $setting->label === 'Usar el tema PAIO' && $setting->default === '1', 'Config section in Spanish, ticked by default');

$setting = $service->sections['Tema PAIO']['paio_dashboard_enabled'] ?? null;
check($setting !== null && $setting->label === 'Abrir primero el panel clínico' && $setting->default === '1', 'dashboard setting, ticked by default');
$menuListeners = static fn(FakeDispatcher $d): int => count($d->listeners[MenuEvent::MENU_RESTRICT] ?? []);
check($menuListeners($off) === 1, 'with the theme off only the removal of the dashboard tab listens to the menu');
$GLOBALS['paio_dashboard_enabled'] = '0';
check($menuListeners(connect(null)) === $menuListeners($on), 'the dashboard can be off with the theme on');
unset($GLOBALS['paio_dashboard_enabled']);

$names = array_keys($service->sections['Tema PAIO']);
check($names === ['paio_theme_enabled', 'paio_dashboard_enabled', 'paio_institution_logo_row', 'paio_menu_color', 'paio_accent_color'], 'logo and colors are in the Config section');
$withColors = static fn(array $styles): array => array_values(array_filter($styles, static fn(string $s): bool => str_contains($s, '/public/colors.php?')));
check($withColors($mainStyles) === [], 'no color file with the shipped colors');
$GLOBALS['paio_menu_color'] = '#0F517A';
$GLOBALS['paio_accent_color'] = '#00A7E1';
foreach ([$main, $inner] as $script) {
    $found = $withColors(stylesOf(connect(null), $script));
    check(count($found) === 1 && str_ends_with($found[0], '&colors=0F517A-00A7E1'), 'colors of the institution on ' . basename($script));
}
check(stylesOf(connect(null), '/openemr/portal/home.php') === ['/other.css'], 'the patient portal gets no colors');
unset($GLOBALS['paio_menu_color'], $GLOBALS['paio_accent_color']);

$log = captureLog(static function () use ($badLoader): void {
    check(loginTemplate(connect(null), $badLoader) === 'core.html.twig', 'without the template folder the core login stays');
});
check(str_contains($log, '[PAIO Theme] Login templates failed: forced error'), 'the failure is logged on one line');

// An event without the expected methods makes every listener fail in turn.
$listeners = connect(null)->listeners;
foreach ($listeners as $event => $list) {
    foreach ($list as $i => $listener) {
        $log = captureLog(static fn() => $listener(new \stdClass()));
        check(substr_count($log, '[PAIO Theme] ') === 1, "error in listener $event #$i is caught and logged once");
    }
}
