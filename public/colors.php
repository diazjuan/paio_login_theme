<?php

/**
 * Stylesheet with the colors of the institution.
 *
 * The two colors come in the address (?colors=RRGGBB-RRGGBB), so this file needs no session and no
 * database and also works on the login page. Nothing of the request is printed: the answer holds only
 * color values that Palette calculated.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

use OpenEMR\Modules\PahoLoginTheme\Institution\Palette;

require_once dirname(__DIR__) . '/src/Institution/Palette.php';

$colors = is_string($_GET['colors'] ?? null) ? explode('-', $_GET['colors'], 2) : [];
header('Content-Type: text/css; charset=utf-8');
header('X-Content-Type-Options: nosniff');
// One year, in seconds. Another color gives another address.
header('Cache-Control: public, max-age=31536000, immutable');
echo Palette::fromColors($colors[0] ?? null, $colors[1] ?? null)?->css() ?? '';
