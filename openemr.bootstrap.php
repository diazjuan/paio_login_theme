<?php

/**
 * Bootstrap loader for the PAHO OPS Login Theme custom module.
 *
 * Uses the official OpenEMR module event system; no core files are modified,
 * so the module is update-safe. Loaded automatically by the OpenEMR module
 * loader, which injects $classLoader and $eventDispatcher.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme;

use OpenEMR\Core\ModulesClassLoader;

/**
 * @global ModulesClassLoader $classLoader
 */
$classLoader->registerNamespaceIfNotExists(
    'OpenEMR\\Modules\\PahoLoginTheme\\',
    __DIR__ . DIRECTORY_SEPARATOR . 'src'
);

/**
 * @global \Symfony\Component\EventDispatcher\EventDispatcher $eventDispatcher
 */
$bootstrap = new Bootstrap($eventDispatcher);
$bootstrap->subscribeToEvents();
