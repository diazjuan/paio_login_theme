<?php

/**
 * Collects from OpenEMR the values that ThemeState needs.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Theme;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

final class ThemeStateReader
{
    public const THEME_SETTING = 'paio_theme_enabled';
    public const DASHBOARD_SETTING = 'paio_dashboard_enabled';

    /** Emergency switch: creating this file in the module folder turns the theme off. */
    public const OFF_FILE = 'theme.off';

    /**
     * Read the state for the current request. interface/globals.php must have run.
     *
     * @return ThemeState Inactive when the OpenEMR version cannot be read.
     */
    public static function read(): ThemeState
    {
        $version = implode('.', [
            $GLOBALS['v_major'] ?? '',
            $GLOBALS['v_minor'] ?? '',
            $GLOBALS['v_patch'] ?? '',
        ]);
        return new ThemeState(
            self::setting(self::THEME_SETTING),
            self::setting(self::DASHBOARD_SETTING),
            $version,
            is_file(ModuleInfo::directory() . '/' . self::OFF_FILE)
        );
    }

    private static function setting(string $name): ?string
    {
        return isset($GLOBALS[$name]) ? (string)$GLOBALS[$name] : null;
    }
}
