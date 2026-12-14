<?php

/**
 * Connects the module to OpenEMR through core events. No core file is changed.
 *
 * The login branding and the Config section are always connected. The areas of the theme are
 * connected only while the theme is active.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme;

use OpenEMR\Modules\PahoLoginTheme\Area\BaseLook;
use OpenEMR\Modules\PahoLoginTheme\Area\DashboardTab;
use OpenEMR\Modules\PahoLoginTheme\Area\InnerScreens;
use OpenEMR\Modules\PahoLoginTheme\Area\InstitutionColors;
use OpenEMR\Modules\PahoLoginTheme\Area\MenuGroups;
use OpenEMR\Modules\PahoLoginTheme\Area\QuickActions;
use OpenEMR\Modules\PahoLoginTheme\Area\ResultFields;
use OpenEMR\Modules\PahoLoginTheme\Area\ShellArea;
use OpenEMR\Modules\PahoLoginTheme\Area\Sidebar;
use OpenEMR\Modules\PahoLoginTheme\Area\Tabs;
use OpenEMR\Modules\PahoLoginTheme\Area\ThemeArea;
use OpenEMR\Modules\PahoLoginTheme\Area\TopBar;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Login\LoginBranding;
use OpenEMR\Modules\PahoLoginTheme\Settings\SettingsSection;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use OpenEMR\Modules\PahoLoginTheme\Theme\ThemeStateReader;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class Bootstrap
{
    /**
     * Areas of the theme. Their stylesheets load in this order.
     *
     * @var list<class-string<ThemeArea>>
     */
    private const AREAS = [
        BaseLook::class,
        InstitutionColors::class,
        InnerScreens::class,
        ResultFields::class,
    ];

    /**
     * Parts of the new main screen, used all together or not at all. Their stylesheets load in this
     * order, after those of AREAS.
     *
     * @var list<class-string<ShellArea>>
     */
    private const SHELL_AREAS = [
        Sidebar::class,
        MenuGroups::class,
        TopBar::class,
        Tabs::class,
        QuickActions::class,
    ];

    public function __construct(private readonly EventDispatcherInterface $eventDispatcher)
    {
    }

    /**
     * Register the event listeners. Never throws: an area that fails to register is logged and the
     * others still work.
     */
    public function subscribeToEvents(): void
    {
        (new LoginBranding())->subscribe($this->eventDispatcher);
        (new SettingsSection())->subscribe($this->eventDispatcher);
        $state = ThemeStateReader::read();
        if (!$state->isDashboardActive()) {
            DashboardTab::subscribeOff($this->eventDispatcher);
        }
        if (!$state->isThemeActive()) {
            return;
        }
        foreach (self::AREAS as $area) {
            try {
                (new $area())->subscribe($this->eventDispatcher);
            } catch (\Throwable $e) {
                Guard::log($area, $e);
            }
        }
        try {
            $areas = [...self::SHELL_AREAS, ...($state->isDashboardActive() ? [DashboardTab::class] : [])];
            $this->subscribeShell(ShellTemplates::fromOpenEmr(), $areas);
        } catch (\Throwable $e) {
            Guard::log('Main screen', $e);
        }
    }

    /**
     * An area that fails to register leaves the user with the complete standard main screen.
     *
     * @param list<class-string<ShellArea>> $areas
     */
    private function subscribeShell(ShellTemplates $shell, array $areas): void
    {
        foreach ($areas as $area) {
            try {
                (new $area())->subscribe($this->eventDispatcher, $shell);
            } catch (\Throwable $e) {
                $shell->reject();
                Guard::log($area, $e);
            }
        }
        $shell->subscribe($this->eventDispatcher);
    }
}
