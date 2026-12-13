<?php

/**
 * Number of appointments of the logged-in user for today. Same source, permission and screen as the card
 * with the list.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard\Card;

use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ScreenLink;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\TodaysAppointments;

final class AppointmentsCounter extends Counter
{
    public function id(): string
    {
        return 'appointments-today';
    }

    public function title(): string
    {
        return 'Appointments Today';
    }

    public function icon(): string
    {
        return 'fa-user-group';
    }

    public function link(): ScreenLink
    {
        return (new AppointmentsCard())->link();
    }

    public function isAllowed(): bool
    {
        return (new AppointmentsCard())->isAllowed();
    }

    protected function numberFor(DashboardUser $user): int
    {
        return count(TodaysAppointments::of($user));
    }
}
