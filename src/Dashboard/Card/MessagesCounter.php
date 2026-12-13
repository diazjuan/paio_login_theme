<?php

/**
 * Number of active messages of the logged-in user. It needs the permission patients/notes.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard\Card;

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ScreenLink;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\UserTasks;

final class MessagesCounter extends Counter
{
    public function id(): string
    {
        return 'messages';
    }

    public function title(): string
    {
        return 'Messages';
    }

    public function icon(): string
    {
        return 'fa-envelope';
    }

    /** The message center. */
    public function link(): ?ScreenLink
    {
        return (new TasksCard())->link();
    }

    public function isAllowed(): bool
    {
        return (bool)AclMain::aclCheckCore('patients', 'notes');
    }

    protected function numberFor(DashboardUser $user): int
    {
        return UserTasks::activeMessagesCount($user);
    }
}
