<?php

/**
 * Procedure reports that wait for the review of the doctor who ordered them.
 *
 * A report counts once, also when its order has several. Reports of an order that was deleted from its
 * visit are left out, because the OpenEMR review screen does not show them.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Database\QueryUtils;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

final class ResultsToReview
{
    /** Page of the list, below the module folder, and the name of its tab. */
    private const PAGE = '/public/results.php';
    private const TAB = 'paio_results';

    private const REVIEW_SCREEN = '/interface/orders/orders_results.php';

    /**
     * Tab of the patient chart. The review screen must not open in the tab of the visit ("enc"): when it
     * selects another patient, OpenEMR loads the visits of that patient there and the results are gone.
     */
    private const PATIENT_TAB = 'pat';

    /**
     * OpenEMR has no index for the doctor of an order or for the review status, so one of the two order
     * tables is read in full. The other tables are read with an index. 200,000 orders take about 0.1 seconds.
     */
    private const FROM = <<<'SQL'
        FROM procedure_order AS po
        JOIN procedure_report AS pr ON pr.procedure_order_id = po.procedure_order_id
        LEFT JOIN forms AS deleted_form ON deleted_form.form_id = po.procedure_order_id
            AND deleted_form.formdir = 'procedure_order' AND deleted_form.deleted = 1
        SQL;

    /** One bind value: the user. */
    private const WHERE = "WHERE po.provider_id = ? AND pr.review_status <> 'reviewed' AND deleted_form.id IS NULL";

    /**
     * Date that sorts the list. A report without date gets the highest one, so it is at the top: it may be
     * new. The number of the report decides between equal dates.
     */
    private const SORT_DATE = "COALESCE(NULLIF(pr.date_report, '0000-00-00 00:00:00'), TIMESTAMP'9999-12-31 23:59:59')";

    /** Rows below a position. Bind values: date, date, number of the report. */
    private const BELOW = '(' . self::SORT_DATE . ' < ? OR (' . self::SORT_DATE . ' = ? AND pr.procedure_report_id < ?))';

    /** The menu entry of the review asks for the first permission, its screen for the second. */
    public static function isAllowed(): bool
    {
        return (bool)AclMain::aclCheckCore('patients', 'lab') && (bool)AclMain::aclCheckCore('patients', 'sign');
    }

    /** @return ScreenLink List of the results of the logged-in user. */
    public static function link(): ScreenLink
    {
        $belowRoot = substr(ModuleInfo::webPath(), strlen((string)($GLOBALS['webroot'] ?? '')));
        return new ScreenLink($belowRoot . self::PAGE, self::TAB);
    }

    /**
     * @param int $pid Patient number, above 0.
     * @return ScreenLink OpenEMR review screen of the patient. It selects the patient in the session and
     *                    in the patient bar, and shows every report of the patient not reviewed yet.
     */
    public static function reviewLink(int $pid): ScreenLink
    {
        return new ScreenLink(self::REVIEW_SCREEN . '?review=1&set_pid=' . $pid, self::PATIENT_TAB);
    }

    /**
     * @return int Number of reports. The caller checks isAllowed() first.
     * @throws \Throwable On a database error, so that an error is never shown as zero.
     */
    public static function countOf(DashboardUser $user): int
    {
        $rows = QueryUtils::fetchRecords('SELECT COUNT(*) AS total ' . self::FROM . ' ' . self::WHERE, [$user->id]);
        return (int)($rows[0]['total'] ?? throw new \UnexpectedValueException('no count of results'));
    }

    /**
     * Highest report number of countOf(), to notice later which reports are new.
     *
     * @return int 0 when there is no report.
     * @throws \Throwable On a database error.
     */
    public static function highestId(DashboardUser $user): int
    {
        $rows = QueryUtils::fetchRecords('SELECT MAX(pr.procedure_report_id) AS highest ' . self::FROM . ' ' . self::WHERE, [$user->id]);
        return (int)($rows[0]['highest'] ?? 0);
    }

    /**
     * Reports of countOf(), the newest first and those without date before them. The caller checks
     * isAllowed() first.
     *
     * @param int                  $limit Highest number of rows, above 0.
     * @param ResultsPosition|null $after Start below this row. Null for the start of the list.
     * @return array<array<string, mixed>> Fields: id, sort_date; pid, null when the patient does not exist;
     *                                     fname, mname, lname, DOB, procedure_name, date_report. Not escaped.
     * @throws \Throwable On a database error.
     */
    public static function of(DashboardUser $user, int $limit, ?ResultsPosition $after = null): array
    {
        $query = 'SELECT pr.procedure_report_id AS id, ' . self::SORT_DATE . ' AS sort_date, pd.pid, pd.fname, pd.mname,'
            . ' pd.lname, pd.DOB, pc.procedure_name, pr.date_report '
            . self::FROM . ' LEFT JOIN procedure_order_code AS pc ON pc.procedure_order_id = pr.procedure_order_id'
            . ' AND pc.procedure_order_seq = pr.procedure_order_seq LEFT JOIN patient_data AS pd ON pd.pid = po.patient_id '
            . self::WHERE . ($after === null ? '' : ' AND ' . self::BELOW)
            . ' ORDER BY sort_date DESC, id DESC LIMIT ' . max(1, $limit);
        return QueryUtils::fetchRecords($query, [$user->id, ...($after === null ? [] : self::binds($after))]);
    }

    /**
     * What the list does not show yet when its last row is $last.
     *
     * @return array{below: int, arrived: int} Reports below that row, and reports above it that arrived
     *                                         after the list was opened.
     * @throws \Throwable On a database error.
     */
    public static function notShown(DashboardUser $user, ResultsPosition $last): array
    {
        $query = 'SELECT COALESCE(SUM(' . self::BELOW . '), 0) AS below, COALESCE(SUM(NOT ' . self::BELOW
            . ' AND pr.procedure_report_id > ?), 0) AS arrived ' . self::FROM . ' ' . self::WHERE;
        $rows = QueryUtils::fetchRecords($query, [...self::binds($last), ...self::binds($last), $last->since, $user->id]);
        $row = $rows[0] ?? throw new \UnexpectedValueException('no count of results');
        return ['below' => (int)$row['below'], 'arrived' => (int)$row['arrived']];
    }

    /** @return array{string, string, int} Values for BELOW. */
    private static function binds(ResultsPosition $position): array
    {
        return [$position->date, $position->date, $position->id];
    }
}
