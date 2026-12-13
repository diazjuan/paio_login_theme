<?php

/**
 * Look of the tab strip, the patient bar and the therapy group bar. Styles only: the markup and the
 * functions are those of OpenEMR.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class Tabs implements ShellArea
{
    public function subscribe(EventDispatcherInterface $dispatcher, ShellTemplates $shell): void
    {
        $shell->requireFiles(styles: ['css/tabs.css']);
    }
}
