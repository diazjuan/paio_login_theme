<?php

/**
 * Puts the entries of the OpenEMR menu in the groups of the sidebar.
 *
 * Works on the menu after OpenEMR removed what the user may not see. It only moves entries: the
 * given menu is not changed, and the result is compared with it before it is returned.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Menu;

final class MenuGrouping
{
    /** For entries outside the groups that bring no icon of their own. */
    private const OTHER_HEADING_ICON = 'fa-folder';
    private const OTHER_ENTRY_ICON = 'fa-up-right-from-square';

    /** OpenEMR gives this one to submenus; the sidebar hides it. */
    private const ARROW_ICON = 'fa-caret-right';

    /** @param \Closure(string): string $translate Translates a group name. Not escaped. */
    public function __construct(private readonly \Closure $translate)
    {
    }

    /**
     * Group a menu. Empty groups are left out; unknown entries follow after the last group.
     *
     * @param mixed[] $menu Top level entries.
     * @return mixed[] New list of top level entries.
     * @throws \RuntimeException When an entry would be lost, repeated or changed.
     */
    public function group(array $menu): array
    {
        $grouped = [];
        $others = [];
        foreach ($this->inRuleOrder($menu) as [$key, $entry]) {
            if ($key !== null) {
                $this->addHeading($grouped, $key, $entry);
                continue;
            }
            $group = MenuTree::isHeading($entry)
                ? null
                : GroupRules::groupFor(GroupRules::TOP_LEVEL, [MenuTree::text($entry, 'url')]);
            if ($group === null) {
                $others[] = $this->withIcon($entry);
            } else {
                $grouped[$group->value][] = $entry;
            }
        }
        $result = [...$this->groupHeadings($grouped), ...$others];
        self::requireSameEntries($menu, $result);
        return $result;
    }

    /**
     * Check that two menus offer the same entries, in any order and under any heading.
     *
     * @param mixed[] $before Menu of OpenEMR.
     * @param mixed[] $after  Grouped menu.
     * @throws \RuntimeException When they differ in number or in any field except the icon.
     */
    public static function requireSameEntries(array $before, array $after): void
    {
        $expected = self::fingerprints($before);
        $actual = self::fingerprints($after);
        if ($expected !== $actual) {
            throw new \RuntimeException(sprintf(
                'grouping changed the menu entries (%d before, %d after)',
                count($expected),
                count($actual)
            ));
        }
    }

    /**
     * Entries without a heading first, then known headings in the order of the rules, then the rest.
     *
     * @param mixed[] $menu
     * @return list<array{?string, mixed}> Rule key of a known heading, else null, and the entry.
     */
    private function inRuleOrder(array $menu): array
    {
        $known = array_fill_keys(array_keys(GroupRules::HEADINGS), []);
        $others = [];
        foreach ($menu as $entry) {
            $key = MenuTree::isHeading($entry)
                ? GroupRules::headingKey(MenuTree::text($entry, 'menu_id'), MenuTree::addresses([$entry]))
                : null;
            if ($key === null) {
                $others[] = [null, $entry];
            } else {
                $known[$key][] = [$key, $entry];
            }
        }
        return [...$others, ...array_merge(...array_values($known))];
    }

    /**
     * Add the entries of one known heading to the groups.
     *
     * @param array<string, mixed[]> $grouped Group name => entries. Changed here.
     */
    private function addHeading(array &$grouped, string $key, array|object $heading): void
    {
        $rule = GroupRules::HEADINGS[$key];
        $rest = [];
        foreach (MenuTree::children($heading) as $child) {
            $group = GroupRules::groupFor($rule['move'], MenuTree::addresses([$child]));
            if ($group === null) {
                $rest[] = $child;
            } else {
                $grouped[$group->value][] = $child;
            }
        }
        if ($rest === []) {
            return;
        }
        $added = $rule['keep'] ? [MenuTree::with($heading, 'children', $rest)] : $rest;
        $name = $rule['group']->value;
        $grouped[$name] = [...$grouped[$name] ?? [], ...$added];
    }

    /**
     * @param array<string, mixed[]> $grouped Group name => entries.
     * @return \stdClass[] Headings in sidebar order, with the fields of an OpenEMR menu heading.
     */
    private function groupHeadings(array $grouped): array
    {
        $headings = [];
        foreach (SidebarGroup::cases() as $group) {
            $children = $grouped[$group->value] ?? [];
            if ($children !== []) {
                $headings[] = (object)[
                    'label' => ($this->translate)($group->value),
                    'menu_id' => $group->menuId(),
                    'icon' => $group->icon(),
                    'requirement' => 0,
                    'children' => $children,
                ];
            }
        }
        return $headings;
    }

    /** Give an entry outside the groups an icon, so its label lines up with the others. */
    private function withIcon(mixed $entry): mixed
    {
        $icon = MenuTree::text($entry, 'icon');
        $hasIcon = $icon !== '' && $icon !== self::ARROW_ICON;
        if ($hasIcon || !(is_array($entry) || $entry instanceof \stdClass)) {
            return $entry;
        }
        $isHeading = MenuTree::isHeading($entry);
        return MenuTree::with($entry, 'icon', $isHeading ? self::OTHER_HEADING_ICON : self::OTHER_ENTRY_ICON);
    }

    /**
     * @param mixed[] $menu
     * @return string[] One text per entry with all its fields except the icon, sorted.
     */
    private static function fingerprints(array $menu): array
    {
        $texts = array_map(static function (mixed $entry): string {
            if (!is_array($entry) && !$entry instanceof \stdClass) {
                return serialize($entry);
            }
            $fields = MenuTree::fields($entry);
            unset($fields['icon']);
            // The field order says nothing about the entry.
            ksort($fields);
            return serialize($fields);
        }, MenuTree::entries($menu));
        sort($texts, SORT_STRING);
        return $texts;
    }
}
