<?php

/**
 * Card of the appointments of today: which ones, in which order, and how they are shown.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace {
    /** @var array<int, mixed[]> Arguments of each call. */
    $fetchCalls = [];
    /** @var array<array<string, mixed>> Result of fetchAppointments(). */
    $fetched = [];

    function fetchAppointments(...$arguments): array
    {
        $GLOBALS['fetchCalls'][] = $arguments;
        return $GLOBALS['fetched'];
    }

    function oeFormatShortDate($date)
    {
        return 'date ' . $date;
    }

    function oeFormatTime($time)
    {
        return substr($time, 0, 5);
    }

    function xl_appt_category($name)
    {
        return $name;
    }

    function getPatientAgeDisplay($birthDate)
    {
        return $birthDate === '2026-07-01' ? '5 mes' : '45';
    }
}

namespace OpenEMR\Common\Layouts {
    class LayoutsUtils
    {
        public static function getListItemTitle($list, $option)
        {
            return ['Female' => 'Femenino', 'Male' => 'Masculino'][$option] ?? $option;
        }
    }
}

namespace OpenEMR\Modules\PahoLoginTheme\Tests {

    use OpenEMR\Common\Acl\AclMain;
    use OpenEMR\Common\Database\QueryUtils;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\AppointmentsCard;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\View;
    use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;

    require_once dirname(__DIR__) . '/bootstrap.php';
    require_once dirname(__DIR__) . '/Support/dashboard-stubs.php';
    require_once dirname(__DIR__) . '/Support/twig.php';

    /** @return array<string, mixed> Row as fetchAppointments() gives it. */
    function appointment(int $pid, string $time, array $changes = []): array
    {
        return [
            'pid' => $pid, 'pc_startTime' => $time, 'pc_apptstatus' => '-', 'pc_catid' => '5', 'pc_catname' => 'Office Visit',
            'fname' => 'Ana', 'mname' => '', 'lname' => 'Prueba', 'DOB' => '1981-01-01', ...$changes,
        ];
    }

    $card = new AppointmentsCard();
    check(!$card->isAllowed(), 'no card without patients/appt');
    AclMain::$granted = ['patients/appt'];
    check($card->isAllowed(), 'card with patients/appt');
    $GLOBALS['disable_calendar'] = '1';
    check(!$card->isAllowed(), 'no card when the calendar is off');
    $GLOBALS['disable_calendar'] = '';

    QueryUtils::$answer = static fn(string $query, array $binds): array => str_contains($query, 'patient_data')
        ? array_map(static fn(int $pid): array => ['pid' => $pid, 'sex' => $pid === 3 ? '' : 'Female'], $binds)
        : [['pc_catid' => 5, 'pc_catcolor' => '#ffecb4'], ['pc_catid' => 6, 'pc_catcolor' => 'red;x']];
    $user = new DashboardUser(7, 'doctor');
    $today = date('Y-m-d');

    $GLOBALS['fetched'] = [
        appointment(1, '14:00:00'),
        appointment(2, '08:00:00', ['fname' => '<b>Beto</b>', 'lname' => "O'Neil", 'DOB' => '2026-07-01']),
        appointment(3, '09:00:00', ['pc_catid' => '6', 'DOB' => '0000-00-00']),
        appointment(4, '10:00:00', ['pc_apptstatus' => 'x']),
        appointment(5, '11:00:00', ['pc_apptstatus' => '%']),
        appointment(6, '12:00:00', ['pc_apptstatus' => '?']),
        appointment(0, '08:00:00'),
    ];
    $values = $card->values($user);
    check($GLOBALS['fetchCalls'] === [[$today, $today, null, '7']], 'only today and only the user as provider are asked for');
    check(array_column($values['rows'], 'pid') === [2, 3, 6, 1] && $values['total'] === 4, 'in time order, without canceled ones and entries without patient');
    check(array_column($values['rows'], 'color') === ['#ffecb4', '', '#ffecb4', '#ffecb4'], 'only a valid color is used');

    $html = (new View(Translator::fromOpenEmr()))->render($card->template(), $values);
    check(str_contains($html, '&lt;b&gt;Beto&lt;/b&gt; O&#039;Neil') && !str_contains($html, '<b>'), 'names are escaped');
    check(str_contains($html, 'Office Visit • 5 mes • Femenino') && str_contains($html, 'Office Visit • 45 años • Femenino'), 'category, age and sex');
    check(str_contains($html, '<span class="paio-row-details">Office Visit</span>'), 'unknown age and sex are left out');
    check(str_contains($html, 'date ' . $today) && str_contains($html, '>08:00<') && !str_contains($html, 'paio-card-more'), 'date and time use the OpenEMR functions');

    $GLOBALS['fetched'] = array_map(static fn(int $i): array => appointment($i, sprintf('%02d:00:00', $i % 24)), range(1, 23));
    $values = $card->values($user);
    $html = (new View(Translator::fromOpenEmr()))->render($card->template(), $values);
    check(substr_count($html, 'data-patient=') === 20 && str_contains($html, 'Se muestran las primeras 20 de 23 citas'), 'at most 20 rows, with the total');

    foreach ([[0, 'doctor'], [7, '']] as [$id, $name]) {
        $isRefused = false;
        try {
            new DashboardUser($id, $name);
        } catch (\InvalidArgumentException) {
            $isRefused = true;
        }
        check($isRefused, "no user without number or name ($id, '$name')");
    }
}
