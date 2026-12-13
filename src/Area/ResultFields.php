<?php

/**
 * Makes fields with clinical values wide enough for the value, on the screens that cut them.
 *
 * Each file belongs to a few OpenEMR scripts and loads on no other page. The stylesheets hold sizes and
 * no colours, so they load with every OpenEMR theme, unlike the styles of InnerScreens.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Events\Core\ScriptFilterEvent;
use OpenEMR\Events\Core\StyleFilterEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Theme\ScreenAssets;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class ResultFields implements ThemeArea
{
    /** Files under public/ for each OpenEMR script, given as path below the web root. */
    private const FILES = [
        '/interface/orders/orders_results.php' => ['css/results-review.css', 'js/full-values.js', 'js/results-review.js'],
        '/interface/patient_file/summary/add_edit_issue.php' => ['css/clinical-fields.css', 'js/full-values.js'],
        '/interface/patient_file/encounter/view_form.php' => ['css/clinical-fields.css'],
        '/interface/patient_file/encounter/load_form.php' => ['css/clinical-fields.css'],
    ];

    public function subscribe(EventDispatcherInterface $dispatcher): void
    {
        $dispatcher->addListener(StyleFilterEvent::EVENT_NAME, Guard::listener(
            'Result fields styles',
            static function (StyleFilterEvent $event): void {
                $script = $event->getContextArgument(StyleFilterEvent::CONTEXT_ARGUMENT_SCRIPT_NAME);
                $event->setStyles([...$event->getStyles(), ...self::urls($script, '.css')]);
            }
        ));
        $dispatcher->addListener(ScriptFilterEvent::EVENT_NAME, Guard::listener(
            'Result fields scripts',
            static function (ScriptFilterEvent $event): void {
                $script = $event->getContextArgument(ScriptFilterEvent::CONTEXT_ARGUMENT_SCRIPT_NAME);
                $event->setScripts([...$event->getScripts(), ...self::urls($script, '.js')]);
            }
        ));
    }

    /**
     * Files of one page.
     *
     * @param string $scriptName Web path of the running script, as in $_SERVER['SCRIPT_NAME'].
     * @param string $webRoot    OpenEMR web root, empty when installed at the top of the site.
     * @return string[] Paths under public/, empty for a page that needs none.
     */
    public static function filesFor(string $scriptName, string $webRoot): array
    {
        $path = $webRoot !== '' && str_starts_with($scriptName, $webRoot . '/')
            ? substr($scriptName, strlen($webRoot))
            : $scriptName;
        return self::FILES[$path] ?? [];
    }

    /** Web addresses of the files of a page that end with $type. */
    private static function urls(mixed $scriptName, string $type): array
    {
        $files = self::filesFor((string)$scriptName, (string)($GLOBALS['webroot'] ?? ''));
        return array_map(ScreenAssets::url(...), array_values(array_filter(
            $files,
            static fn(string $file): bool => str_ends_with($file, $type)
        )));
    }
}
