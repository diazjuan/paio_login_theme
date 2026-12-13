<?php

/**
 * The user whose data the dashboard shows. It comes only from the session, never from the request.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

use OpenEMR\Common\Session\SessionWrapperFactory;

final class DashboardUser
{
    /**
     * @param int    $id   Number in the table users.
     * @param string $name Login name.
     * @throws \InvalidArgumentException When one is empty. OpenEMR functions read an empty user as
     *                                   "all users", so such an object must not exist.
     */
    public function __construct(public readonly int $id, public readonly string $name)
    {
        if ($id <= 0 || $name === '') {
            throw new \InvalidArgumentException('the session has no user');
        }
    }

    /** @throws \InvalidArgumentException When nobody is logged in. */
    public static function fromSession(): self
    {
        $session = SessionWrapperFactory::getInstance()->getActiveSession();
        return new self((int)$session->get('authUserID'), (string)$session->get('authUser'));
    }
}
