<?php

/**
 * Menu as a sidebar on the left, and the grid that places every part of the main screen.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Events\Core\TwigEnvironmentEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Institution\Institution;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class Sidebar implements ShellArea
{
    /** Name of the Twig variable with the logo of the institution. Without it the menu shows the OPS logo. */
    public const LOGO = 'paio_institution_logo';

    /** Runs after ShellTemplates, which decides at -1000 if the module templates are used. */
    private const PRIORITY = -1001;

    public function subscribe(EventDispatcherInterface $dispatcher, ShellTemplates $shell): void
    {
        $shell->requireFiles(
            templates: ['interface/main/tabs/menu_template.html.twig'],
            styles: ['css/sidebar.css', 'css/sidebar-small.css'],
            scripts: ['js/sidebar.js', 'js/sidebar-small.js']
        );
        $dispatcher->addListener(TwigEnvironmentEvent::EVENT_CREATED, Guard::listener(
            'Institution logo in the menu',
            static function (TwigEnvironmentEvent $event) use ($shell): void {
                if ($shell->isAccepted()) {
                    $event->getTwigEnvironment()->addGlobal(self::LOGO, Institution::logo());
                }
            }
        ), self::PRIORITY);
    }
}
