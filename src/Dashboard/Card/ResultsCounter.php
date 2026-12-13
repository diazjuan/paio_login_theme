<?php

/**
 * Number of reports that wait for the review of the logged-in user. It opens the list of them.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard\Card;

use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ResultsToReview;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ScreenLink;

final class ResultsCounter extends Counter
{
    public function id(): string
    {
        return 'results-to-review';
    }

    public function title(): string
    {
        return 'Results to Review';
    }

    public function icon(): string
    {
        return 'fa-flask';
    }

    public function link(): ScreenLink
    {
        return ResultsToReview::link();
    }

    public function isAllowed(): bool
    {
        return ResultsToReview::isAllowed();
    }

    protected function numberFor(DashboardUser $user): int
    {
        return ResultsToReview::countOf($user);
    }
}
