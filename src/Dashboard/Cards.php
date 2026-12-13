<?php

/**
 * The cards of the dashboard, in the order of the page. Add a card with one line in ALL.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\AppointmentsCard;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\AppointmentsCounter;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\MessagesCounter;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\ResultsCard;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\ResultsCounter;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\TasksCard;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\TasksDueCounter;

final class Cards
{
    /** @var list<class-string<DashboardCard>> */
    private const ALL = [
        AppointmentsCounter::class,
        TasksDueCounter::class,
        ResultsCounter::class,
        MessagesCounter::class,
        AppointmentsCard::class,
        TasksCard::class,
    ];

    /** @var list<class-string<DashboardCard>> Cards of the page public/results.php. */
    private const RESULTS = [
        ResultsCard::class,
    ];

    /** @param DashboardCard[] $cards */
    public function __construct(private readonly array $cards)
    {
    }

    /** Cards of the dashboard. */
    public static function all(): self
    {
        return self::of(self::ALL);
    }

    /** Cards of the page with the results to review. */
    public static function results(): self
    {
        return self::of(self::RESULTS);
    }

    /** Cards of both pages, for the endpoint that answers both. */
    public static function ofAllPages(): self
    {
        return self::of([...self::ALL, ...self::RESULTS]);
    }

    /** @param list<class-string<DashboardCard>> $classes */
    private static function of(array $classes): self
    {
        return new self(array_map(static fn(string $class): DashboardCard => new $class(), $classes));
    }

    /** @return DashboardCard[] Cards that the logged-in user may see. */
    public function allowed(): array
    {
        return array_values(array_filter($this->cards, static fn(DashboardCard $card): bool => $card->isAllowed()));
    }

    /**
     * @param string $id Name sent by the browser.
     * @throws RequestRefused 404 for an unknown card, 403 for a card that the user may not see.
     */
    public function require(string $id): DashboardCard
    {
        foreach ($this->cards as $card) {
            if ($card->id() === $id) {
                return $card->isAllowed() ? $card : throw new RequestRefused(403, 'no permission for this card');
            }
        }
        throw new RequestRefused(404, 'unknown card');
    }
}
