<?php

/**
 * Menu as a sidebar on the left, and the grid that places every part of the main screen.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class Sidebar implements ShellArea
{
    public function subscribe(EventDispatcherInterface $dispatcher, ShellTemplates $shell): void
    {
        $shell->requireFiles(
            templates: ['interface/main/tabs/menu_template.html.twig'],
            styles: ['css/sidebar.css', 'css/sidebar-small.css'],
            scripts: ['js/sidebar.js', 'js/sidebar-small.js']
        );
    }
}
