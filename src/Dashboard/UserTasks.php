<?php

/**
 * Open tasks of one user, as OpenEMR counts them: reminders that are due and active messages.
 *
 * The text of a message never leaves this class, because the dashboard must not show it. The text of
 * a reminder does: a reminder has no type, so without it the user cannot tell what to do.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

use OpenEMR\Common\Database\QueryUtils;

final class UserTasks
{
    /** Receiver that OpenEMR gives to messages for all users who handle the patient portal. */
    public const PORTAL_RECEIVER = 'portal-user';

    /** Days ahead for the OpenEMR reminder functions: 0 is due today or overdue. */
    private const DAYS_AHEAD = 0;

    /** @return int Number of open reminders of the user that are due today or overdue. */
    public static function remindersDueCount(DashboardUser $user): int
    {
        self::loadReminderFunctions();
        return (int)GetDueReminderCount(self::DAYS_AHEAD, strtotime(date('Y-m-d')), $user->id);
    }

    /**
     * The same reminders, oldest due date first.
     *
     * @param int $limit Highest number of rows, above 0.
     * @return list<array{id: int, text: string, patient: string, sender: string, due: string, isShared: bool}>
     *         "due" is Y-m-d. "patient" is empty for none. "isShared" is true with several receivers.
     */
    public static function remindersDue(DashboardUser $user, int $limit): array
    {
        self::loadReminderFunctions();
        $rows = RemindersArray(self::DAYS_AHEAD, strtotime(date('Y-m-d')), $limit, $user->id);
        $shared = self::sharedReminders(array_map(intval(...), array_column($rows, 'messageID')));
        return array_map(static fn(array $row): array => [
            'id' => (int)$row['messageID'],
            'text' => (string)$row['message'],
            'patient' => self::name($row['PatientName']),
            'sender' => self::name($row['fromName']),
            'due' => (string)$row['dueDate'],
            'isShared' => in_array((int)$row['messageID'], $shared, true),
        ], array_values($rows));
    }

    /** @return int Number of active messages of the user. Ask only with the permission patients/notes. */
    public static function activeMessagesCount(DashboardUser $user): int
    {
        self::loadMessageFunctions();
        return array_sum(array_map(
            static fn(string $receiver): int => (int)getPnotesByUser('1', 'no', $receiver, true),
            self::receivers($user)
        ));
    }

    /**
     * The same messages, newest first. Ask only with the permission patients/notes.
     *
     * @param int $limit Highest number of rows, above 0.
     * @return list<array{id: int, type: string, patient: string, sender: string, date: string, isShared: bool}>
     *         "type" is the OpenEMR value, not translated. "date" is Y-m-d H:i:s. "patient" is empty for
     *         none. "isShared" is true for a message to all users of the patient portal.
     */
    public static function activeMessages(DashboardUser $user, int $limit): array
    {
        self::loadMessageFunctions();
        $rows = [];
        foreach (self::receivers($user) as $receiver) {
            $result = getPnotesByUser('1', 'no', $receiver, false, 'pnotes.date', 'desc', '0', (string)$limit);
            for ($i = 0; $i < $limit && is_array($row = QueryUtils::fetchArrayFromResultSet($result)); $i++) {
                $rows[] = $row;
            }
        }
        usort($rows, static fn(array $a, array $b): int => [$b['date'], $b['id']] <=> [$a['date'], $a['id']]);
        $rows = array_slice($rows, 0, $limit);
        $shared = self::portalMessages(array_map(intval(...), array_column($rows, 'id')));
        return array_map(static fn(array $row): array => [
            'id' => (int)$row['id'],
            'type' => (string)$row['title'],
            'patient' => self::name($row['patient_data_fname'] . ' ' . $row['patient_data_lname']),
            'sender' => self::name($row['users_fname'] . ' ' . $row['users_lname']) ?: (string)$row['user'],
            'date' => (string)$row['date'],
            'isShared' => in_array((int)$row['id'], $shared, true),
        ], $rows);
    }

    /**
     * Receivers to ask getPnotesByUser() for. It compares the name with LIKE, where "_" and "%" stand
     * for other characters: the messages of "anaXp" would also show to "ana_p". So these are
     * escaped. OpenEMR then no longer knows the name as a portal user, so that receiver is added here.
     *
     * @return list<string>
     */
    private static function receivers(DashboardUser $user): array
    {
        $escaped = addcslashes($user->name, '\\%_');
        $needsPortal = $escaped !== $user->name && checkPortalAuthUser($user->name);
        return $needsPortal ? [$escaped, self::PORTAL_RECEIVER] : [$escaped];
    }

    /**
     * @param int[] $ids
     * @return int[] Those with more than one receiver.
     */
    private static function sharedReminders(array $ids): array
    {
        return self::idsOf('SELECT dr_id AS id FROM dated_reminders_link WHERE dr_id IN (%s) GROUP BY dr_id HAVING COUNT(DISTINCT to_id) > 1', $ids);
    }

    /**
     * @param int[] $ids
     * @return int[] Those sent to all users of the patient portal.
     */
    private static function portalMessages(array $ids): array
    {
        return self::idsOf("SELECT id FROM pnotes WHERE id IN (%s) AND assigned_to = '" . self::PORTAL_RECEIVER . "'", $ids);
    }

    /**
     * @param string $query With "%s" for the list of numbers, and a column "id".
     * @param int[]  $ids
     * @return int[]
     */
    private static function idsOf(string $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = QueryUtils::fetchRecords(sprintf($query, implode(',', array_fill(0, count($ids), '?'))), $ids);
        return array_map(intval(...), array_column($rows, 'id'));
    }

    /** OpenEMR joins the parts of a name with blanks, also when a part is empty. */
    private static function name(mixed $name): string
    {
        return trim((string)preg_replace('/ {2,}/', ' ', (string)$name));
    }

    private static function loadReminderFunctions(): void
    {
        if (!function_exists('RemindersArray')) {
            require_once $GLOBALS['srcdir'] . '/dated_reminder_functions.php';
        }
    }

    private static function loadMessageFunctions(): void
    {
        if (!function_exists('getPnotesByUser')) {
            require_once $GLOBALS['srcdir'] . '/pnotes.inc.php';
        }
    }
}
