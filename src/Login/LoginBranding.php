<?php

/**
 * Login page with the logo and colors of the institution or, without a logo, the one of the OPS. Works with the theme on or off.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Login;

use OpenEMR\Events\Core\TemplatePageEvent;
use OpenEMR\Events\Core\TwigEnvironmentEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\Institution\Institution;
use OpenEMR\Modules\PahoLoginTheme\Theme\ScreenAssets;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class LoginBranding
{
    /** Page name fired by interface/login/login.php (used to filter the event). */
    private const LOGIN_PAGE_NAME = 'login/login.php';

    /** Module template, relative to templates/. */
    private const LOGIN_TEMPLATE = 'login/paho_ops_login.html.twig';

    /** True once Twig can find LOGIN_TEMPLATE. Without it the page must stay on the core template. */
    private bool $templateAvailable = false;

    /**
     * @param EventDispatcherInterface $dispatcher OpenEMR dispatcher.
     */
    public function subscribe(EventDispatcherInterface $dispatcher): void
    {
        $dispatcher->addListener(
            TwigEnvironmentEvent::EVENT_CREATED,
            Guard::listener('Login templates', $this->registerTemplates(...))
        );
        $dispatcher->addListener(
            TemplatePageEvent::RENDER_EVENT,
            Guard::listener('Login page', $this->brandLoginPage(...))
        );
    }

    private function registerTemplates(TwigEnvironmentEvent $event): void
    {
        $event->getTwigEnvironment()->getLoader()->prependPath(ModuleInfo::directory() . '/templates');
        $this->templateAvailable = true;
    }

    /**
     * Switch the login page to the module template and give it the logos. Other template variables
     * are kept because setTwigVariables() merges.
     */
    private function brandLoginPage(TemplatePageEvent $event): void
    {
        if ($event->getPageName() !== self::LOGIN_PAGE_NAME || !$this->templateAvailable) {
            return;
        }
        $event->setTwigVariables([
            'pahoLoginCssUrl' => ScreenAssets::url('css/login.css'),
            // Without a logo of the institution: the OPS logo, whatever the logo settings of OpenEMR say.
            'primaryLogo' => ScreenAssets::url('img/ops-logo.png'),
            'displayPrimaryLogo' => true,
            'paioInstitutionLogo' => Institution::logo(),
            'paioColorsUrl' => Institution::colorsUrl(),
        ]);
        $event->setTwigTemplate(self::LOGIN_TEMPLATE);
    }
}
