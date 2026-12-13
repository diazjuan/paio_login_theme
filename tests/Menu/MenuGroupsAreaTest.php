<?php

/**
 * Listener of the sidebar groups: only with the module sidebar, and the OpenEMR menu on any error.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Menu\MenuEvent;
use OpenEMR\Modules\PahoLoginTheme\Area\MenuGroups;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Menu\SidebarGroup;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;

require_once dirname(__DIR__) . '/bootstrap.php';

/** @return mixed[] Menu after the event. $accepted tells if the module templates are in use. */
function menuAfterEvent(array $menu, bool $accepted): array
{
    $shell = new ShellTemplates('', static fn() => throw new \LogicException('not used'), static fn(string $text): string => $text);
    (new \ReflectionProperty($shell, 'accepted'))->setValue($shell, $accepted);
    $dispatcher = new FakeDispatcher();
    (new MenuGroups())->subscribe($dispatcher, $shell);
    return $dispatcher->dispatch(new MenuEvent($menu), MenuEvent::MENU_RESTRICT)->getMenu();
}

$menu = [
    (object)['label' => 'Unknown', 'url' => '/unknown.php'],
    (object)['label' => 'Calendar', 'menu_id' => 'cal0', 'url' => '/interface/main/main_info.php', 'target' => 'cal', 'requirement' => 0],
];
$log = captureLog(static function () use ($menu): void {
    $grouped = menuAfterEvent($menu, true);
    check($grouped[0]->label === 'Citas' && $grouped[0]->icon === 'fa-calendar-days' && $grouped[1]->label === 'Unknown', 'groups with Spanish names');
    check(menuAfterEvent($menu, false) === $menu, 'the standard menu is not grouped');
});
check($log === '', 'nothing is logged');

$loop = (object)['label' => 'Loop'];
$loop->children = [$loop];
$broken = [...$menu, $loop];
$log = captureLog(static function () use ($broken): void {
    check(menuAfterEvent($broken, true) === $broken, 'on an error the menu stays in its own order');
});
check(substr_count($log, '[PAIO Theme] Menu groups') === 1, 'the error is logged once');

$texts = Translator::readSpanishTexts(ModuleInfo::directory() . '/translations/es');
foreach (SidebarGroup::cases() as $group) {
    check(isset($texts[$group->value]), $group->value . ' has a Spanish name');
}
