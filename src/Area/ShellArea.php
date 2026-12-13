<?php

/**
 * One part of the new main screen: sidebar, top bar, tab strip, menu groups or quick actions.
 *
 * These parts are used together or not at all. If one fails, the user gets the complete standard
 * main screen. Bootstrap lists them and subscribes them only while the theme is active.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

interface ShellArea
{
    /**
     * Name the files of this area with $shell->requireFiles() and register its listeners, if any.
     *
     * A listener for the main screen must do nothing when $shell->isAccepted() is false. Wrap it
     * with Guard::listener().
     *
     * @param EventDispatcherInterface $dispatcher OpenEMR dispatcher.
     * @param ShellTemplates           $shell      Shared by all areas of the request.
     */
    public function subscribe(EventDispatcherInterface $dispatcher, ShellTemplates $shell): void;
}
