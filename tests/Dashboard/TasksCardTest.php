<?php

/**
 * Tasks card: which tasks, what is shown of them, and who may mark one as done.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace {
    /** Open reminders: number => [receivers, text, due date]. */
    $reminders = [];
    /** Messages: number => row of the table pnotes. */
    $messages = [];
    /** Calls of the OpenEMR functions that change a task. */
    $changes = [];
    /** False to imitate an OpenEMR function that changes nothing. */
    $isSaving = true;

    function remindersOf(int $user): array
    {
        return array_filter($GLOBALS['reminders'], static fn(array $row): bool => $row['by'] === 0 && in_array($user, $row['to'], true));
    }

    function GetDueReminderCount($days, $today, $user)
    {
        return (string)count($days === 0 ? remindersOf($user) : []);
    }

    function RemindersArray($days, $today, $limit, $user)
    {
        $rows = [];
        foreach (array_slice(remindersOf($user), 0, $limit, true) as $id => $row) {
            $rows[] = ['messageID' => (string)$id, 'PatientID' => '1', 'PatientName' => ' <b>Ana</b>  Prueba', 'message' => $row['text'], 'dueDate' => $row['due'], 'fromName' => 'Eva  Uno'];
        }
        return $rows;
    }

    function setReminderAsProcessed($id, $user): void
    {
        $GLOBALS['changes'][] = "reminder $id by $user";
        $GLOBALS['reminders'][$id]['by'] = $GLOBALS['isSaving'] ? $user : 0;
    }

    function checkPortalAuthUser(string $user): bool
    {
        return $user === 'portal_doctor';
    }

    function getPnotesByUser($activity, $all, $user, $count = false, $sort = '', $order = '', $begin = '', $limit = '')
    {
        $pattern = '/^' . strtr(preg_quote($user, '/'), ['\\\\_' => '_', '_' => '.', '%' => '.*']) . '$/D';
        $rows = array_filter($GLOBALS['messages'], static fn(array $row): bool => $row['message_status'] !== 'Done' && preg_match($pattern, $row['assigned_to']) === 1);
        return $count ? count($rows) : new \ArrayIterator(array_values($rows));
    }

    function updatePnoteMessageStatus($id, $status): void
    {
        $GLOBALS['changes'][] = "message $id $status";
        if ($GLOBALS['isSaving']) {
            $GLOBALS['messages'][$id] = [...$GLOBALS['messages'][$id], 'message_status' => $status, 'activity' => 0, 'update_by' => 7];
        }
    }

    function oeFormatShortDate($date)
    {
        return 'date ' . $date;
    }
}

namespace OpenEMR\Common\Layouts {
    class LayoutsUtils
    {
        public static function getListItemTitle($list, $option)
        {
            return $list === 'note_type' && $option === 'Lab Results' ? 'Resultados' : $option;
        }
    }
}

namespace OpenEMR\Modules\PahoLoginTheme\Tests {

    use OpenEMR\Common\Acl\AclMain;
    use OpenEMR\Common\Database\QueryUtils;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\TasksCard;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\RequestRefused;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\UserTasks;
    use OpenEMR\Modules\PahoLoginTheme\Dashboard\View;
    use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;

    require_once dirname(__DIR__) . '/bootstrap.php';
    require_once dirname(__DIR__) . '/Support/dashboard-stubs.php';
    require_once dirname(__DIR__) . '/Support/twig.php';

    function reminder(array $to, string $due = '2020-01-01'): array
    {
        return ['to' => $to, 'text' => 'Call <i>back</i>', 'due' => $due, 'by' => 0];
    }

    function message(int $id, string $to, array $changes = []): array
    {
        return [
            'id' => $id, 'user' => 'eva', 'pid' => 1, 'title' => 'Lab Results', 'date' => sprintf('2026-01-%02d 08:00:00', $id % 28 + 1),
            'body' => 'secret text', 'message_status' => 'New', 'activity' => 1, 'deleted' => 0, 'update_by' => null, 'assigned_to' => $to,
            'users_fname' => 'Eva', 'users_lname' => 'Uno', 'patient_data_fname' => 'Ana', 'patient_data_lname' => 'Prueba', ...$changes,
        ];
    }

    // Answers the queries of UserTasks and TaskCompletion from the lists above.
    QueryUtils::$answer = static function (string $query, array $binds): array {
        if (str_contains($query, 'FROM dated_reminders AS dr')) {
            $row = $GLOBALS['reminders'][$binds[0]] ?? null;
            $isReceiver = $row !== null && in_array($binds[1], $row['to'], true);
            return $isReceiver ? [['message_processed' => $row['by'] === 0 ? 0 : 1, 'dr_processed_by' => $row['by']]] : [];
        }
        if (str_contains($query, 'dated_reminders_link')) {
            return array_map(static fn(int $id): array => ['id' => $id], array_values(array_filter($binds, static fn(int $id): bool => count($GLOBALS['reminders'][$id]['to']) > 1)));
        }
        if (str_contains($query, 'FOR UPDATE')) {
            $row = $GLOBALS['messages'][$binds[0]] ?? null;
            $isReceiver = $row !== null && ($row['assigned_to'] === $binds[1] || ($row['assigned_to'] === 'portal-user' && $binds[2] === 1));
            return $isReceiver ? [$row] : [];
        }
        if (str_contains($query, "assigned_to = 'portal-user'")) {
            return array_map(static fn(int $id): array => ['id' => $id], array_values(array_filter($binds, static fn(int $id): bool => $GLOBALS['messages'][$id]['assigned_to'] === 'portal-user')));
        }
        return [['total' => 0]];
    };

    $card = new TasksCard();
    $user = new DashboardUser(7, 'ana_p');
    $html = static fn(DashboardUser $user): string => (new View(Translator::fromOpenEmr()))->render($card->template(), $card->values($user));
    $status = static function (DashboardUser $user, string $action, int $item) use ($card): int|string {
        try {
            $card->act($user, $action, $item);
            return 200;
        } catch (RequestRefused $e) {
            return $e->status;
        } catch (\RuntimeException $e) {
            return $e->getMessage();
        }
    };

    $today = date('Y-m-d');
    $GLOBALS['reminders'] = [1 => reminder([7]), 2 => reminder([7, 8], $today), 3 => reminder([8])];
    $GLOBALS['messages'] = [
        1 => message(1, 'ana_p'), 2 => message(2, 'anaXp'), 3 => message(3, 'eva'), 4 => message(4, 'ana_p', ['title' => '<u>', 'users_lname' => null, 'users_fname' => null, 'patient_data_fname' => null, 'patient_data_lname' => null]),
        5 => message(5, 'ana_p', ['message_status' => 'Done', 'activity' => 0]), 6 => message(6, 'portal-user'),
    ];

    check($card->isAllowed() && $card->link() === null, 'every user has the card; View All needs patients/notes');
    $page = $html($user);
    check(substr_count($page, 'data-action="reminder-done"') === 2 && !str_contains($page, 'message-done') && !str_contains($page, 'Mensajes'), 'without patients/notes: reminders only');
    check($status($user, 'message-done', 1) === 403 && $GLOBALS['changes'] === [], 'and a message cannot be marked as done');

    AclMain::$granted = ['patients/notes'];
    check($card->link()?->tab === 'msg', 'with patients/notes: View All opens the messages');
    $page = $html($user);
    check(UserTasks::activeMessagesCount($user) === 2 && str_contains($page, 'data-task="message-done-1"') && str_contains($page, 'data-task="message-done-4"') && substr_count($page, 'data-action="message-done"') === 2, 'only own messages, also when the name has a character that LIKE reads as any other');
    check(strpos($page, 'message-done-4"') < strpos($page, 'message-done-1"'), 'newest message first');
    check(!str_contains($page, 'secret text') && str_contains($page, 'Resultados') && str_contains($page, 'De: Eva Uno'), 'a message shows type, patient and sender, not its text');
    check(str_contains($page, '&lt;b&gt;Ana&lt;/b&gt; Prueba') && str_contains($page, 'Call &lt;i&gt;back&lt;/i&gt;') && str_contains($page, '&lt;u&gt;') && !preg_match('/<(b|u|i)>/', $page), 'all output is escaped');
    check(str_contains($page, 'Sin paciente') && str_contains($page, 'De: eva'), 'message without patient, and sender without a name');
    check(str_contains($page, 'Vencido: date 2020-01-01') && str_contains($page, 'Vence: date ' . $today), 'due date, marked when overdue');
    check(substr_count($page, 'para todos sus destinatarios') === 1, 'the confirmation says when it is done for others too');

    $portal = new DashboardUser(9, 'portal_doctor');
    check(UserTasks::activeMessagesCount($portal) === 1 && substr_count($html($portal), 'para todos sus destinatarios') === 1, 'a portal user also gets the messages to the portal');
    check($status($user, 'message-done', 6) === 403, 'another user cannot close them');

    check($status($user, 'reminder-done', 3) === 403 && $status($user, 'reminder-done', 99) === 403, 'reminder of another user, or none: 403');
    check($status($user, 'message-done', 2) === 403 && $status($user, 'message-done', 3) === 403, 'message of another user: 403');
    check($status($user, 'delete', 1) === 400 && $GLOBALS['changes'] === [], 'unknown change: 400. Nothing was changed');

    check($status($user, 'reminder-done', 2) === 200 && $status($user, 'message-done', 1) === 200, 'own tasks can be marked as done');
    check($GLOBALS['changes'] === ['reminder 2 by 7', 'message 1 Done'], 'with the OpenEMR functions');
    check($status($user, 'reminder-done', 2) === 409 && $status(new DashboardUser(8, 'eva'), 'reminder-done', 2) === 409 && $status($user, 'message-done', 1) === 409 && count($GLOBALS['changes']) === 2, 'a second time: 409 and no change');

    $GLOBALS['isSaving'] = false;
    check($status($user, 'reminder-done', 1) === 'reminder not completed' && $status($user, 'message-done', 4) === 'message not marked as done', 'an OpenEMR function that saves nothing gives an error');
    $GLOBALS['isSaving'] = true;

    $GLOBALS['reminders'] = array_fill(1, 25, reminder([7]));
    $GLOBALS['messages'] = array_map(static fn(int $id): array => message($id, 'ana_p'), array_combine(range(1, 23), range(1, 23)));
    $page = $html($user);
    check(substr_count($page, 'class="paio-task"') === 20 && str_contains($page, 'Se muestran 10 de 25') && str_contains($page, 'Se muestran 10 de 23'), 'at most 20 rows, both kinds, with the totals');
    $GLOBALS['messages'] = [];
    check(substr_count($html($user), 'class="paio-task"') === 20, 'reminders use the room that messages leave');
    $GLOBALS['reminders'] = [];
    check(str_contains($html($user), 'No tiene tareas pendientes'), 'no task: the card says so in Spanish');

    AclMain::$granted = ['patients/lab', 'patients/sign'];
    QueryUtils::$answer = static fn(): array => [['total' => 3]];
    check(preg_match('/data-path="[^"]+" data-tab="[^"]+".*Resultados por revisar \(.*3/s', $html($user)) === 1 && !str_contains($html($user), 'No tiene tareas'), 'results to review: one line that opens their list');
}
