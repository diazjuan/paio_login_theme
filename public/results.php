<?php

/**
 * Page with the results that wait for the review of the logged-in user, shown in a tab of the main
 * screen. It holds no clinical data: the browser asks dashboard_card.php for the list.
 *
 * No OpenEMR screen lists the same results: the review screen shows one patient only, and Electronic
 * Reports shows all doctors until a filter is sent with POST and needs another permission.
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
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Card\ResultsCard;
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
    $cards = Cards::results();
    if ($cards->allowed() === []) {
        http_response_code(403);
        echo text($translator->translate('You do not have permission for this page.'));
        exit;
    }
    $session = SessionWrapperFactory::getInstance()->getActiveSession();
    $page = new DashboardPage($cards, new View($translator), ResultsCard::TITLE);
    echo $page->render(
        (string)Header::setupHeader([], false),
        CsrfUtils::collectCsrfToken($session),
        (string)$session->get('language_direction')
    );
} catch (\Throwable $e) {
    Guard::log('Page of results to review', $e);
    http_response_code(500);
    echo text($translator->translate('This page could not be loaded. The other tabs work.'));
}
