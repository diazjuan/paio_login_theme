<?php

/**
 * The file chosen as logo cannot be used. The message is an English source text for the user.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Institution;

final class LogoRefused extends \InvalidArgumentException
{
    public const TOO_LARGE = 'The file is larger than 300 KB.';
    public const NOT_AN_IMAGE = 'The file is not an SVG, PNG, JPG or WebP image.';
}
