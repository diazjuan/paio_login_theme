<?php

/**
 * Open tasks of the logged-in user: reminders due and active messages, which can be marked as done, and
 * one line for results to review, which opens their list.
 *
 * Every user has this card. Messages need the permission patients/notes.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard\Card;

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Layouts\LayoutsUtils;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardWithActions;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardZone;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\RequestRefused;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ResultsToReview;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ScreenLink;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\TaskCompletion;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\UserTasks;

final class TasksCard implements CardWithActions
{
    /** Names of the changes. The template prints them and the browser sends them back. */
    public const REMINDER_DONE = 'reminder-done';
    public const MESSAGE_DONE = 'message-done';

    private const MAX_ROWS = 20;

    /** Rows kept for messages when there are many reminders, so that both always show. */
    private const MIN_MESSAGE_ROWS = 10;

    public function id(): string
    {
        return 'tasks';
    }

    public function zone(): CardZone
    {
        return CardZone::Panels;
    }

    public function title(): string
    {
        return 'Tasks';
    }

    public function icon(): string
    {
        return 'fa-circle-check';
    }

    /** The message center has a part for messages and one for reminders. Its menu entry needs patients/notes. */
    public function link(): ?ScreenLink
    {
        return self::mayReadMessages() ? new ScreenLink('/interface/main/messages/messages.php?form_active=1', 'msg') : null;
    }

    public function isAllowed(): bool
    {
        return true;
    }

    public function template(): string
    {
        return 'tasks.html.twig';
    }

    /** @return array<string, mixed> See templates/dashboard/tasks.html.twig. */
    public function values(DashboardUser $user): array
    {
        $mayReadMessages = self::mayReadMessages();
        $reminderTotal = UserTasks::remindersDueCount($user);
        $messageTotal = $mayReadMessages ? UserTasks::activeMessagesCount($user) : 0;
        $messageRows = min($messageTotal, max(self::MIN_MESSAGE_ROWS, self::MAX_ROWS - $reminderTotal));
        $reminderRows = min($reminderTotal, self::MAX_ROWS - $messageRows);
        $groups = [
            self::group('Reminders', self::REMINDER_DONE, $reminderTotal, $reminderRows > 0 ? self::reminders($user, $reminderRows) : []),
            self::group('Messages', self::MESSAGE_DONE, $messageTotal, $messageRows > 0 ? self::messages($user, $messageRows) : []),
        ];
        return [
            'results' => ResultsToReview::isAllowed() ? ResultsToReview::countOf($user) : 0,
            'resultsLink' => ResultsToReview::link(),
            'groups' => array_values(array_filter($groups, static fn(array $group): bool => $group['rows'] !== [])),
        ];
    }

    public function act(DashboardUser $user, string $action, int $item): void
    {
        match ($action) {
            self::REMINDER_DONE => TaskCompletion::reminder($user, $item),
            self::MESSAGE_DONE => self::mayReadMessages()
                ? TaskCompletion::message($user, $item)
                : throw new RequestRefused(403, 'no permission for messages'),
            default => throw new RequestRefused(400, 'unknown change'),
        };
    }

    private static function mayReadMessages(): bool
    {
        return (bool)AclMain::aclCheckCore('patients', 'notes');
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{title: string, action: string, total: int, rows: list<array<string, mixed>>}
     */
    private static function group(string $title, string $action, int $total, array $rows): array
    {
        return ['title' => $title, 'action' => $action, 'total' => $total, 'rows' => $rows];
    }

    /** @return list<array<string, mixed>> */
    private static function reminders(DashboardUser $user, int $limit): array
    {
        $today = date('Y-m-d');
        return array_map(static fn(array $task): array => [
            'id' => $task['id'],
            'title' => $task['text'],
            'patient' => $task['patient'],
            'sender' => $task['sender'],
            'date' => (string)oeFormatShortDate($task['due']),
            'isOverdue' => $task['due'] < $today,
            'isShared' => $task['isShared'],
        ], UserTasks::remindersDue($user, $limit));
    }

    /** @return list<array<string, mixed>> */
    private static function messages(DashboardUser $user, int $limit): array
    {
        return array_map(static fn(array $task): array => [
            'id' => $task['id'],
            'title' => $task['type'] === '' ? '' : (string)LayoutsUtils::getListItemTitle('note_type', $task['type']),
            'patient' => $task['patient'],
            'sender' => $task['sender'],
            'date' => (string)oeFormatShortDate(substr($task['date'], 0, 10)),
            'isOverdue' => false,
            'isShared' => $task['isShared'],
        ], UserTasks::activeMessages($user, $limit));
    }
}
