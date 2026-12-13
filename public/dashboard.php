<?php

/**
 * Page of the Clinical Dashboard, shown in a tab of the main screen. It holds no clinical data: the
 * browser asks dashboard_card.php for each card.
 *
 * globals.php refuses a request without a valid session.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

use OpenEMR\Common\Csrf\CsrfUtils;
use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Core\Header;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Cards;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardPage;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\View;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Theme\ThemeStateReader;

require_once dirname(__DIR__, 4) . '/globals.php';

// With the module disabled OpenEMR does not load its classes.
if (!class_exists(ThemeStateReader::class)) {
    http_response_code(404);
    exit;
}

$translator = Translator::fromOpenEmr();
try {
    if (!ThemeStateReader::read()->isDashboardActive()) {
        http_response_code(404);
        echo text($translator->translate('The dashboard is off.'));
        exit;
    }
    $session = SessionWrapperFactory::getInstance()->getActiveSession();
    $page = new DashboardPage(Cards::all(), new View($translator));
    echo $page->render(
        (string)Header::setupHeader([], false),
        CsrfUtils::collectCsrfToken($session),
        (string)$session->get('language_direction')
    );
} catch (\Throwable $e) {
    Guard::log('Dashboard page', $e);
    http_response_code(500);
    echo text($translator->translate('The dashboard could not be loaded. The other tabs work.'));
}
