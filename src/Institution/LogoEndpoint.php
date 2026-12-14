<?php

/**
 * Answers the requests that save or remove the logo of the institution.
 *
 * Fields, sent with POST: "csrf_token_form", "action" (save or remove) and, to save, the file "logo".
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Institution;

use OpenEMR\Modules\PahoLoginTheme\Core\Guard;

final class LogoEndpoint
{
    /**
     * @param Logo                     $logo            Logo to change.
     * @param bool                     $isAdministrator True when the user may change Config.
     * @param \Closure(string): bool   $isToken         Checks the token of the form.
     * @param \Closure(string): string $translate       Translates an English text. Not escaped.
     */
    public function __construct(
        private readonly Logo $logo,
        private readonly bool $isAdministrator,
        private readonly \Closure $isToken,
        private readonly \Closure $translate
    ) {
    }

    /**
     * @param string              $method Request method.
     * @param array<mixed>        $fields As in $_POST.
     * @param array<mixed>        $files  As in $_FILES.
     * @return array{int, array{message: string, logo?: string|null}} Status code and answer. "logo" is
     *         the new address for the img element and is there only after a change.
     */
    public function answer(string $method, array $fields, array $files): array
    {
        if ($method !== 'POST') {
            return $this->message(405, 'The logo could not be changed.');
        }
        $token = $fields['csrf_token_form'] ?? null;
        if (!$this->isAdministrator || !is_string($token) || !($this->isToken)($token)) {
            return $this->message(403, 'The logo could not be changed. Log in again as administrator.');
        }
        try {
            return match ($fields['action'] ?? null) {
                'save' => $this->save($files['logo'] ?? null),
                'remove' => $this->remove(),
                default => $this->message(400, 'The logo could not be changed.'),
            };
        } catch (LogoRefused $e) {
            return $this->message(422, $e->getMessage());
        } catch (\Throwable $e) {
            Guard::log('Change of the institution logo', $e);
            return $this->message(500, 'The logo could not be changed.');
        }
    }

    private function save(mixed $file): array
    {
        $error = is_array($file) ? ($file['error'] ?? null) : null;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new LogoRefused(LogoRefused::TOO_LARGE);
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)) {
            return $this->message(400, 'Choose a file first.');
        }
        // One byte more than allowed, so save() can tell that a file is too large.
        $content = file_get_contents($file['tmp_name'], false, null, 0, Logo::MAX_BYTES + 1);
        if ($content === false) {
            throw new \RuntimeException('The uploaded file cannot be read');
        }
        $this->logo->save($content);
        return $this->changed('The logo was saved. Log in again to see it in the menu.');
    }

    private function remove(): array
    {
        $this->logo->remove();
        return $this->changed('The logo was removed. Log in again to see the change in the menu.');
    }

    private function changed(string $english): array
    {
        [$status, $answer] = $this->message(200, $english);
        return [$status, $answer + ['logo' => $this->logo->dataAddress()]];
    }

    private function message(int $status, string $english): array
    {
        return [$status, ['message' => ($this->translate)($english)]];
    }
}
