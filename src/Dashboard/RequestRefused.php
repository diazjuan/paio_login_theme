<?php

/**
 * A request of the browser that the dashboard does not answer.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

final class RequestRefused extends \RuntimeException
{
    /**
     * @param int    $status HTTP status, for example 403.
     * @param string $reason For the log of the developer. No patient data.
     */
    public function __construct(public readonly int $status, string $reason)
    {
        parent::__construct($reason);
    }
}
