<?php

/**
 * Changes the list of tabs that OpenEMR opens after login. No side effects.
 *
 * OpenEMR names the fields of an entry "option_id" and "title", or "id" and "label" for the entries it
 * adds itself. "notes" is the address below the web root, without a slash at the start.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

final class LandingTabs
{
    /** Tab name of the dashboard. */
    public const NAME = 'paio_dashboard';

    private const PASSWORD_PAGE = 'interface/main/pwd_expires_alert.php';
    private const CHART = '/summary/demographics.php';

    /**
     * Put the dashboard first. The list stays as it is when it starts with the page for an expired
     * password or holds a patient chart asked for at login.
     *
     * @param mixed[] $tabs    Entries of OpenEMR.
     * @param string  $address Address of the dashboard below the web root, without a slash at the start.
     * @param string  $title   Translated title. Not escaped.
     * @return mixed[]
     */
    public static function withDashboard(array $tabs, string $address, string $title): array
    {
        $others = self::withoutDashboard($tabs);
        $addresses = array_map(static fn(mixed $tab): string => is_array($tab) ? (string)($tab['notes'] ?? '') : '', $others);
        if (str_starts_with($addresses[0] ?? '', self::PASSWORD_PAGE)) {
            return $others;
        }
        foreach ($addresses as $other) {
            if (str_contains($other, self::CHART)) {
                return $others;
            }
        }
        return [['notes' => $address, 'option_id' => self::NAME, 'title' => $title], ...$others];
    }

    /**
     * @param mixed[] $tabs Entries of OpenEMR.
     * @return mixed[]
     */
    public static function withoutDashboard(array $tabs): array
    {
        return array_values(array_filter(
            $tabs,
            static fn(mixed $tab): bool => !is_array($tab) || ($tab['option_id'] ?? null) !== self::NAME
        ));
    }
}
