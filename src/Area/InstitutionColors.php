<?php

/**
 * Colors of the institution on every screen. Adds nothing while the shipped colors are in use.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Events\Core\StyleFilterEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Institution\Institution;
use OpenEMR\Modules\PahoLoginTheme\Theme\Screen;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class InstitutionColors implements ThemeArea
{
    public function subscribe(EventDispatcherInterface $dispatcher): void
    {
        $dispatcher->addListener(StyleFilterEvent::EVENT_NAME, Guard::listener(
            'Institution colors',
            static function (StyleFilterEvent $event): void {
                $script = (string)$event->getContextArgument(StyleFilterEvent::CONTEXT_ARGUMENT_SCRIPT_NAME);
                if (Screen::fromScriptName($script, (string)($GLOBALS['webroot'] ?? '')) === Screen::Outside) {
                    return;
                }
                $url = Institution::colorsUrl();
                if ($url !== null) {
                    $event->setStyles([...$event->getStyles(), $url]);
                }
            }
        ));
    }
}
