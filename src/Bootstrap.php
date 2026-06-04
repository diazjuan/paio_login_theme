<?php

/**
 * Bootstrap class for the PAHO OPS Login Theme module.
 *
 * Subscribes to two OpenEMR core events to restyle the login page without
 * touching core files:
 *   - TwigEnvironmentEvent::EVENT_CREATED  -> register this module's template dir
 *   - TemplatePageEvent::RENDER_EVENT      -> on the login page, swap to the
 *     module template and lock the OPS logo + stylesheet.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme;

use OpenEMR\Events\Core\TemplatePageEvent;
use OpenEMR\Events\Core\TwigEnvironmentEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class Bootstrap
{
    /** Page name fired by interface/login/login.php (used to filter the event). */
    private const LOGIN_PAGE_NAME = 'login/login.php';

    /** Module template (relative to the prepended template path) used for login. */
    private const LOGIN_TEMPLATE = 'login/paho_ops_login.html.twig';

    /** @var EventDispatcherInterface */
    private $eventDispatcher;

    /**
     * Deployed module directory name under custom_modules/.
     *
     * Derived at runtime rather than hardcoded: a staging checkout may use a
     * different folder name than the repo, and a hardcoded value would produce
     * 404s for the bundled CSS/logo. __DIR__ is the src/ folder, so its parent's
     * basename is the real module directory.
     *
     * @var string
     */
    private $moduleDirectoryName;

    public function __construct(EventDispatcherInterface $eventDispatcher)
    {
        $this->eventDispatcher = $eventDispatcher;
        $this->moduleDirectoryName = basename(dirname(__DIR__));
    }

    /**
     * Register event listeners with the dispatcher.
     *
     * @return void
     */
    public function subscribeToEvents(): void
    {
        $this->eventDispatcher->addListener(
            TwigEnvironmentEvent::EVENT_CREATED,
            [$this, 'registerTwigTemplates']
        );
        $this->eventDispatcher->addListener(
            TemplatePageEvent::RENDER_EVENT,
            [$this, 'onTemplatePage']
        );
    }

    /**
     * Add this module's templates directory to the Twig loader so the login
     * template can be resolved by name.
     *
     * @param TwigEnvironmentEvent $event
     * @return void
     */
    public function registerTwigTemplates(TwigEnvironmentEvent $event): void
    {
        $templatesPath = $GLOBALS['fileroot']
            . '/interface/modules/custom_modules/'
            . $this->moduleDirectoryName . '/templates';

        try {
            $event->getTwigEnvironment()->getLoader()->prependPath($templatesPath);
        } catch (\Exception $e) {
            // A failed path registration would make the login template
            // unresolvable; log and fall back to the core login page.
            error_log('[PAHO OPS Login Theme] Twig path registration failed: ' . $e->getMessage());
        }
    }

    /**
     * On the login page only, switch to the module template and inject the
     * locked OPS branding (logo URL + stylesheet URL). Existing twig variables
     * are preserved because setTwigVariables() merges.
     *
     * @param TemplatePageEvent $event
     * @return void
     */
    public function onTemplatePage(TemplatePageEvent $event): void
    {
        if ($event->getPageName() !== self::LOGIN_PAGE_NAME) {
            return;
        }

        $event->setTwigTemplate(self::LOGIN_TEMPLATE);
        $event->setTwigVariables([
            'pahoLoginCssUrl' => $this->publicAssetUrl('css/login.css'),
            // Lock the OPS logo regardless of per-site logo-manager settings.
            'primaryLogo' => $this->publicAssetUrl('img/ops-logo.png'),
            'displayPrimaryLogo' => true,
        ]);
    }

    /**
     * Build a web URL for a file under this module's public/ directory.
     *
     * @param string $relativePath Path under public/, e.g. "css/login.css".
     * @return string Absolute web path honoring the install's webroot.
     */
    private function publicAssetUrl(string $relativePath): string
    {
        $webroot = $GLOBALS['webroot'] ?? '';
        return $webroot
            . '/interface/modules/custom_modules/'
            . $this->moduleDirectoryName
            . '/public/' . $relativePath;
    }
}
