<?php

/**
 * Answers the requests of the dashboard page: the content of one card, or one change made by it.
 *
 * Fields of a request, sent with POST: "card", "csrf_token_form" and, for a change, "action" and
 * "item". A CardWithMore also reads its position. Any other field is ignored, so a user sent by the browser has no effect.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

use OpenEMR\Modules\PahoLoginTheme\Core\Guard;

final class CardEndpoint
{
    /**
     * @param Cards                     $cards   All cards.
     * @param View                      $view    Templates.
     * @param \Closure(string): bool    $isToken True for the token of this session.
     * @param \Closure(): DashboardUser $user    Gives the user of the session.
     */
    public function __construct(
        private readonly Cards $cards,
        private readonly View $view,
        private readonly \Closure $isToken,
        private readonly \Closure $user
    ) {
    }

    /**
     * Never throws. An error is logged without its message, which could hold patient data.
     *
     * @param string               $method HTTP method.
     * @param array<string, mixed> $fields Fields sent with POST.
     * @return array{int, array<string, mixed>} HTTP status and the answer to send as JSON: "html"
     *         with the content, or "done" after a change, or "error" with the status.
     */
    public function answer(string $method, array $fields): array
    {
        try {
            if ($method !== 'POST') {
                throw new RequestRefused(405, 'not sent with POST');
            }
            if (!($this->isToken)(self::text($fields, 'csrf_token_form'))) {
                throw new RequestRefused(403, 'wrong token');
            }
            $card = $this->cards->require(self::text($fields, 'card'));
            return [200, array_key_exists('action', $fields) ? $this->act($card, $fields) : $this->content($card, $fields)];
        } catch (RequestRefused $e) {
            return [$e->status, ['error' => $e->status]];
        } catch (\Throwable $e) {
            Guard::logWithoutMessage('Dashboard card', $e);
            return [500, ['error' => 500]];
        }
    }

    /**
     * @param array<string, mixed> $fields
     * @return array{html: string}
     */
    private function content(DashboardCard $card, array $fields): array
    {
        $user = ($this->user)();
        $values = $card instanceof CardWithMore && array_key_exists(CardWithMore::FIELD, $fields)
            ? $card->moreValues($user, $fields)
            : $card->values($user);
        return ['html' => $this->view->render($card->template(), $values)];
    }

    /**
     * @param array<string, mixed> $fields
     * @return array{done: true}
     */
    private function act(DashboardCard $card, array $fields): array
    {
        $item = filter_var(self::text($fields, 'item'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$card instanceof CardWithActions || $item === false) {
            throw new RequestRefused(400, 'not a valid change');
        }
        $card->act(($this->user)(), self::text($fields, 'action'), $item);
        return ['done' => true];
    }

    /** @param array<string, mixed> $fields */
    private static function text(array $fields, string $name): string
    {
        return is_string($fields[$name] ?? null) ? $fields[$name] : '';
    }
}
