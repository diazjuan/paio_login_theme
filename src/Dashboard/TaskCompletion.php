<?php

/**
 * Marks a reminder or a message of one user as done, with the OpenEMR functions.
 *
 * Those functions do not check that the task is still open, and the one for messages does not check
 * the user. So each method first locks the row, checks both, and reads the result afterwards. A second
 * request for the same task waits for the first one and is then refused, so the user and the time of
 * the first one stay. The lock must be the first query of the transaction: after another one MariaDB
 * 11.8 gives an error instead when the row changed meanwhile (innodb_snapshot_isolation).
 *
 * Several receivers: OpenEMR stores a message once for each receiver, so the others keep theirs. A
 * reminder is stored once for all its receivers, and a message to all portal users too: done by one is
 * done for all, as in the OpenEMR screens.
 *
 * Nothing is sent: both functions only change the row.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

use OpenEMR\Common\Database\QueryUtils;

final class TaskCompletion
{
    private const REMINDER = <<<'SQL'
        SELECT dr.message_processed, dr.dr_processed_by FROM dated_reminders AS dr
        WHERE dr.dr_id = ?
            AND EXISTS (SELECT 1 FROM dated_reminders_link AS drl WHERE drl.dr_id = dr.dr_id AND drl.to_id = ?)
        FOR UPDATE
        SQL;

    /** The bind value after the message number and the user name is 1 for a portal user, else 0. */
    private const MESSAGE = <<<'SQL'
        SELECT message_status, activity, deleted, update_by FROM pnotes
        WHERE id = ? AND (assigned_to = ? OR (assigned_to = 'portal-user' AND 1 = ?))
        FOR UPDATE
        SQL;

    /**
     * Mark a reminder as completed, with the user and the time.
     *
     * @param int $id Number in dated_reminders, above 0.
     * @throws RequestRefused 403 when the user is not a receiver, 409 when it is already completed.
     * @throws \Throwable     When it could not be saved. Nothing has changed then.
     */
    public static function reminder(DashboardUser $user, int $id): void
    {
        if (!function_exists('setReminderAsProcessed')) {
            require_once $GLOBALS['srcdir'] . '/dated_reminder_functions.php';
        }
        QueryUtils::inTransaction(static function () use ($user, $id): void {
            $binds = [$id, $user->id];
            if ((int)self::row(self::REMINDER, $binds)['message_processed'] !== 0) {
                throw new RequestRefused(409, 'reminder already completed');
            }
            setReminderAsProcessed($id, $user->id);
            // The OpenEMR function returns nothing, also when it did not change the row.
            $after = self::row(self::REMINDER, $binds);
            if ((int)$after['message_processed'] !== 1 || (int)$after['dr_processed_by'] !== $user->id) {
                throw new \RuntimeException('reminder not completed');
            }
        });
    }

    /**
     * Give a message the status Done. The caller has checked the permission patients/notes.
     *
     * @param int $id Number in pnotes, above 0.
     * @throws RequestRefused 403 when it is not assigned to the user, 409 when it is not active.
     * @throws \Throwable     When it could not be saved. Nothing has changed then.
     */
    public static function message(DashboardUser $user, int $id): void
    {
        if (!function_exists('updatePnoteMessageStatus')) {
            require_once $GLOBALS['srcdir'] . '/pnotes.inc.php';
        }
        $binds = [$id, $user->name, checkPortalAuthUser($user->name) ? 1 : 0];
        QueryUtils::inTransaction(static function () use ($user, $id, $binds): void {
            $before = self::row(self::MESSAGE, $binds);
            if ($before['message_status'] === 'Done' || (int)$before['activity'] !== 1 || (int)$before['deleted'] === 1) {
                throw new RequestRefused(409, 'message not active');
            }
            updatePnoteMessageStatus($id, 'Done');
            $after = self::row(self::MESSAGE, $binds);
            if ($after['message_status'] !== 'Done' || (int)$after['update_by'] !== $user->id) {
                throw new \RuntimeException('message not marked as done');
            }
        });
    }

    /**
     * @param string           $query One of the queries above. It locks the row until the transaction ends.
     * @param list<int|string> $binds
     * @return array<string, mixed>
     * @throws RequestRefused 403 when the task does not exist or is not of the user. The answer is the same,
     *                        so it does not tell which numbers exist.
     */
    private static function row(string $query, array $binds): array
    {
        return QueryUtils::fetchRecords($query, $binds)[0] ?? throw new RequestRefused(403, 'not a task of this user');
    }
}
