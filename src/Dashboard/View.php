<?php

/**
 * Templates of the dashboard. Every value is escaped by Twig, unlike in the Twig of OpenEMR, where each
 * template has to do it.
 *
 * The filter "paio_t" translates an English text. Twig escapes its result.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

final class View
{
    private readonly Environment $twig;

    public function __construct(Translator $translator)
    {
        $loader = new FilesystemLoader(ModuleInfo::directory() . '/templates/dashboard');
        $this->twig = new Environment($loader, ['autoescape' => 'html', 'strict_variables' => true]);
        $this->twig->addFilter(new TwigFilter('paio_t', $translator->translate(...)));
    }

    /**
     * @param string               $template Name relative to templates/dashboard/.
     * @param array<string, mixed> $values   Not escaped.
     * @return string HTML.
     * @throws \Throwable When the template is missing or fails.
     */
    public function render(string $template, array $values): string
    {
        return $this->twig->render($template, $values);
    }
}
