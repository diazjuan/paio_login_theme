<?php

/**
 * Texts of the module in the language of the session.
 *
 * A translation stored in OpenEMR wins, so a site can change a text in its own language tables.
 * Without one, Spanish comes from translations/es/. These files are read on each request, so the
 * texts are there after the module files are copied, with no install step.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\I18n;

use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;

final class Translator
{
    /** Result of $isSpanish, kept because it costs a query. */
    private ?bool $spanish = null;

    /**
     * @param array<string, string>    $spanishTexts English source => Spanish text.
     * @param \Closure(string): string $openEmr      OpenEMR translation; returns the source when it has none.
     * @param \Closure(): bool         $isSpanish    True when the session language is a Spanish one.
     */
    public function __construct(
        private readonly array $spanishTexts,
        private readonly \Closure $openEmr,
        private readonly \Closure $isSpanish
    ) {
    }

    /** @return self Translator for the current request. interface/globals.php must have run. */
    public static function fromOpenEmr(): self
    {
        return new self(
            self::readSpanishTexts(ModuleInfo::directory() . '/translations/es'),
            static fn(string $english): string => xl($english),
            self::sessionIsSpanish(...)
        );
    }

    /**
     * Translate one text. The result is not escaped: use text() or attr() when printing it.
     *
     * @param string $english Source text, without quotes or apostrophes, which xl() would change.
     * @return string Translation, or the source text when there is none.
     */
    public function translate(string $english): string
    {
        $stored = ($this->openEmr)($english);
        if ($stored !== $english || !isset($this->spanishTexts[$english])) {
            return $stored;
        }
        $this->spanish ??= ($this->isSpanish)();
        return $this->spanish ? $this->spanishTexts[$english] : $stored;
    }

    /**
     * Join the translation files of all areas.
     *
     * @param string $directory Folder with files that return [English => Spanish].
     * @return array<string, string>
     */
    public static function readSpanishTexts(string $directory): array
    {
        $texts = [];
        foreach (glob($directory . '/*.php') ?: [] as $file) {
            $texts += require $file;
        }
        return $texts;
    }

    private static function sessionIsSpanish(): bool
    {
        $language = SessionWrapperFactory::getInstance()->getActiveSession()->get('language_choice');
        if (empty($language) || !empty($GLOBALS['disable_translation'])) {
            return false;
        }
        // By name: in OpenEMR the code of Spanish (Latin American) is "el", the code of Greek.
        $row = sqlQueryNoLog('SELECT lang_description FROM lang_languages WHERE lang_id = ?', [$language]);
        return is_array($row) && str_starts_with((string)($row['lang_description'] ?? ''), 'Spanish');
    }
}
