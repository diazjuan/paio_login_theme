<?php

/**
 * Logo and colors of the institution that uses this OpenEMR, as set in Administration > Config.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Institution;

use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Theme\ScreenAssets;

final class Institution
{
    public const MENU_COLOR_SETTING = 'paio_menu_color';
    public const ACCENT_COLOR_SETTING = 'paio_accent_color';

    /**
     * Address of the stylesheet with the colors, to load after the ones of the module.
     *
     * The colors are in the address, so browsers keep the file until a color changes.
     *
     * @return string|null Null while the institution uses the colors that ship with the theme.
     */
    public static function colorsUrl(): ?string
    {
        $palette = Palette::fromColors(self::setting(self::MENU_COLOR_SETTING), self::setting(self::ACCENT_COLOR_SETTING));
        return $palette === null ? null : ScreenAssets::url('colors.php') . '&colors=' . $palette->key();
    }

    /** @return string|null Address for an img element. Null without a logo, and when it cannot be read, which is logged. */
    public static function logo(): ?string
    {
        try {
            return Logo::ofSite()->dataAddress();
        } catch (\Throwable $e) {
            Guard::log('Institution logo', $e);
            return null;
        }
    }

    private static function setting(string $name): ?string
    {
        return isset($GLOBALS[$name]) ? (string)$GLOBALS[$name] : null;
    }
}
