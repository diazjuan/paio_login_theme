<?php

/**
 * "PAIO Theme" section in Administration > Config.
 *
 * Present with the theme on or off, so an administrator can switch it on again.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Settings;

use OpenEMR\Events\Globals\GlobalsInitializedEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Institution\Institution;
use OpenEMR\Modules\PahoLoginTheme\Institution\Palette;
use OpenEMR\Modules\PahoLoginTheme\Theme\ThemeStateReader;
use OpenEMR\Services\Globals\GlobalSetting;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class SettingsSection
{
    /** The row that shows the logo. The logo is a file, so OpenEMR stores an empty value under this name. */
    private const LOGO_ROW = 'paio_institution_logo_row';

    /**
     * @param EventDispatcherInterface $dispatcher OpenEMR dispatcher.
     */
    public function subscribe(EventDispatcherInterface $dispatcher): void
    {
        $dispatcher->addListener(
            GlobalsInitializedEvent::EVENT_HANDLE,
            Guard::listener('Config section', $this->addSection(...))
        );
    }

    private function addSection(GlobalsInitializedEvent $event): void
    {
        $translator = Translator::fromOpenEmr();
        $title = $translator->translate('PAIO Theme');
        $settings = [
            ThemeStateReader::THEME_SETTING => self::onByDefault(
                $translator->translate('Use the PAIO theme'),
                $translator->translate('Shows OpenEMR with the PAIO colors and layout. When off, OpenEMR keeps its standard look and the login screen keeps the OPS branding. Log in again to see the change.')
            ),
            ThemeStateReader::DASHBOARD_SETTING => self::onByDefault(
                $translator->translate('Open the Clinical Dashboard first'),
                $translator->translate('Shows the Clinical Dashboard as the first tab after login and in the menu. It needs the PAIO theme. When off, OpenEMR opens its own tabs. Log in again to see the change.')
            ),
            self::LOGO_ROW => self::logoRow($translator->translate('Institution logo')),
            Institution::MENU_COLOR_SETTING => new GlobalSetting(
                $translator->translate('Menu color'),
                GlobalSetting::DATA_TYPE_COLOR_CODE,
                Palette::DEFAULT_MENU,
                $translator->translate('Background of the menu and of the top of the login screen. The text on it is white or black, whichever can be read better. Log in again to see the change.')
            ),
            Institution::ACCENT_COLOR_SETTING => new GlobalSetting(
                $translator->translate('Button and highlight color'),
                GlobalSetting::DATA_TYPE_COLOR_CODE,
                Palette::DEFAULT_ACCENT,
                $translator->translate('Buttons, links and the active menu entry. A light color is shown darker where white text lies on it. Log in again to see the change.')
            ),
        ];

        $service = $event->getGlobalsService();
        $service->createSection($title);
        foreach ($settings as $name => $setting) {
            $service->appendToSection($title, $name, $setting);
        }
    }

    private static function logoRow(string $label): GlobalSetting
    {
        $setting = new GlobalSetting($label, GlobalSetting::DATA_TYPE_HTML_DISPLAY_SECTION, '', '');
        $setting->addFieldOption(GlobalSetting::DATA_TYPE_OPTION_RENDER_CALLBACK, LogoRow::render(...));
        return $setting;
    }

    /** A checkbox that Config shows ticked while the setting has no stored row. */
    private static function onByDefault(string $label, string $help): GlobalSetting
    {
        return new GlobalSetting($label, GlobalSetting::DATA_TYPE_BOOL, '1', $help);
    }
}
