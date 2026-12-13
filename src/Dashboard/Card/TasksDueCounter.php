<?php

/**
 * Number of open reminders of the logged-in user that are due today or overdue. Every user has it.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard\Card;

use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ScreenLink;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\UserTasks;

final class TasksDueCounter extends Counter
{
    public function id(): string
    {
        return 'tasks-due';
    }

    public function title(): string
    {
        return 'Tasks Due';
    }

    public function icon(): string
    {
        return 'fa-circle-check';
    }

    /** The message center, where js/dashboard-counters.js opens the part for reminders. None without patients/notes. */
    public function link(): ?ScreenLink
    {
        return (new TasksCard())->link();
    }

    public function isAllowed(): bool
    {
        return true;
    }

    protected function numberFor(DashboardUser $user): int
    {
        return UserTasks::remindersDueCount($user);
    }
}
