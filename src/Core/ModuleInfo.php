<?php

/**
 * Where the module is installed and which version it has.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Core;

final class ModuleInfo
{
    /** Start of every line the module writes to the PHP error log. */
    public const LOG_PREFIX = '[PAIO Theme] ';

    /** @return string Absolute path of the module folder, without a final slash. */
    public static function directory(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * @return string Web path of the module folder, without a final slash. The folder name is read
     *                from disk because a site may install the module under another name.
     */
    public static function webPath(): string
    {
        return (string)($GLOBALS['webroot'] ?? '')
            . '/interface/modules/custom_modules/' . basename(self::directory());
    }

    /** @return string Version from version.php, for example "1.0.0". */
    public static function version(): string
    {
        $v_major = $v_minor = $v_patch = '0';
        // Plain include: the file only assigns the three variables and may be read more than once.
        include self::directory() . '/version.php';
        return $v_major . '.' . $v_minor . '.' . $v_patch;
    }
}
