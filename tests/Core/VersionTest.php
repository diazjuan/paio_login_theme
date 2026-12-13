<?php

/**
 * version.php and manifest.json carry the same version.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

require_once dirname(__DIR__) . '/bootstrap.php';

$manifest = json_decode((string)file_get_contents(ModuleInfo::directory() . '/manifest.json'), true);
check(ModuleInfo::version() === ($manifest['version'] ?? null), 'version.php and manifest.json match: ' . ModuleInfo::version());
