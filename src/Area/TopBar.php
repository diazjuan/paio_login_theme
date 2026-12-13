<?php

/**
 * Top bar: patient search with a keyboard shortcut, bell, help and user menu.
 *
 * The search form comes from main.php, so css/topbar.css and js/topbar.js shape it. The rest is in
 * the template. js/topbar-inner.js sends the shortcut from the tabs to the main screen. With the
 * standard main screen nobody answers it, and the key keeps its normal use.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Modules\PahoLoginTheme\Theme\Screen;
use OpenEMR\Modules\PahoLoginTheme\Theme\ScreenAssets;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class TopBar implements ShellArea
{
    public function subscribe(EventDispatcherInterface $dispatcher, ShellTemplates $shell): void
    {
        $shell->requireFiles(
            templates: ['interface/main/tabs/user_data_template.html.twig'],
            styles: ['css/topbar.css'],
            scripts: ['js/topbar.js', 'js/topbar-inner.js']
        );
        ScreenAssets::addScripts($dispatcher, 'Top bar', Screen::Inner, ['js/topbar-inner.js']);
    }
}
