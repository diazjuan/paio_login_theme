<?php

/**
 * Places of the dashboard page. Each zone has its frame in templates/dashboard/ and is left out of the
 * page while no card of the user belongs to it.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

enum CardZone: string
{
    /** Row of numbers at the top. Frame: frame_counter.html.twig. */
    case Counters = 'counter';

    /** Lists below the counters. Frame: frame_panel.html.twig. */
    case Panels = 'panel';

    /** @return string Template of the frame around a card, relative to templates/dashboard/. */
    public function frame(): string
    {
        return 'frame_' . $this->value . '.html.twig';
    }
}
