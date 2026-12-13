<?php

/**
 * Content of one card of the dashboard or of the list of results, or one change made by it, as JSON.
 * See CardEndpoint.
 *
 * globals.php refuses a request without a valid session. It also opens the session for reading only,
 * so the requests of several cards do not wait for each other.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

use OpenEMR\Common\Csrf\CsrfUtils;
use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardEndpoint;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Cards;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\View;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Theme\ThemeStateReader;

require_once dirname(__DIR__, 4) . '/globals.php';

// With the module disabled OpenEMR does not load its classes.
if (!class_exists(ThemeStateReader::class) || !ThemeStateReader::read()->isDashboardActive()) {
    http_response_code(404);
    exit;
}

$endpoint = new CardEndpoint(
    Cards::ofAllPages(),
    new View(Translator::fromOpenEmr()),
    static fn(string $token): bool => CsrfUtils::verifyCsrfToken($token, SessionWrapperFactory::getInstance()->getActiveSession()),
    DashboardUser::fromSession(...)
);
[$status, $answer] = $endpoint->answer((string)($_SERVER['REQUEST_METHOD'] ?? ''), $_POST);
http_response_code($status);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
// Text that is not valid UTF-8 is replaced, so one bad name does not empty the whole card.
echo json_encode($answer, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
