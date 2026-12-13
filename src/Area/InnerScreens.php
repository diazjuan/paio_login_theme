<?php

/**
 * Colours of the screens inside tabs and dialogs.
 *
 * The styles are made for the light OpenEMR themes. With any other theme chosen in Config or by
 * the user (dark, solar, manila and so on) they are not loaded: light backgrounds under the light
 * text of those themes would make clinical text unreadable.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Modules\PahoLoginTheme\Theme\Screen;
use OpenEMR\Modules\PahoLoginTheme\Theme\ScreenAssets;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class InnerScreens implements ThemeArea
{
    public function subscribe(EventDispatcherInterface $dispatcher): void
    {
        // OpenEMR sets this address, with the choice of the user applied, before it loads modules.
        if (self::isLightTheme((string)($GLOBALS['css_header'] ?? ''))) {
            ScreenAssets::addStyles($dispatcher, 'Inner screens', Screen::Inner, ['css/screens.css']);
        }
    }

    /**
     * @param string $stylesheet Address of the OpenEMR theme, for example
     *                           "/public/themes/style_light.css?v=83". Empty gives false.
     * @return bool True for style_light.css and its compact and right-to-left versions.
     */
    public static function isLightTheme(string $stylesheet): bool
    {
        $path = explode('?', $stylesheet, 2)[0];
        return preg_match('~(^|/)(rtl_)?(compact_)?style_light\.css$~', $path) === 1;
    }
}
