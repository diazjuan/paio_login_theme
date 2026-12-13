<?php

/**
 * Dashboard as first tab and first menu entry, and the cases that leave OpenEMR as it was.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Menu\MenuEvent;
use OpenEMR\Modules\PahoLoginTheme\Area\DashboardTab;
use OpenEMR\Modules\PahoLoginTheme\Area\MenuGroups;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;

require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/Support/dashboard-stubs.php';

$GLOBALS['webroot'] = '/openemr';
$_SERVER['SCRIPT_NAME'] = '/openemr/interface/main/tabs/main.php';
AclMain::$granted = ['patients/appt'];

const CALENDAR = ['option_id' => 'cal', 'title' => 'Calendar', 'notes' => 'interface/main/main_info.php'];
const FIND = ['option_id' => 'pat', 'title' => 'Patient Search / Add', 'notes' => 'interface/new/new.php'];

/**
 * @param mixed $tabs     List of tabs in the session.
 * @param bool  $accepted True with the module main screen. Null for the dashboard off.
 * @return array{mixed, mixed[]} Tabs and menu after the event.
 */
function afterMenu(mixed $tabs, ?bool $accepted = true): array
{
    SessionWrapperFactory::$values = ['default_open_tabs' => $tabs];
    $dispatcher = new FakeDispatcher();
    if ($accepted === null) {
        DashboardTab::subscribeOff($dispatcher);
    } else {
        $shell = new ShellTemplates('', static fn() => throw new \LogicException('not used'), static fn(string $text): string => $text);
        (new \ReflectionProperty($shell, 'accepted'))->setValue($shell, $accepted);
        (new DashboardTab())->subscribe($dispatcher, $shell);
    }
    $menu = $dispatcher->dispatch(new MenuEvent([(object)['label' => 'Other']]), MenuEvent::MENU_RESTRICT)->getMenu();
    return [SessionWrapperFactory::$values['default_open_tabs'], $menu];
}

check(DashboardTab::PRIORITY < MenuGroups::PRIORITY, 'runs after the menu groups');
$path = 'interface/modules/custom_modules/' . basename(ModuleInfo::directory()) . '/public/dashboard.php';
[$tabs, $menu] = afterMenu([CALENDAR, FIND]);
$dashboard = $tabs[0];
check($dashboard === ['notes' => $path, 'option_id' => 'paio_dashboard', 'title' => 'Panel clínico'] && array_slice($tabs, 1) === [CALENDAR, FIND], 'first tab, the others follow');
check(is_file(ModuleInfo::directory() . '/public/dashboard.php'), 'the page exists');
check(count($menu) === 2 && $menu[0]->url === '/' . $path && $menu[0]->target === 'paio_dashboard' && $menu[0]->icon === 'fa-house' && $menu[0]->requirement === 0, 'first menu entry opens the same tab');
check(afterMenu($tabs)[0] === $tabs, 'a second load does not repeat the tab');
check(afterMenu(null)[0] === [$dashboard], 'works without a list of tabs');

$expired = ['notes' => 'interface/main/pwd_expires_alert.php?csrf_token_form=1', 'id' => 'adm', 'label' => 'Password Reset'];
[$tabs, $menu] = afterMenu([$expired, CALENDAR]);
check($tabs === [$expired, CALENDAR] && count($menu) === 2, 'an expired password keeps its page first; the menu entry is there');
$chart = ['notes' => '../patient_file/summary/demographics.php?set_pid=1', 'id' => 'pat', 'label' => 'Dashboard'];
check(afterMenu([CALENDAR, $chart])[0] === [CALENDAR, $chart], 'a patient asked for at login leaves the tabs as they are');

foreach (['off' => null, 'standard main screen' => false] as $case => $accepted) {
    [$tabs, $menu] = afterMenu([$dashboard, CALENDAR], $accepted);
    check($tabs === [CALENDAR] && count($menu) === 1, "$case: the tab is removed and there is no entry");
}
AclMain::$granted = [];
[$tabs, $menu] = afterMenu([CALENDAR]);
check($tabs === [$dashboard, CALENDAR] && count($menu) === 2, 'a user without any permission has the dashboard, with the tasks card');
AclMain::$granted = ['patients/appt'];
$_SERVER['SCRIPT_NAME'] = '/openemr/interface/usergroup/user_admin.php';
check(afterMenu([$dashboard, CALENDAR], null)[0] === [$dashboard, CALENDAR], 'other pages do not write to the session');
