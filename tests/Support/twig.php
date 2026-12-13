<?php

/**
 * Loads the Twig library of the OpenEMR installation that holds the module.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

$vendor = dirname(ModuleInfo::directory(), 4) . '/vendor';
check(is_dir($vendor . '/twig/twig/src'), 'the Twig library of OpenEMR is available');
require_once $vendor . '/symfony/deprecation-contracts/function.php';
spl_autoload_register(static function (string $class) use ($vendor): void {
    $file = $vendor . '/twig/twig/src/' . str_replace('\\', '/', substr($class, 5)) . '.php';
    if (str_starts_with($class, 'Twig\\') && is_file($file)) {
        require_once $file;
    }
});
