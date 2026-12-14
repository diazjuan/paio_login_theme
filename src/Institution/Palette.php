<?php

/**
 * Colors of the theme made from the two colors of an institution.
 *
 * Holds values only: it reads no file, no database and no global. Text on the menu and on buttons
 * always gets a contrast of at least 4.5 to 1, the minimum of WCAG 2.1 level AA. A color that is too
 * light for that is darkened where text lies on it.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Institution;

final class Palette
{
    /** Same values as --paio-nav-bg and --paio-primary in css/variables.css. */
    public const DEFAULT_MENU = '#0D204A';
    public const DEFAULT_ACCENT = '#1F5FD0';

    private const MIN_TEXT_CONTRAST = 4.5;

    /** Below this contrast the active entry cannot be told apart from the menu around it. */
    private const MIN_ACTIVE_CONTRAST = 1.25;

    /** A color reaches black or white after this many steps. */
    private const STEPS = 20;

    private const WHITE = [255, 255, 255];
    private const BLACK = [0, 0, 0];

    /**
     * @param array{int, int, int} $menu   Red, green and blue, 0 to 255.
     * @param array{int, int, int} $accent Same form.
     */
    private function __construct(private readonly array $menu, private readonly array $accent)
    {
    }

    /**
     * @param string|null $menu   Background of the menu, as #RRGGBB. The # is optional.
     * @param string|null $accent Buttons and highlights, same form.
     * @return self|null Null when both are the colors that ship with the theme, so nothing has to
     *                   change. A missing or invalid color counts as the shipped one.
     */
    public static function fromColors(?string $menu, ?string $accent): ?self
    {
        $shipped = [self::parse(self::DEFAULT_MENU), self::parse(self::DEFAULT_ACCENT)];
        $chosen = [self::parse($menu) ?? $shipped[0], self::parse($accent) ?? $shipped[1]];
        return $chosen === $shipped ? null : new self(...$chosen);
    }

    /** @return string Both colors as RRGGBB-RRGGBB, for the address of the stylesheet. */
    public function key(): string
    {
        return ltrim(self::hex($this->menu), '#') . '-' . ltrim(self::hex($this->accent), '#');
    }

    /** @return string Style rule that replaces the colors of variables.css and login.css. */
    public function css(): string
    {
        $css = ":root {\n";
        foreach ([...$this->menuColors(), ...$this->pageColors(), ...$this->loginColors()] as $name => $value) {
            $css .= "    $name: $value;\n";
        }
        return $css . "}\n";
    }

    /** @return array<string, string> */
    private function menuColors(): array
    {
        $text = self::contrast(self::WHITE, $this->menu) >= self::MIN_TEXT_CONTRAST ? self::WHITE : self::BLACK;
        $opposite = $text === self::WHITE ? self::BLACK : self::WHITE;
        $hover = self::mix($this->menu, $text, 0.1);
        if (self::contrast($hover, $text) < self::MIN_TEXT_CONTRAST) {
            $hover = self::mix($this->menu, $opposite, 0.1);
        }
        return [
            '--paio-nav-bg' => self::hex($this->menu),
            '--paio-nav-text' => self::hex($text),
            '--paio-nav-text-muted' => self::hex(self::mix($this->menu, $text, 0.75)),
            '--paio-nav-text-disabled' => self::hex(self::mix($this->menu, $text, 0.5)),
            '--paio-nav-active-bg' => self::hex($this->activeEntry($text, $opposite)),
            '--paio-nav-hover-bg' => self::hex($hover),
            '--paio-nav-line' => self::hex(self::mix($this->menu, $text, 0.2)),
            '--paio-nav-accent' => self::hex(self::mix($this->accent, $text, 0.25)),
            '--paio-nav-focus' => self::hex(self::mix($this->accent, $text, 0.6)),
        ];
    }

    /** The accent color, or a lighter or darker menu color when the accent is too close to the menu. */
    private function activeEntry(array $text, array $opposite): array
    {
        $choices = [$this->accent, self::mix($this->menu, $text, 0.25), self::mix($this->menu, $opposite, 0.25)];
        foreach ($choices as $choice) {
            $active = self::readable($choice, $text, $opposite);
            if (self::contrast($active, $this->menu) >= self::MIN_ACTIVE_CONTRAST) {
                break;
            }
        }
        return $active;
    }

    /** @return array<string, string> */
    private function pageColors(): array
    {
        $primary = $this->primary();
        $soft = self::hex(self::mix($primary, self::WHITE, 0.88));
        return [
            '--paio-primary' => self::hex($primary),
            '--paio-primary-hover' => self::hex(self::mix($primary, self::BLACK, 0.15)),
            '--paio-primary-active' => self::hex(self::mix($primary, self::BLACK, 0.28)),
            '--paio-focus-ring' => 'rgba(' . implode(', ', $primary) . ', 0.45)',
            '--paio-canvas' => self::hex(self::mix($primary, self::WHITE, 0.95)),
            '--paio-row-selected' => $soft,
            '--paio-section' => self::hex(self::mix($primary, self::WHITE, 0.85)),
            '--paio-table-head' => self::hex(self::mix($primary, self::WHITE, 0.91)),
            '--paio-appointments' => self::hex($primary),
            '--paio-appointments-bg' => self::hex(self::mix($primary, self::WHITE, 0.91)),
            '--paio-appointments-circle' => self::hex(self::mix($primary, self::WHITE, 0.8)),
        ];
    }

    /** @return array<string, string> The band holds the white OPS logo, so a light menu color is darkened. */
    private function loginColors(): array
    {
        $primary = self::hex($this->primary());
        return [
            '--paho-band-blue' => self::hex(self::readable($this->menu, self::WHITE, self::BLACK)),
            '--paho-button-blue' => $primary,
            '--paho-accent-blue' => $primary,
        ];
    }

    /** @return array{int, int, int} The accent color, dark enough for white text. */
    private function primary(): array
    {
        return self::readable($this->accent, self::WHITE, self::BLACK);
    }

    /** Move $color toward $opposite in small steps until $text can be read on it. */
    private static function readable(array $color, array $text, array $opposite): array
    {
        for ($step = 0; $step < self::STEPS; $step++) {
            $result = self::mix($color, $opposite, $step / self::STEPS);
            if (self::contrast($result, $text) >= self::MIN_TEXT_CONTRAST) {
                return $result;
            }
        }
        return $opposite;
    }

    /** @param float $part Share of $second, 0 to 1. */
    private static function mix(array $first, array $second, float $part): array
    {
        return array_map(static fn(int $a, int $b): int => (int)round($a + ($b - $a) * $part), $first, $second);
    }

    /** @return float Contrast ratio of WCAG 2.1, from 1 to 21. */
    public static function contrast(array $first, array $second): float
    {
        $values = [self::luminance($first), self::luminance($second)];
        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    /** Relative luminance as WCAG 2.1 defines it; the numbers come from there. */
    private static function luminance(array $color): float
    {
        [$red, $green, $blue] = array_map(static function (int $value): float {
            $part = $value / 255;
            return $part <= 0.04045 ? $part / 12.92 : (($part + 0.055) / 1.055) ** 2.4;
        }, $color);
        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    /** @return array{int, int, int}|null Null when $color is not #RRGGBB. */
    public static function parse(?string $color): ?array
    {
        if (preg_match('/^#?([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/iD', trim((string)$color), $found) !== 1) {
            return null;
        }
        return array_map(hexdec(...), array_slice($found, 1));
    }

    private static function hex(array $color): string
    {
        return sprintf('#%02X%02X%02X', ...$color);
    }
}
