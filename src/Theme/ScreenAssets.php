<?php

/**
 * Adds module stylesheets and scripts to the pages that use the shared OpenEMR header.
 *
 * OpenEMR prints module styles after its own theme stylesheet, and accepts only files that exist
 * under interface/modules.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Theme;

use OpenEMR\Events\Core\ScriptFilterEvent;
use OpenEMR\Events\Core\StyleFilterEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class ScreenAssets
{
    /**
     * Load stylesheets on one kind of page.
     *
     * @param EventDispatcherInterface $dispatcher OpenEMR dispatcher.
     * @param string                   $area       Area name shown in the log.
     * @param Screen                   $screen     Page kind that gets the files.
     * @param string[]                 $files      Paths under public/, in load order.
     */
    public static function addStyles(EventDispatcherInterface $dispatcher, string $area, Screen $screen, array $files): void
    {
        $dispatcher->addListener(StyleFilterEvent::EVENT_NAME, Guard::listener(
            $area . ' styles',
            static function (StyleFilterEvent $event) use ($screen, $files): void {
                if (self::screenOf($event->getContextArgument(StyleFilterEvent::CONTEXT_ARGUMENT_SCRIPT_NAME)) === $screen) {
                    $event->setStyles([...$event->getStyles(), ...array_map(self::url(...), $files)]);
                }
            }
        ));
    }

    /**
     * Load scripts on one kind of page. Parameters as in addStyles(). The scripts run in the page
     * head, after jQuery and before the body exists.
     *
     * @param string[] $files Paths under public/, in load order.
     */
    public static function addScripts(EventDispatcherInterface $dispatcher, string $area, Screen $screen, array $files): void
    {
        $dispatcher->addListener(ScriptFilterEvent::EVENT_NAME, Guard::listener(
            $area . ' scripts',
            static function (ScriptFilterEvent $event) use ($screen, $files): void {
                if (self::screenOf($event->getContextArgument(ScriptFilterEvent::CONTEXT_ARGUMENT_SCRIPT_NAME)) === $screen) {
                    $event->setScripts([...$event->getScripts(), ...array_map(self::url(...), $files)]);
                }
            }
        ));
    }

    /**
     * Web address of a file under public/.
     *
     * The address carries the module version and the file time, so browsers fetch the file again
     * after an update.
     *
     * @param string $file Path under public/, for example "css/variables.css".
     * @throws \RuntimeException When the file does not exist.
     */
    public static function url(string $file): string
    {
        $path = ModuleInfo::directory() . '/public/' . $file;
        $modified = is_file($path) ? filemtime($path) : false;
        if ($modified === false) {
            throw new \RuntimeException('Missing module file public/' . $file);
        }
        return ModuleInfo::webPath() . '/public/' . $file . '?m=' . ModuleInfo::version() . '-' . $modified;
    }

    private static function screenOf(mixed $scriptName): Screen
    {
        return Screen::fromScriptName((string)$scriptName, (string)($GLOBALS['webroot'] ?? ''));
    }
}
