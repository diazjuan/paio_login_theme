<?php

/**
 * A card that also changes data, for example to mark a task as done.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

interface CardWithActions extends DashboardCard
{
    /**
     * Make one change. CardEndpoint has checked the session, the token, POST and isAllowed(). The
     * card checks that the item belongs to the user.
     *
     * @param DashboardUser $user   User of the session.
     * @param string        $action Name sent by the browser. Not checked yet.
     * @param int           $item   Number of the item, above 0. Not checked yet.
     * @throws RequestRefused When the action is unknown or the item is not of this user.
     * @throws \Throwable     When the change could not be saved.
     */
    public function act(DashboardUser $user, string $action, int $item): void;
}
