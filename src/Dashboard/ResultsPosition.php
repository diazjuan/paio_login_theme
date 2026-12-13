<?php

/**
 * Last row that the browser shows of the list of results, so that the next rows continue after it.
 *
 * A number of rows to skip would lose or repeat a row when a result is signed or arrives in between.
 * The values come from the browser. They only choose which of the own results of the user are read.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

final class ResultsPosition
{
    /** A stored date may have 00 as month or day, when only a part of it is known. */
    private const DATE = '/^\d{4}-(0\d|1[0-2])-([0-2]\d|3[01]) ([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/D';

    /**
     * @param string $date  Sort date of the row, Y-m-d H:i:s. See ResultsToReview::SORT_DATE.
     * @param int    $id    Number of the report.
     * @param int    $since Highest report number when the list was opened. A higher one arrived later.
     * @param int    $shown Rows shown until now. Used only for the text with the total.
     */
    public function __construct(
        public readonly string $date,
        public readonly int $id,
        public readonly int $since,
        public readonly int $shown
    ) {
    }

    /**
     * @param array<string, mixed> $fields Fields of the request: after_date, after_id, since and shown.
     * @throws RequestRefused 400 when one is missing or not valid.
     */
    public static function fromRequest(array $fields): self
    {
        $date = $fields['after_date'] ?? null;
        if (!is_string($date) || preg_match(self::DATE, $date) !== 1) {
            throw new RequestRefused(400, 'not a valid date');
        }
        return new self($date, self::number($fields, 'after_id'), self::number($fields, 'since'), self::number($fields, 'shown'));
    }

    /** @param array<string, mixed> $fields */
    private static function number(array $fields, string $name): int
    {
        $value = $fields[$name] ?? null;
        $number = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        return $number === false ? throw new RequestRefused(400, 'not a valid number') : $number;
    }
}
