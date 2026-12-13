<?php

/**
 * List of the reports that wait for the review of the logged-in user, the newest first, in parts of
 * 20 rows. It is the only card of public/results.php. A row opens the OpenEMR review screen for its patient.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard\Card;

use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardWithMore;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardZone;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ResultsPosition;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ResultsToReview;

final class ResultsCard implements CardWithMore
{
    /** Title of the card and of its page. */
    public const TITLE = 'Results to Review';

    private const MAX_ROWS = 20;

    public function id(): string
    {
        return 'results';
    }

    public function zone(): CardZone
    {
        return CardZone::Panels;
    }

    public function title(): string
    {
        return self::TITLE;
    }

    public function icon(): string
    {
        return 'fa-flask';
    }

    public function link(): null
    {
        return null;
    }

    public function isAllowed(): bool
    {
        return ResultsToReview::isAllowed();
    }

    public function template(): string
    {
        return 'results.html.twig';
    }

    /** @return array<string, mixed> See part(). */
    public function values(DashboardUser $user): array
    {
        return self::part($user, null);
    }

    /** @return array<string, mixed> See part(). */
    public function moreValues(DashboardUser $user, array $fields): array
    {
        return self::part($user, ResultsPosition::fromRequest($fields));
    }

    /**
     * The highest number is read before the rows: a report that arrives in between is then announced,
     * at worst although it is shown, and never missed.
     *
     * @return array{rows: list<array<string, mixed>>, last: ResultsPosition|null, total: int, below: int, arrived: int}
     *         "last" is the last row shown, null for an empty list. "total" is the rows shown and those below.
     */
    private static function part(DashboardUser $user, ?ResultsPosition $after): array
    {
        $since = $after?->since ?? ResultsToReview::highestId($user);
        $reports = array_values(ResultsToReview::of($user, self::MAX_ROWS, $after));
        $last = $after;
        if ($reports !== []) {
            $end = $reports[count($reports) - 1];
            $last = new ResultsPosition((string)$end['sort_date'], (int)$end['id'], max(1, $since), ($after?->shown ?? 0) + count($reports));
        }
        $notShown = $last === null ? ['below' => 0, 'arrived' => 0] : ResultsToReview::notShown($user, $last);
        return [
            'rows' => array_map(self::row(...), $reports),
            'last' => $last,
            'total' => ($last?->shown ?? 0) + $notShown['below'],
            ...$notShown,
        ];
    }

    /**
     * @param array<string, mixed> $report Row of ResultsToReview::of().
     * @return array<string, mixed> "link" is null when the patient does not exist, because the review
     *                              screen cannot open without one.
     */
    private static function row(array $report): array
    {
        $names = array_map(static fn(string $field): string => trim((string)$report[$field]), ['fname', 'mname', 'lname']);
        $pid = (int)$report['pid'];
        return [
            'link' => $pid > 0 ? ResultsToReview::reviewLink($pid) : null,
            'date' => self::date($report['date_report']),
            'name' => implode(' ', array_filter($names, static fn(string $name): bool => $name !== '')),
            'procedure' => trim((string)$report['procedure_name']),
            'birth' => self::date($report['DOB']),
        ];
    }

    /** Date in the format of the OpenEMR setting, empty when it is not known. */
    private static function date(mixed $date): string
    {
        $day = substr((string)$date, 0, 10);
        return $day === '' || str_starts_with($day, '0000') ? '' : (string)oeFormatShortDate($day);
    }
}
