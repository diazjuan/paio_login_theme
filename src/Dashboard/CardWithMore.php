<?php

/**
 * A card that shows its list in parts. The first part comes from values().
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

interface CardWithMore extends DashboardCard
{
    /** Field of a request that asks for the next part. */
    public const FIELD = 'after_id';

    /**
     * Values of the next part, for the same template as values(). CardEndpoint has checked the session,
     * the token, POST and isAllowed().
     *
     * @param DashboardUser        $user   User of the session.
     * @param array<string, mixed> $fields Fields sent by the browser. Not checked yet.
     * @return array<string, mixed>
     * @throws RequestRefused 400 when the position is not valid.
     * @throws \Throwable     On any other error.
     */
    public function moreValues(DashboardUser $user, array $fields): array;
}
