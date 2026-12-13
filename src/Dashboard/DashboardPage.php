<?php

/**
 * A page with cards: heading, refresh button and one empty frame per card. Used for the dashboard and for
 * the list of results to review.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\Theme\ScreenAssets;

final class DashboardPage
{
    /** English title of the dashboard, its tab and its menu entry. */
    public const TITLE = 'Clinical Dashboard';

    /** Paths below the module folder. */
    public const PATH = '/public/dashboard.php';
    private const ENDPOINT = '/public/dashboard_card.php';

    /** @var string[] Paths under public/, in load order. */
    private const STYLES = ['css/dashboard.css', 'css/dashboard-counters.css', 'css/dashboard-tasks.css'];

    /** @var string[] Paths under public/, in load order. dashboard.js comes first. */
    private const SCRIPTS = ['js/dashboard.js', 'js/dashboard-counters.js', 'js/dashboard-results.js', 'js/dashboard-tasks.js'];

    /** @param string $title English title of the page and of its tab. */
    public function __construct(
        private readonly Cards $cards,
        private readonly View $view,
        private readonly string $title = self::TITLE
    ) {
    }

    /**
     * @param string $header    Output of the shared OpenEMR header.
     * @param string $token     Token of the session against forged requests.
     * @param string $direction Text direction of the language, "ltr" or "rtl".
     * @return string Complete HTML page.
     * @throws \Throwable When a file or template is missing.
     */
    public function render(string $header, string $token, string $direction): string
    {
        $zones = [];
        $allowed = $this->cards->allowed();
        foreach (CardZone::cases() as $zone) {
            $cards = array_filter($allowed, static fn(DashboardCard $card): bool => $card->zone() === $zone);
            if ($cards !== []) {
                $zones[] = ['name' => $zone->value, 'frame' => $zone->frame(), 'cards' => $cards];
            }
        }
        return $this->view->render('page.html.twig', [
            'header' => $header,
            'styles' => array_map(ScreenAssets::url(...), self::STYLES),
            'scripts' => array_map(ScreenAssets::url(...), self::SCRIPTS),
            'title' => $this->title,
            'direction' => $direction === 'rtl' ? 'rtl' : 'ltr',
            'endpoint' => ModuleInfo::webPath() . self::ENDPOINT,
            'token' => $token,
            'zones' => $zones,
        ]);
    }
}
