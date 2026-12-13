<?php

/**
 * Colours shared by every screen: the CSS variables, primary buttons and the navigation bar.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Modules\PahoLoginTheme\Theme\Screen;
use OpenEMR\Modules\PahoLoginTheme\Theme\ScreenAssets;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class BaseLook implements ThemeArea
{
    public function subscribe(EventDispatcherInterface $dispatcher): void
    {
        $shared = ['css/variables.css', 'css/buttons.css'];
        ScreenAssets::addStyles($dispatcher, 'Base look main', Screen::Main, [...$shared, 'css/navbar.css']);
        ScreenAssets::addStyles($dispatcher, 'Base look inner', Screen::Inner, $shared);
    }
}
