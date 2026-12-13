<?php

/**
 * Reads OpenEMR menu entries without changing them. Every field may be missing, as custom menus and
 * other modules write entries by hand.
 *
 * As in the browser, an entry with the field "url" opens a screen and its children are not shown;
 * any other entry is a heading.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Menu;

final class MenuTree
{
    /** Deepest level read. The OpenEMR menus have 4; the limit stops a heading that contains itself. */
    private const MAX_DEPTH = 12;

    /** Value of a text field, empty when it is missing or not a text. */
    public static function text(mixed $entry, string $field): string
    {
        $value = self::fields($entry)[$field] ?? null;
        return is_string($value) ? $value : '';
    }

    /** True for a heading whose children can be read. */
    public static function isHeading(mixed $entry): bool
    {
        $fields = self::fields($entry);
        return !array_key_exists('url', $fields) && is_array($fields['children'] ?? null);
    }

    /** @return mixed[] Children of a heading, empty for anything else. */
    public static function children(mixed $entry): array
    {
        return self::isHeading($entry) ? array_values(self::fields($entry)['children']) : [];
    }

    /**
     * Every entry of a menu that is not a heading, in order, also those below headings.
     *
     * @param mixed[] $menu List of entries.
     * @return mixed[]
     * @throws \RuntimeException When headings are nested deeper than the limit.
     */
    public static function entries(array $menu): array
    {
        $level = $menu;
        $isDone = false;
        for ($depth = 0; $depth < self::MAX_DEPTH && !$isDone; $depth++) {
            $next = [];
            $isDone = true;
            foreach ($level as $entry) {
                if (self::isHeading($entry)) {
                    $next = [...$next, ...self::children($entry)];
                    $isDone = false;
                } else {
                    $next[] = $entry;
                }
            }
            $level = $next;
        }
        if (!$isDone) {
            throw new \RuntimeException('menu headings are nested too deep');
        }
        return $level;
    }

    /**
     * @param mixed[] $menu List of entries.
     * @return string[] Addresses of all entries, also those below headings.
     */
    public static function addresses(array $menu): array
    {
        return array_map(static fn(mixed $entry): string => self::text($entry, 'url'), self::entries($menu));
    }

    /**
     * Copy of an entry with one field changed. The original stays as it is.
     *
     * @param array|object $entry Entry as OpenEMR gives it.
     */
    public static function with(array|object $entry, string $field, mixed $value): array|object
    {
        if (is_array($entry)) {
            return [...$entry, $field => $value];
        }
        $copy = clone $entry;
        // A clone shares fields that OpenEMR passed by reference; removing the field first ends that.
        unset($copy->$field);
        $copy->$field = $value;
        return $copy;
    }

    /** @return array<string, mixed> Public fields of an entry, empty when it is not an array or object. */
    public static function fields(mixed $entry): array
    {
        return is_array($entry) ? $entry : (is_object($entry) ? get_object_vars($entry) : []);
    }
}
