<?php

/**
 * A number at the top of the dashboard. Its frame shows a dash when numberFor() fails.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard\Card;

use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardZone;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardCard;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;

abstract class Counter implements DashboardCard
{
    /**
     * @param DashboardUser $user User of the session.
     * @return int 0 or more.
     * @throws \Throwable When the number is not known. Never return 0 in that case: the user would
     *                    think that nothing waits.
     */
    abstract protected function numberFor(DashboardUser $user): int;

    final public function zone(): CardZone
    {
        return CardZone::Counters;
    }

    final public function template(): string
    {
        return 'counter.html.twig';
    }

    /** @return array{number: int} */
    final public function values(DashboardUser $user): array
    {
        return ['number' => $this->numberFor($user)];
    }
}
