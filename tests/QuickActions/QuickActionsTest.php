<?php

/**
 * Quick actions: permissions of each button, hidden buttons on an error, and Spanish texts.
 *
 * The permission classes of OpenEMR are replaced here by small stand-ins.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Common\Acl {
    /** Answers from a list, and records what was asked. */
    class AclMain
    {
        /** @var array<string, list<string>> Permissions of the user by "section/value" or form. */
        public static array $granted = [];
        public static bool $fails = false;

        public static function aclCheckCore($section, $value, $user = '', $returnValue = ''): bool
        {
            return self::has($section . '/' . $value, (array)$returnValue);
        }

        public static function aclCheckForm($form, $user = '', $returnValue = ''): bool
        {
            return self::has($form, (array)$returnValue);
        }

        private static function has(string $name, array $wanted): bool
        {
            if (self::$fails) {
                throw new \RuntimeException('no permission tables');
            }
            return array_intersect(self::$granted[$name] ?? [], $wanted) !== [];
        }
    }
}

namespace OpenEMR\Modules\PahoLoginTheme\Tests {

    use OpenEMR\Common\Acl\AclMain;
    use OpenEMR\Events\Core\TwigEnvironmentEvent;
    use OpenEMR\Modules\PahoLoginTheme\Area\QuickActions;
    use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
    use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;

    require_once dirname(__DIR__) . '/bootstrap.php';

    $sourceFolder = sys_get_temp_dir() . '/paiotheme_quick_' . getmypid();
    check(mkdir($sourceFolder) && file_put_contents($sourceFolder . '/registry.inc.php', '<?php') !== false, 'temporary folder');
    register_shutdown_function(static function () use ($sourceFolder): void {
        unlink($sourceFolder . '/registry.inc.php');
        rmdir($sourceFolder);
    });
    $GLOBALS['srcdir'] = $sourceFolder;

    /** Keeps the variables given to the templates. */
    final class FakeTwig
    {
        public array $globals = [];

        public function addGlobal(string $name, mixed $value): void
        {
            $this->globals[$name] = $value;
        }
    }

    /** @return array<string, bool> Template variables after the listener ran. */
    function quickActionVariables(array $granted, bool $accepted = true): array
    {
        AclMain::$granted = $granted;
        $shell = new ShellTemplates('', static fn() => throw new \LogicException('not used'), static fn(string $text): string => $text);
        (new \ReflectionProperty($shell, 'accepted'))->setValue($shell, $accepted);
        $dispatcher = new FakeDispatcher();
        (new QuickActions())->subscribe($dispatcher, $shell);
        $twig = new FakeTwig();
        $dispatcher->dispatch(new TwigEnvironmentEvent($twig), TwigEnvironmentEvent::EVENT_CREATED);
        return $twig->globals;
    }

    $appointment = QuickActions::MAY_ADD_APPOINTMENT;
    $note = QuickActions::MAY_ADD_NOTE;

    check(quickActionVariables([]) === [$appointment => false, $note => false], 'no permission: no button');
    check(quickActionVariables(['patients/appt' => ['view', 'addonly']])[$appointment] === false, 'reading appointments is not enough');
    check(quickActionVariables(['patients/appt' => ['write']]) === [$appointment => true, $note => false], 'write permission on appointments');
    check(quickActionVariables(['patients/appt' => ['wsome']])[$appointment] === true, 'limited write permission, accepted by the dialog too');
    check(quickActionVariables(['newpatient' => ['addonly']]) === [$appointment => false, $note => true], 'permission to add visits');
    check(quickActionVariables(['newpatient' => ['view']])[$note] === false, 'reading visits is not enough');
    $GLOBALS['disable_calendar'] = '1';
    check(quickActionVariables(['patients/appt' => ['write']])[$appointment] === false, 'no appointment button without calendar');
    unset($GLOBALS['disable_calendar']);
    check(quickActionVariables(['patients/appt' => ['write']], false) === [], 'nothing is done with the standard main screen');

    AclMain::$fails = true;
    $log = captureLog(static function (): void {
        check(quickActionVariables([]) === [], 'an error in the permission check gives no button');
    });
    check(substr_count($log, '[PAIO Theme] Quick actions') === 1, 'the error is logged once');

    $templates = ModuleInfo::directory() . '/templates-shell/';
    $template = (string)file_get_contents($templates . 'paio/quick_actions.html.twig');
    check(str_contains($template, $appointment) && str_contains($template, $note), 'the template reads both variables');
    check(
        substr_count((string)file_get_contents($templates . 'interface/main/tabs/menu_template.html.twig'), "include('paio/quick_actions.html.twig')") === 1,
        'the menu includes the quick actions once'
    );
    preg_match_all("/\\{\\{ '([^']+)'\\|paio_xl[ta] \\}\\}/", $template, $matches);
    $used = array_unique($matches[1]);
    $spanish = require ModuleInfo::directory() . '/translations/es/quick-actions.php';
    check($used !== [] && array_diff($used, array_keys($spanish)) === [], 'every text has a Spanish text');
    check(array_diff(array_keys($spanish), $used) === [], 'no Spanish text is unused');
}
