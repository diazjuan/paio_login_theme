<?php

/**
 * Appointments of the logged-in user for today: time, patient, category, age and sex. A row opens the
 * patient chart.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard\Card;

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Database\QueryUtils;
use OpenEMR\Common\Layouts\LayoutsUtils;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardZone;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardCard;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ScreenLink;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\TodaysAppointments;

final class AppointmentsCard implements DashboardCard
{
    private const MAX_ROWS = 20;

    public function id(): string
    {
        return 'appointments';
    }

    public function zone(): CardZone
    {
        return CardZone::Panels;
    }

    public function title(): string
    {
        return 'Appointments Today';
    }

    public function icon(): string
    {
        return 'fa-calendar-days';
    }

    public function link(): ScreenLink
    {
        return new ScreenLink('/interface/main/main_info.php', 'cal');
    }

    /** Same conditions as the Calendar entry of the OpenEMR menu. */
    public function isAllowed(): bool
    {
        return empty($GLOBALS['disable_calendar']) && (bool)AclMain::aclCheckCore('patients', 'appt');
    }

    public function template(): string
    {
        return 'appointments.html.twig';
    }

    /** @return array{date: string, total: int, rows: list<array<string, int|string>>} */
    public function values(DashboardUser $user): array
    {
        $all = TodaysAppointments::of($user);
        $shown = array_slice($all, 0, self::MAX_ROWS);
        $sexes = self::sexes(array_column($shown, 'pid'));
        $colors = self::categoryColors(array_column($shown, 'pc_catid'));
        return [
            'date' => (string)oeFormatShortDate(date('Y-m-d')),
            'total' => count($all),
            'rows' => array_map(static fn(array $row): array => [
                'pid' => (int)$row['pid'],
                'time' => oeFormatTime($row['pc_startTime']),
                'name' => self::fullName($row),
                'category' => (string)xl_appt_category((string)$row['pc_catname']),
                'color' => $colors[(int)$row['pc_catid']] ?? '',
                'age' => self::age((string)$row['DOB']),
                'sex' => $sexes[(int)$row['pid']] ?? '',
            ], $shown),
        ];
    }

    /** @param array<string, mixed> $row */
    private static function fullName(array $row): string
    {
        $parts = array_map(static fn(string $field): string => trim((string)$row[$field]), ['fname', 'mname', 'lname']);
        return implode(' ', array_filter($parts, static fn(string $part): bool => $part !== ''));
    }

    /** Age as the OpenEMR settings show it, empty for an unknown date of birth. */
    private static function age(string $birthDate): string
    {
        return $birthDate === '' || str_starts_with($birthDate, '0000') ? '' : (string)getPatientAgeDisplay($birthDate);
    }

    /**
     * @param array<int|string> $pids
     * @return array<int, string> Patient number => translated title of the OpenEMR list "sex".
     */
    private static function sexes(array $pids): array
    {
        $titles = [];
        $sexes = [];
        foreach (self::rowsOf('SELECT pid, sex FROM patient_data WHERE pid IN ', $pids) as $row) {
            $sex = (string)$row['sex'];
            $titles[$sex] ??= $sex === '' ? '' : (string)LayoutsUtils::getListItemTitle('sex', $sex);
            $sexes[(int)$row['pid']] = $titles[$sex];
        }
        return $sexes;
    }

    /**
     * @param array<int|string> $categories
     * @return array<int, string> Category number => its color in the calendar, only valid "#rrggbb".
     */
    private static function categoryColors(array $categories): array
    {
        $rows = self::rowsOf('SELECT pc_catid, pc_catcolor FROM openemr_postcalendar_categories WHERE pc_catid IN ', $categories);
        $colors = array_column($rows, 'pc_catcolor', 'pc_catid');
        return array_filter($colors, static fn(mixed $color): bool => preg_match('/^#[0-9a-f]{6}$/iD', (string)$color) === 1);
    }

    /**
     * @param string            $query   Ends with "IN ".
     * @param array<int|string> $numbers Values for the list.
     * @return array<array<string, mixed>>
     */
    private static function rowsOf(string $query, array $numbers): array
    {
        $numbers = array_values(array_unique(array_map(intval(...), $numbers)));
        if ($numbers === []) {
            return [];
        }
        return QueryUtils::fetchRecords($query . '(' . implode(',', array_fill(0, count($numbers), '?')) . ')', $numbers);
    }
}
