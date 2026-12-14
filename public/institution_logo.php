<?php

/**
 * Saves or removes the logo of the institution, for the PAIO Theme section of Config. See LogoEndpoint.
 *
 * globals.php refuses a request without a valid session. Only users who can open Config may change
 * the logo.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Csrf\CsrfUtils;
use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Institution\Logo;
use OpenEMR\Modules\PahoLoginTheme\Institution\LogoEndpoint;

require_once dirname(__DIR__, 4) . '/globals.php';

// With the module disabled OpenEMR does not load its classes.
if (!class_exists(LogoEndpoint::class)) {
    http_response_code(404);
    exit;
}

$endpoint = new LogoEndpoint(
    Logo::ofSite(),
    (bool)AclMain::aclCheckCore('admin', 'super'),
    static fn(string $token): bool => CsrfUtils::verifyCsrfToken($token, SessionWrapperFactory::getInstance()->getActiveSession()),
    Translator::fromOpenEmr()->translate(...)
);
[$status, $answer] = $endpoint->answer((string)($_SERVER['REQUEST_METHOD'] ?? ''), $_POST, $_FILES);
http_response_code($status);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode($answer, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
