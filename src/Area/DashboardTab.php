<?php

/**
 * Clinical Dashboard as first tab after login and as first entry of the sidebar.
 *
 * main.php runs the menu event before it reads the list of tabs from the session, so this listener
 * changes both. Nothing is stored outside the session.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Menu\MenuEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Cards;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardPage;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\LandingTabs;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Theme\Screen;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class DashboardTab implements ShellArea
{
    /** After MenuGroups, which would treat the entry as unknown and put it at the end. */
    public const PRIORITY = MenuGroups::PRIORITY - 1;

    private const ICON = 'fa-house';
    private const TABS = 'default_open_tabs';

    /**
     * With the standard main screen, or for a user without any card, there is no dashboard. On any
     * error the tabs and the menu stay as they are.
     */
    public function subscribe(EventDispatcherInterface $dispatcher, ShellTemplates $shell): void
    {
        $dispatcher->addListener(MenuEvent::MENU_RESTRICT, Guard::listener(
            'Dashboard tab, standard tabs used,',
            static function (MenuEvent $event) use ($shell): void {
                if ($shell->isAccepted() && Cards::all()->allowed() !== []) {
                    self::open($event);
                } else {
                    self::removeTab();
                }
            }
        ), self::PRIORITY);
    }

    /**
     * Use this instead of subscribe() while the dashboard is off. It removes the tab that an earlier
     * load of the main screen left in the session.
     */
    public static function subscribeOff(EventDispatcherInterface $dispatcher): void
    {
        $dispatcher->addListener(MenuEvent::MENU_RESTRICT, Guard::listener(
            'Dashboard tab removal',
            static function (MenuEvent $_event): void {
                self::removeTab();
            }
        ), self::PRIORITY);
    }

    private static function open(MenuEvent $event): void
    {
        $address = ModuleInfo::webPath() . DashboardPage::PATH;
        $belowRoot = substr($address, strlen((string)($GLOBALS['webroot'] ?? '')));
        $title = Translator::fromOpenEmr()->translate(DashboardPage::TITLE);
        $menu = [(object)[
            'label' => text($title), // OpenEMR stores menu labels escaped.
            'menu_id' => LandingTabs::NAME,
            'icon' => self::ICON,
            'target' => LandingTabs::NAME,
            'url' => $belowRoot,
            'children' => [],
            'requirement' => 0,
        ], ...$event->getMenu()];
        self::changeTabs(static fn(array $tabs): array => LandingTabs::withDashboard($tabs, ltrim($belowRoot, '/'), $title));
        $event->setMenu($menu);
    }

    private static function removeTab(): void
    {
        self::changeTabs(LandingTabs::withoutDashboard(...));
    }

    /**
     * Only main.php may write to the session here; other pages open it for reading.
     *
     * @param \Closure(mixed[]): mixed[] $change
     */
    private static function changeTabs(\Closure $change): void
    {
        $screen = Screen::fromScriptName((string)($_SERVER['SCRIPT_NAME'] ?? ''), (string)($GLOBALS['webroot'] ?? ''));
        if ($screen !== Screen::Main) {
            return;
        }
        $session = SessionWrapperFactory::getInstance()->getActiveSession();
        $tabs = $session->get(self::TABS);
        $tabs = is_array($tabs) ? $tabs : [];
        $changed = $change($tabs);
        if ($changed !== $tabs) {
            $session->set(self::TABS, $changed);
        }
    }
}
