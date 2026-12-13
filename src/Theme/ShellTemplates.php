<?php

/**
 * Decides once per request if the main screen gets the module templates or the standard ones.
 *
 * All templates, stylesheets and scripts of the new main screen are accepted or rejected together,
 * so a standard menu never appears with sidebar styles. The decision is made when OpenEMR creates
 * Twig, before the page head is printed: every template under templates-shell/ is rendered once in
 * a separate Twig environment. On any problem nothing is changed and one line is logged.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Theme;

use OpenEMR\Common\Twig\TwigContainer;
use OpenEMR\Events\Core\ScriptFilterEvent;
use OpenEMR\Events\Core\StyleFilterEvent;
use OpenEMR\Events\Core\TwigEnvironmentEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Twig\Environment;
use Twig\TwigFilter;

final class ShellTemplates
{
    /** Runs after the listeners of other modules, so their filters and templates are in place. */
    private const PRIORITY = -1000;

    /** @var string[] Template names, relative to the folder. */
    private array $templates = [];

    /** @var string[] Paths under public/. */
    private array $styles = [];

    /** @var string[] Paths under public/. */
    private array $scripts = [];

    /** @var string[] Web addresses, known once accepted. */
    private array $styleUrls = [];

    /** @var string[] Web addresses, known once accepted. */
    private array $scriptUrls = [];

    /** Null until decided. */
    private ?bool $accepted = null;

    /**
     * @param string                   $directory Folder with the templates, absolute, no final slash.
     * @param \Closure(): Environment  $newTwig   Creates a Twig environment for the check. It must not
     *                                            raise TwigEnvironmentEvent.
     * @param \Closure(string): string $translate Translates an English text. Not escaped.
     */
    public function __construct(
        private readonly string $directory,
        private readonly \Closure $newTwig,
        private readonly \Closure $translate
    ) {
    }

    /** @return self Shell of the current request. interface/globals.php must have run. */
    public static function fromOpenEmr(): self
    {
        $translator = null;
        return new self(
            ModuleInfo::directory() . '/templates-shell',
            // Without a kernel the container raises no event.
            static fn(): Environment => (new TwigContainer())->getTwig(),
            static function (string $english) use (&$translator): string {
                $translator ??= Translator::fromOpenEmr();
                return $translator->translate($english);
            }
        );
    }

    /**
     * Name the files one area needs. If any file of any area is missing, all are rejected.
     *
     * @param string[] $templates Names relative to templates-shell/.
     * @param string[] $styles    Paths under public/, in load order.
     * @param string[] $scripts   Paths under public/, in load order.
     */
    public function requireFiles(array $templates = [], array $styles = [], array $scripts = []): void
    {
        $this->templates = [...$this->templates, ...$templates];
        $this->styles = [...$this->styles, ...$styles];
        $this->scripts = [...$this->scripts, ...$scripts];
    }

    /**
     * Register the listeners. Call it after every area has named its files.
     *
     * @param EventDispatcherInterface $dispatcher OpenEMR dispatcher.
     */
    public function subscribe(EventDispatcherInterface $dispatcher): void
    {
        $dispatcher->addListener(
            TwigEnvironmentEvent::EVENT_CREATED,
            Guard::listener('Main screen templates, standard menu used,', $this->useTemplates(...)),
            self::PRIORITY
        );
        $dispatcher->addListener(StyleFilterEvent::EVENT_NAME, Guard::listener(
            'Main screen styles',
            function (StyleFilterEvent $event): void {
                if ($this->isAcceptedAtPageHead()) {
                    $event->setStyles([...$event->getStyles(), ...$this->styleUrls]);
                }
            }
        ));
        $dispatcher->addListener(ScriptFilterEvent::EVENT_NAME, Guard::listener(
            'Main screen scripts',
            function (ScriptFilterEvent $event): void {
                if ($this->isAcceptedAtPageHead()) {
                    $event->setScripts([...$event->getScripts(), ...$this->scriptUrls]);
                }
            }
        ));
    }

    /**
     * @return bool True on the main screen when the module templates are in use. Ask inside a
     *              listener that runs after the page head, for example MenuEvent or RenderEvent.
     */
    public function isAccepted(): bool
    {
        return $this->accepted === true;
    }

    /** Use the standard main screen in this request. Has an effect only before the page head. */
    public function reject(): void
    {
        $this->accepted = false;
    }

    /** Without a decision at this point the head gets no sidebar styles, so no template may follow. */
    private function isAcceptedAtPageHead(): bool
    {
        $this->accepted ??= false;
        return $this->accepted;
    }

    private function useTemplates(TwigEnvironmentEvent $event): void
    {
        $screen = Screen::fromScriptName((string)($_SERVER['SCRIPT_NAME'] ?? ''), (string)($GLOBALS['webroot'] ?? ''));
        if ($screen !== Screen::Main || $this->accepted === false) {
            return;
        }
        $checked = $this->accepted === true;
        // Stays false if a line below throws.
        $this->accepted = false;
        if (!$checked) {
            $this->styleUrls = array_map(ScreenAssets::url(...), $this->styles);
            $this->scriptUrls = array_map(ScreenAssets::url(...), $this->scripts);
            $this->checkTemplates();
        }
        $this->connect($event->getTwigEnvironment());
        $this->accepted = true;
    }

    /** Add the filters and the folder to a Twig environment. Module templates win over the core ones. */
    private function connect(Environment $twig): void
    {
        $twig->addFilter(new TwigFilter('paio_xlt', fn(string $english): string => text(($this->translate)($english))));
        $twig->addFilter(new TwigFilter('paio_xla', fn(string $english): string => attr(($this->translate)($english))));
        $twig->getLoader()->prependPath($this->directory);
    }

    /**
     * Render every template once, outside the page.
     *
     * @throws \Throwable When a file is missing, does not compile, fails while it runs, or lacks a
     *                    part that the main screen looks for.
     */
    private function checkTemplates(): void
    {
        foreach ($this->templates as $name) {
            if (!is_file($this->directory . '/' . $name)) {
                throw new \RuntimeException('Missing module file templates-shell/' . $name);
            }
        }
        $twig = ($this->newTwig)();
        $core = clone $twig->getLoader();
        $this->connect($twig);
        foreach ($this->templateNames() as $name) {
            $html = $twig->render($name);
            $expected = $core->exists($name) ? self::blockIds($core->getSourceContext($name)->getCode()) : [];
            $missing = array_diff($expected, self::blockIds($html));
            if ($missing !== []) {
                throw new \RuntimeException($name . ' lacks ' . implode(', ', $missing));
            }
            if (substr_count($html, '<script') !== substr_count($html, '</script>')) {
                throw new \RuntimeException($name . ' is cut off');
            }
        }
    }

    /** @return string[] Every template in the folder, also those no area named, as Twig finds them all. */
    private function templateNames(): array
    {
        $names = [];
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($files as $file) {
            if ($file->getExtension() === 'twig') {
                $names[] = str_replace('\\', '/', substr($file->getPathname(), strlen($this->directory) + 1));
            }
        }
        sort($names);
        return $names;
    }

    /** @return string[] Ids of the Knockout templates that main.php uses by name. */
    private static function blockIds(string $html): array
    {
        preg_match_all('~<script type="text/html" id="([^"]+)"~', $html, $matches);
        return $matches[1];
    }
}
