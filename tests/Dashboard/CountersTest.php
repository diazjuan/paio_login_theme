<?php

/**
 * Counters of the dashboard and the list of results to review: source, permission, errors and markup.
 * The browser tests compare the numbers with the database.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace {
    /** @var array<array<string, mixed>> Result of fetchAppointments(). */
    $fetched = [];
    /** @var mixed[] Arguments of the last call of the two count functions. */
    $asked = [];

    function fetchAppointments(...$arguments): array
    {
        return $GLOBALS['fetched'];
    }

    function oeFormatShortDate($date)
    {
        return 'date ' . $date;
    }

    /** Declared with these names so that UserTasks does not load the OpenEMR files. */
    function RemindersArray(): array
    {
        return [];
    }

    function GetDueReminderCount(...$arguments)
    {
        $GLOBALS['asked'] = $arguments;
        return '6';
    }

    function getPnotesByUser(...$arguments)
    {
        $GLOBALS['asked'] = $arguments;
        return 3;
    }

    function checkPortalAuthUser($user)
    {
        return false;
    }
}

namespace OpenEMR\Modules\PahoLoginTheme\Tests {

    use OpenEMR\Common\Acl\AclMain;
    use OpenEMR\Common\Database\QueryUtils;
    use OpenEMR\Common\Session\SessionWrapperFactory;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\AppointmentsCard;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\ResultsCard;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardEndpoint;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\Cards;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardZone;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardCard;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardPage;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\View;
    use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;

    require_once dirname(__DIR__) . '/bootstrap.php';
    require_once dirname(__DIR__) . '/Support/dashboard-stubs.php';
    require_once dirname(__DIR__) . '/Support/twig.php';

    const APPOINTMENTS = 'appointments-today';
    const TASKS = 'tasks-due';
    const RESULTS = 'results-to-review';
    const MESSAGES = 'messages';

    /** @return string[] Counters of the user, in page order. */
    function counters(): array
    {
        $cards = array_filter(Cards::all()->allowed(), static fn(DashboardCard $card): bool => $card->zone() === CardZone::Counters);
        return array_values(array_map(static fn(DashboardCard $card): string => $card->id(), $cards));
    }

    $GLOBALS['webroot'] = '/openemr';
    SessionWrapperFactory::$values = ['authUserID' => '7', 'authUser' => 'doctor'];
    $view = new View(Translator::fromOpenEmr());
    $endpoint = new CardEndpoint(Cards::ofAllPages(), $view, static fn(string $token): bool => true, DashboardUser::fromSession(...));
    $ask = static fn(string $card): array => $endpoint->answer('POST', ['card' => $card, 'csrf_token_form' => 'x']);

    $everything = ['patients/appt', 'patients/lab', 'patients/sign', 'patients/notes'];
    $needs = [APPOINTMENTS => ['patients/appt'], RESULTS => ['patients/lab', 'patients/sign'], MESSAGES => ['patients/notes']];
    AclMain::$granted = $everything;
    check(counters() === [APPOINTMENTS, TASKS, RESULTS, MESSAGES], 'four counters in the order of the design');
    foreach ($needs as $id => $permissions) {
        foreach ($permissions as $permission) {
            AclMain::$granted = array_values(array_diff($everything, [$permission]));
            check(!in_array($id, counters(), true) && count(counters()) === 3 && $ask($id)[0] === 403, "without $permission: no counter $id, and 403");
        }
    }
    AclMain::$granted = ['patients/lab'];
    check($ask('results')[0] === 403 && Cards::results()->allowed() === [], 'the list of results asks for both permissions too');
    AclMain::$granted = [];
    check(counters() === [TASKS], 'reminders need a login only');
    AclMain::$granted = $everything;

    $calls = [];
    $reports = [];
    QueryUtils::$answer = static function (string $query, array $binds) use (&$calls, &$reports): array {
        $calls[] = [$query, $binds];
        return str_contains($query, 'COUNT(*)') ? [['total' => '26']] : $reports;
    };
    $number = static fn(string $id): string => trim($ask($id)[1]['html'] ?? 'error');
    $GLOBALS['fetched'] = array_map(static fn(int $i): array => [
        'pid' => $i, 'pc_startTime' => '08:00:00', 'pc_apptstatus' => $i === 3 ? 'x' : '-', 'pc_catid' => '5', 'pc_catname' => 'Visit',
        'fname' => 'Ana', 'mname' => '', 'lname' => 'Prueba', 'DOB' => '1981-01-01',
    ], range(1, 30));
    check($number(APPOINTMENTS) === '29', 'appointments: all of them, not only the 20 of the card, without the canceled one');
    check($number(TASKS) === '6' && $GLOBALS['asked'][0] === 0 && $GLOBALS['asked'][2] === 7, 'tasks: due until today, for the user of the session');
    check($number(MESSAGES) === '3' && array_slice($GLOBALS['asked'], 0, 4) === ['1', 'no', 'doctor', true], 'messages: active ones of the user only');
    $calls = [];
    check($number(RESULTS) === '26' && $calls[0][1] === [7], 'results: for the user of the session');
    check(str_contains($calls[0][0], 'po.provider_id = ?') && str_contains($calls[0][0], "pr.review_status <> 'reviewed'"), 'results: of own orders, not reviewed');

    foreach (['an error' => static fn() => throw new \RuntimeException('Ana'), 'no row' => static fn(): array => []] as $case => $answer) {
        QueryUtils::$answer = $answer;
        $log = captureLog(static function () use ($ask): void {
            check($ask(RESULTS) === [500, ['error' => 500]], 'a count that is not known gives 500, never a number');
        });
        check(!str_contains($log, 'Ana'), "$case: logged without its message");
    }

    $arrived = '0';
    QueryUtils::$answer = static function (string $query, array $binds) use (&$calls, &$reports, &$arrived): array {
        $calls[] = [$query, $binds];
        return match (true) {
            str_contains($query, 'MAX(') => [['highest' => '90']],
            str_contains($query, 'AS below') => [['below' => '24', 'arrived' => $arrived]],
            default => $reports,
        };
    };
    $report = ['id' => '80', 'sort_date' => '9999-12-31 23:59:59', 'pid' => '5', 'fname' => '<b>Ana</b>', 'mname' => null, 'lname' => "O'Neil", 'DOB' => '1981-01-01', 'procedure_name' => 'Glucose <i>', 'date_report' => '2026-12-01 08:00:00'];
    $reports = [$report, [...$report, 'id' => '7', 'sort_date' => '2026-12-01 08:00:00', 'pid' => null, 'fname' => null, 'lname' => null, 'DOB' => null, 'procedure_name' => null, 'date_report' => null]];
    $calls = [];
    $html = $ask('results')[1]['html'];
    check(str_contains($html, '&lt;b&gt;Ana&lt;/b&gt; O&#039;Neil') && str_contains($html, 'Glucose &lt;i&gt; • Fecha de nacimiento date 1981-01-01') && !preg_match('/<[bi]>/', $html), 'list: values are escaped');
    check(str_contains($html, 'data-path="/interface/orders/orders_results.php?review=1&amp;set_pid=5" data-tab="pat"'), 'list: a row opens the review screen for its patient');
    check(substr_count($html, '<button type="button" data-path') === 1 && str_contains($html, 'La ficha del paciente no existe') && str_contains($html, '>Sin fecha<'), 'list: without a patient record there is nothing to open');
    check(str_contains($html, 'Se muestran 2 de 26') && str_contains($html, 'Mostrar más') && !str_contains($html, 'Llegaron'), 'list: with the total and the button');
    check(str_contains($html, 'data-after_date="2026-12-01 08:00:00" data-after_id="7" data-since="90" data-shown="2"'), 'list: the button has the position of the last row');
    check(str_ends_with($calls[1][0], 'ORDER BY sort_date DESC, id DESC LIMIT 20') && $calls[1][1] === [7], 'list: newest first, at most 20 rows, of the user of the session');

    $position = ['after_date' => '2026-12-01 08:00:00', 'after_id' => '7', 'since' => '90', 'shown' => '20'];
    $more = static fn(array $changes): array => $endpoint->answer('POST', ['card' => 'results', 'csrf_token_form' => 'x', ...$position, ...$changes]);
    $calls = [];
    $arrived = '1';
    [$status, $answer] = $more(['limit' => '500', 'user_id' => '1']);
    check($status === 200 && count($calls) === 2 && $calls[0][1] === [7, '2026-12-01 08:00:00', '2026-12-01 08:00:00', 7] && str_ends_with($calls[0][0], 'LIMIT 20'), 'next part: below the position, at most 20 rows, of the user of the session');
    check(str_contains($answer['html'], 'Se muestran 22 de 46') && str_contains($answer['html'], 'data-since="90" data-shown="22"') && str_contains($answer['html'], 'Llegaron resultados nuevos'), 'next part: goes on counting, and announces new results');
    foreach ([['after_date' => '2026-13-01 00:00:00'], ['after_date' => "2026-12-01 08:00:00\n"], ['after_date' => ['x']], ['after_id' => '0'], ['after_id' => '7x'], ['since' => ''], ['shown' => '-1']] as $wrong) {
        $calls = [];
        check($more($wrong)[0] === 400 && $calls === [], 'next part: wrong position ' . json_encode($wrong));
    }
    AclMain::$granted = ['patients/lab'];
    check($more([])[0] === 403, 'next part: asks for the permissions');
    AclMain::$granted = $everything;
    $reports = [];
    check(str_contains($ask('results')[1]['html'], 'No tiene resultados por revisar'), 'list: the empty list says so');

    $html = (new DashboardPage(Cards::all(), $view))->render('', 't', 'ltr');
    check(substr_count($html, 'class="paio-counter paio-counter-') === 4 && !str_contains($html, 'data-card="results"'), 'the dashboard has the counters and not the list');
    check(str_contains($html, 'data-path="/interface/modules/custom_modules/paio_login_theme/public/results.php" data-tab="paio_results"'), 'the counter of results opens the list');
    check((new AppointmentsCard())->link()->tab === 'cal' && str_contains($html, 'Tareas pendientes') && str_contains($html, 'Resultados por revisar'), 'titles are in Spanish');
    $html = (new DashboardPage(Cards::results(), $view, ResultsCard::TITLE))->render('', 't', 'ltr');
    check(substr_count($html, 'data-card=') === 1 && str_contains($html, '<title>Resultados por revisar</title>'), 'the page of the list has only the list');
    AclMain::$granted = [];
    check(str_contains((new DashboardPage(Cards::all(), $view))->render('', 't', 'ltr'), '<div class="paio-counter paio-counter-tasks-due"'), 'without patients/notes Tasks Due opens nothing');
}
