<?php

/**
 * Requests of the dashboard page: token, permission, user, errors and changes.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardEndpoint;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\Cards;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardWithActions;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\CardZone;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardPage;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\DashboardUser;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\RequestRefused;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\ScreenLink;
use OpenEMR\Modules\PahoLoginTheme\Dashboard\View;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;

require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/Support/twig.php';

/** Card that shows the user in the content of the appointments card, and records its changes. */
final class FakeCard implements CardWithActions
{
    /** @var string[] */
    public array $changes = [];

    public function __construct(private readonly string $id, private readonly CardZone $zone, private readonly bool $allowed, private readonly ?\Throwable $error = null)
    {
    }

    public function id(): string
    {
        return $this->id;
    }

    public function zone(): CardZone
    {
        return $this->zone;
    }

    public function title(): string
    {
        return 'Appointments Today';
    }

    public function icon(): string
    {
        return 'fa-house';
    }

    public function link(): ?ScreenLink
    {
        return $this->zone === CardZone::Counters ? new ScreenLink('/a.php?x=1&y=2', 'cal') : null;
    }

    public function isAllowed(): bool
    {
        return $this->allowed;
    }

    public function template(): string
    {
        return 'appointments.html.twig';
    }

    public function values(DashboardUser $user): array
    {
        return $this->error === null ? ['date' => "$user->id $user->name", 'rows' => [], 'total' => 0] : throw $this->error;
    }

    public function act(DashboardUser $user, string $action, int $item): void
    {
        if ($item === 9) {
            throw new RequestRefused(403, 'item of another user');
        }
        $this->changes[] = "$user->id $action $item";
    }
}

$open = new FakeCard('open', CardZone::Panels, true);
$cards = new Cards([
    $open,
    new FakeCard('closed', CardZone::Panels, false),
    new FakeCard('broken', CardZone::Panels, true, new \RuntimeException('patient Ana')),
    new FakeCard('number', CardZone::Counters, true),
]);
$view = new View(Translator::fromOpenEmr());
$endpoint = new CardEndpoint($cards, $view, static fn(string $token): bool => $token === 'good', DashboardUser::fromSession(...));
SessionWrapperFactory::$values = ['authUserID' => '7', 'authUser' => 'doctor'];
$ask = static fn(array $fields, string $method = 'POST'): array => $endpoint->answer($method, [...['csrf_token_form' => 'good'], ...$fields]);

[$status, $answer] = $ask(['card' => 'open', 'user' => '1', 'user_id' => '1', 'authUserID' => '1', 'provider_id' => '1']);
check($status === 200 && str_contains($answer['html'], '7 doctor'), 'the user comes from the session and not from the request');
check(str_contains($answer['html'], 'No tiene citas para hoy'), 'an empty card says so in Spanish');
check($ask(['card' => 'closed']) === [403, ['error' => 403]], 'a card without permission gives 403');
check($ask(['card' => 'closed', 'action' => 'done', 'item' => '1'])[0] === 403, 'and so does a change of it');
check($ask(['card' => 'other'])[0] === 404 && $ask(['card' => ['open']])[0] === 404 && $ask([])[0] === 404, 'an unknown card gives 404');
check($ask(['card' => 'open'], 'GET')[0] === 405, 'only POST is answered');
foreach (['bad', '', ['good']] as $token) {
    check($ask(['card' => 'open', 'csrf_token_form' => $token])[0] === 403, 'wrong token ' . json_encode($token));
}
$log = captureLog(static function () use ($ask): void {
    check($ask(['card' => 'broken']) === [500, ['error' => 500]], 'an error gives 500');
});
check(substr_count($log, '[PAIO Theme] Dashboard card failed: RuntimeException') === 1 && !str_contains($log, 'Ana'), 'it is logged without its message');

check($ask(['card' => 'open', 'action' => 'done', 'item' => '5']) === [200, ['done' => true]] && $open->changes === ['7 done 5'], 'a change reaches the card with the user of the session');
foreach (['0', '-1', '5x', '', ['5']] as $item) {
    check($ask(['card' => 'open', 'action' => 'done', 'item' => $item])[0] === 400, 'wrong item ' . json_encode($item));
}
check($ask(['card' => 'open', 'action' => 'done', 'item' => '9'])[0] === 403 && count($open->changes) === 1, 'the card can refuse an item');

SessionWrapperFactory::$values = [];
captureLog(static function () use ($ask): void {
    check($ask(['card' => 'open'])[0] === 500, 'without a user in the session no data is given');
});

$html = (new DashboardPage($cards, $view))->render('<meta name="from-openemr">', 'tok"en', 'ltr');
check(str_contains($html, '<meta name="from-openemr">') && str_contains($html, 'tok&quot;en') && !str_contains($html, 'tok"en'), 'the page has the header of OpenEMR and an escaped token');
check(substr_count($html, 'data-card=') === 3 && !str_contains($html, 'data-card="closed"'), 'the page has a frame for each allowed card');
check(strpos($html, 'paio-zone-counter') < strpos($html, 'paio-zone-panel'), 'counters come first');
check(str_contains($html, '<button type="button" data-path="/a.php?x=1&amp;y=2" data-tab="cal" class="paio-counter paio-counter-number"') && substr_count($html, '</button>') === substr_count($html, '<button'), 'a counter is one button');
check(str_contains($html, 'Panel clínico') && !str_contains($html, 'Ana'), 'the page is in Spanish and holds no data');
$html = (new DashboardPage(new Cards([$open]), $view))->render('', 't', 'rtl');
check(!str_contains($html, 'paio-zone-counter') && str_contains($html, 'dir="rtl"') && !str_contains($html, 'Ver todo'), 'a zone without cards and a missing link are left out');
