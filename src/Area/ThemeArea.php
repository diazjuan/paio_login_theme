<?php

/**
 * One part of the theme, for example the sidebar or the top bar.
 *
 * Bootstrap lists the areas and subscribes them only while the theme is active, so an area does
 * not check the state itself.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;

interface ThemeArea
{
    /**
     * Register the listeners of this area. Wrap each one with Guard::listener(), or use
     * ScreenAssets, which does it.
     *
     * @param EventDispatcherInterface $dispatcher OpenEMR dispatcher.
     */
    public function subscribe(EventDispatcherInterface $dispatcher): void;
}
