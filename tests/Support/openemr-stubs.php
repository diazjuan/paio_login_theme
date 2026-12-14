<?php

/**
 * Small stand-ins for the OpenEMR and Symfony classes the module uses, so tests run without them.
 * They keep only the methods the module calls.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace Symfony\Component\EventDispatcher {
    interface EventDispatcherInterface
    {
        public function addListener(string $eventName, callable $listener, int $priority = 0): void;

        public function dispatch(object $event, ?string $eventName = null): object;
    }
}

namespace OpenEMR\Events\Core {
    class TemplatePageEvent
    {
        public const CONTEXT_ARGUMENT_SCRIPT_NAME = 'script_name';
        public const RENDER_EVENT = 'events.core.page';

        public function __construct(private string $pageName, private array $context = [], private string $template = '', private array $variables = [])
        {
        }

        public function getPageName(): string
        {
            return $this->pageName;
        }

        public function getContextArgument($key)
        {
            return $this->context[$key] ?? null;
        }

        public function setTwigTemplate(string $template): self
        {
            $this->template = $template;
            return $this;
        }

        public function getTwigTemplate(): string
        {
            return $this->template;
        }

        public function setTwigVariables(array $variables): void
        {
            $this->variables = array_merge($this->variables, $variables);
        }

        public function getTwigVariables(): array
        {
            return $this->variables;
        }
    }

    class StyleFilterEvent extends TemplatePageEvent
    {
        public const EVENT_NAME = 'html.head.style.filter';
        private array $styles = [];

        public function getStyles(): array
        {
            return $this->styles;
        }

        public function setStyles(array $styles): self
        {
            $this->styles = $styles;
            return $this;
        }
    }

    class ScriptFilterEvent extends TemplatePageEvent
    {
        public const EVENT_NAME = 'html.head.script.filter';
        private array $scripts = [];

        public function getScripts(): array
        {
            return $this->scripts;
        }

        public function setScripts(array $scripts): self
        {
            $this->scripts = $scripts;
            return $this;
        }
    }

    class TwigEnvironmentEvent
    {
        public const EVENT_CREATED = 'core.twig.environment.create';

        public function __construct(private readonly object $environment)
        {
        }

        public function getTwigEnvironment(): object
        {
            return $this->environment;
        }
    }
}

namespace OpenEMR\Menu {
    class MenuEvent
    {
        public const MENU_RESTRICT = 'menu.restrict';

        public function __construct(private array $menu = [])
        {
        }

        public function getMenu(): array
        {
            return $this->menu;
        }

        public function setMenu(array $menu): void
        {
            $this->menu = $menu;
        }
    }
}

namespace OpenEMR\Events\Globals {
    class GlobalsInitializedEvent
    {
        public const EVENT_HANDLE = 'globals.initialized';

        public function __construct(private readonly object $service)
        {
        }

        public function getGlobalsService(): object
        {
            return $this->service;
        }
    }
}

namespace OpenEMR\Services\Globals {
    class GlobalSetting
    {
        public const DATA_TYPE_BOOL = 'bool';
        public const DATA_TYPE_COLOR_CODE = 'color_code';
        public const DATA_TYPE_HTML_DISPLAY_SECTION = 'html_display_section';
        public const DATA_TYPE_OPTION_RENDER_CALLBACK = 'render_callback';

        /** @var array<string, mixed> */
        public array $options = [];

        public function __construct(public $label, public $dataType, public $default, public $description)
        {
        }

        public function addFieldOption($key, $option)
        {
            $this->options[$key] = $option;
        }
    }
}

namespace OpenEMR\Common\Session {
    /** Session in Spanish (Latin American), language 4 as in the OpenEMR tables. */
    class SessionWrapperFactory
    {
        /** @var array<string, mixed> Values of the session, set by the tests. */
        public static array $values = [];

        public static function getInstance(): self
        {
            return new self();
        }

        public function getActiveSession(): self
        {
            return $this;
        }

        public function get(string $key): mixed
        {
            return self::$values[$key] ?? ($key === 'language_choice' ? 4 : null);
        }

        public function set(string $key, mixed $value): void
        {
            self::$values[$key] = $value;
        }
    }
}

namespace OpenEMR\Modules\PahoLoginTheme\Tests {
    /** Dispatcher that calls listeners in the order they were added. */
    class FakeDispatcher implements \Symfony\Component\EventDispatcher\EventDispatcherInterface
    {
        /** @var array<string, list<callable>> */
        public array $listeners = [];

        public function addListener(string $eventName, callable $listener, int $priority = 0): void
        {
            $this->listeners[$eventName][] = $listener;
        }

        public function dispatch(object $event, ?string $eventName = null): object
        {
            foreach ($this->listeners[$eventName] ?? [] as $listener) {
                $listener($event);
            }
            return $event;
        }
    }

    /** Records what the module adds to Config. */
    class FakeGlobalsService
    {
        public array $sections = [];

        public function createSection(string $name): void
        {
            $this->sections[$name] = [];
        }

        public function appendToSection(string $section, string $key, object $setting): void
        {
            $this->sections[$section][$key] = $setting;
        }
    }
}

namespace {
    /** No stored translation: returns the source, as OpenEMR does. */
    function xl($constant)
    {
        return (string)$constant;
    }

    function sqlQueryNoLog($statement, $binds = false)
    {
        return ['lang_description' => 'Spanish (Latin American)'];
    }

    function text($text)
    {
        return htmlspecialchars((string)$text, ENT_NOQUOTES);
    }

    function attr($text)
    {
        return htmlspecialchars((string)$text, ENT_QUOTES);
    }
}
