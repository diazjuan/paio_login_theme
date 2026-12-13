<?php

/**
 * Kinds of OpenEMR page, as far as the theme is concerned.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Theme;

enum Screen
{
    /** The page with the menu and the tabs. */
    case Main;

    /** A page shown inside a tab or a dialog. */
    case Inner;

    /** Login, second factor, patient portal and authorization pages. The theme leaves them alone. */
    case Outside;

    private const MAIN_SCRIPT = '/interface/main/tabs/main.php';

    private const OUTSIDE_PATHS = [
        '/interface/login/',
        '/interface/main/main_screen.php',
        '/portal/',
        '/oauth2/',
    ];

    /**
     * @param string $scriptName Web path of the running script, as in $_SERVER['SCRIPT_NAME'].
     * @param string $webRoot    OpenEMR web root, empty when installed at the top of the site.
     */
    public static function fromScriptName(string $scriptName, string $webRoot): self
    {
        $path = $webRoot !== '' && str_starts_with($scriptName, $webRoot . '/')
            ? substr($scriptName, strlen($webRoot))
            : $scriptName;
        if ($path === self::MAIN_SCRIPT) {
            return self::Main;
        }
        foreach (self::OUTSIDE_PATHS as $outside) {
            if (str_starts_with($path, $outside)) {
                return self::Outside;
            }
        }
        return self::Inner;
    }
}
