<?php

/**
 * An OpenEMR screen that a card opens in a tab of the main screen.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

final class ScreenLink
{
    /**
     * @param string $path Address below the web root, starting with a slash.
     * @param string $tab  Tab name, the same as the "target" of the menu entry of that screen.
     */
    public function __construct(public readonly string $path, public readonly string $tab)
    {
    }
}
