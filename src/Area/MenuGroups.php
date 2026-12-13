<?php

/**
 * Sidebar groups: Patients, Appointments, Clinical and the others of the design.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Menu\MenuEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Menu\MenuGrouping;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class MenuGroups implements ShellArea
{
    /** Runs after the listeners of other modules, so it sees the entries they add or remove. */
    public const PRIORITY = -1000;

    /** On any error the event keeps the OpenEMR menu in its own order. */
    public function subscribe(EventDispatcherInterface $dispatcher, ShellTemplates $shell): void
    {
        $dispatcher->addListener(MenuEvent::MENU_RESTRICT, Guard::listener(
            'Menu groups, menu left in its own order,',
            static function (MenuEvent $event) use ($shell): void {
                if (!$shell->isAccepted()) {
                    return;
                }
                $translator = Translator::fromOpenEmr();
                // OpenEMR stores menu labels escaped.
                $grouping = new MenuGrouping(static fn(string $name): string => text($translator->translate($name)));
                $event->setMenu($grouping->group($event->getMenu()));
            }
        ), self::PRIORITY);
    }
}
