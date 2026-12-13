<?php

/**
 * Appointments of one provider for today, as OpenEMR counts them.
 *
 * Today is the date of the PHP time zone, which OpenEMR sets from its own setting.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

final class TodaysAppointments
{
    /** Appointment status of OpenEMR: canceled, and canceled less than 24 hours before. */
    private const CANCELED = ['x', '%'];

    /**
     * Every appointment of the user for today, also repeating ones, in time order. Without canceled
     * ones and without entries that have no patient.
     *
     * @param DashboardUser $user User who is the provider of the appointments.
     * @return list<array<string, mixed>> Rows of fetchAppointments(): pc_startTime, pc_catid,
     *                                    pc_catname, pid, fname, mname, lname, DOB and others.
     */
    public static function of(DashboardUser $user): array
    {
        if (!function_exists('fetchAppointments')) {
            require_once $GLOBALS['srcdir'] . '/appointments.inc.php';
        }
        $today = date('Y-m-d');
        $rows = array_filter(
            fetchAppointments($today, $today, null, (string)$user->id),
            static fn(array $row): bool => !empty($row['pid']) && !in_array($row['pc_apptstatus'], self::CANCELED, true)
        );
        // sortAppointments() needs global variables that exist only when its file is loaded outside
        // a function.
        usort($rows, static fn(array $a, array $b): int => self::order($a) <=> self::order($b));
        return $rows;
    }

    /** @return string[] */
    private static function order(array $row): array
    {
        return [(string)$row['pc_startTime'], (string)$row['lname'], (string)$row['fname']];
    }
}
