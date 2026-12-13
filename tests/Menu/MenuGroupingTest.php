<?php

/**
 * Grouping of the sidebar with the menu files of the OpenEMR installation that holds the module and
 * with made-up custom menus. No entry may be lost, repeated or changed.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\Menu\MenuGrouping;

require_once dirname(__DIR__) . '/bootstrap.php';

const MENU_FILES = '/interface/main/tabs/menu/menus/';

/** @return mixed[] One of the OpenEMR menus, before filtering by permission. */
function coreMenu(string $name): array
{
    $file = dirname(ModuleInfo::directory(), 4) . MENU_FILES . $name . '.json';
    return json_decode((string)file_get_contents($file), false, 64, JSON_THROW_ON_ERROR);
}

/**
 * Entries with a url as the browser reads them. Written apart from the module code on purpose, so
 * a mistake there is not repeated here.
 *
 * @param mixed[] $menu
 * @return string[] Sorted.
 */
function entriesWithUrl(array $menu): array
{
    $found = [];
    $pending = json_decode((string)json_encode($menu), true);
    while ($pending !== []) {
        $entry = array_pop($pending);
        if (is_array($entry) && array_key_exists('url', $entry)) {
            $found[] = json_encode([$entry['url'], $entry['target'] ?? null, $entry['requirement'] ?? null, $entry['label'] ?? null]);
        } elseif (is_array($entry)) {
            array_push($pending, ...array_values($entry['children'] ?? []));
        }
    }
    sort($found);
    return $found;
}

/** @return string[] Labels from the top to each entry, joined with " > ", in order. */
function paths(array $menu, string $above = ''): array
{
    $paths = [];
    foreach ($menu as $entry) {
        $path = $above . ($entry->label ?? '?');
        $paths = [...$paths, ...(property_exists($entry, 'url') ? [$path] : paths($entry->children, $path . ' > '))];
    }
    return $paths;
}

function grouped(array $menu): array
{
    return (new MenuGrouping(static fn(string $name): string => $name))->group($menu);
}

/** Group a menu and check the rules that hold for every menu. */
function checkedGroups(array $menu, string $name): array
{
    $before = serialize($menu);
    $wanted = entriesWithUrl($menu);
    $result = grouped($menu);
    check(entriesWithUrl($result) === $wanted, $name . ': same entries before and after, ' . count($wanted));
    check(serialize($menu) === $before, $name . ': the given menu is not changed');
    check(array_is_list($result), $name . ': the result is a list');
    foreach ($result as $entry) {
        if (str_starts_with((string)($entry->menu_id ?? ''), 'paio-') && $entry->children === []) {
            check(false, $name . ': no empty group');
        }
    }
    return $result;
}

function entry(string $label, array $fields): \stdClass
{
    return (object)(['label' => $label] + $fields);
}

/** @return string[] */
function topLabels(array $menu): array
{
    return array_map(static fn(object $entry): string => $entry->label ?? '?', $menu);
}

$allGroups = ['Patients', 'Appointments', 'Clinical', 'Documents', 'Billing', 'Reports', 'Administration'];
$module = static fn(string $label): \stdClass => entry($label, ['url' => '/interface/modules/custom_modules/x/' . $label, 'target' => 'mod', 'menu_id' => 'mod0', 'requirement' => 0, 'children' => []]);

// Standard menu, with the entries OpenEMR and the modules add at run time.
$standard = coreMenu('standard');
foreach ($standard as $top) {
    if ($top->menu_id === 'patimg') {
        $category = entry('Category', ['icon' => 'fa-caret-right', 'children' => [entry('Vitals', ['url' => '/interface/patient_file/encounter/load_form.php?formname=vitals', 'target' => 'enc', 'requirement' => 2])]]);
        $top->children[5]->children = [$category];
    } elseif ($top->menu_id === 'modimg') {
        $top->children[] = $module('ModuleEntry');
        $top->children[] = entry('ModuleHeading', ['icon' => 'fa-caret-right', 'children' => [$module('Inside')]]);
    } elseif ($top->menu_id === 'proimg') {
        $top->children[] = $module('LabModule');
    }
}
$result = checkedGroups($standard, 'standard');
$paths = paths($result);
check(topLabels($result) === $allGroups, 'standard: the groups in order and nothing else');
foreach (
    [
        'Patients > Finder', 'Patients > New/Search', 'Patients > New', 'Patients > Dashboard{{patient file}}', 'Patients > Popups > Issues',
        'Appointments > Calendar', 'Appointments > Flow', 'Appointments > Recalls',
        'Clinical > Messages', 'Clinical > Visits > Create Visit', 'Clinical > Visit Forms > Category > Vitals',
        'Clinical > Procedures > Providers', 'Clinical > Procedures > LabModule', 'Clinical > Groups > Visits > Current', 'Clinical > Ensora eRx > e-Rx',
        'Clinical > ModuleEntry', 'Clinical > ModuleHeading > Inside',
        'Documents > Records > Patient Record Request', 'Documents > New Documents', 'Documents > Blank Forms > Referral', 'Documents > Fax/Scan',
        'Billing > Fee Sheet', 'Billing > Inventory > Destroyed', 'Reports > Clients > List', 'Reports > Blank Forms > Core > Demographics',
        'Administration > Config', 'Administration > System > Logs', 'Administration > Manage Modules', 'Administration > Miscellaneous > Office Notes',
    ] as $path
) {
    check(in_array($path, $paths, true), 'standard: ' . $path);
}
check(array_search('Administration > Manage Modules', $paths, true) > array_search('Administration > Config', $paths, true), 'standard: Administration starts with the Admin entries');
check(!array_intersect(['Patient', 'Modules', 'Fees', 'Admin'], topLabels($result)), 'standard: no second heading for a group');

$front = checkedGroups(coreMenu('front_office'), 'front office');
check(topLabels($front) === ['Patients', 'Appointments', 'Clinical', 'Billing', 'Reports', 'Administration'], 'front office: groups with entries only');
check(in_array('Administration > Address Book', paths($front), true), 'front office: the rest of File and View is under Administration');
$answering = checkedGroups(coreMenu('answering_service'), 'answering service');
check(topLabels($answering) === ['Patients', 'Appointments', 'Clinical', 'Administration'], 'answering service: groups with entries only');
check(paths(checkedGroups(coreMenu('chart_review'), 'chart review')) === ['Patients > Finder', 'Reports > Report'], 'chart review: both entries in a group');

// What filtering by permission leaves: each entry alone, and every menu with one entry missing.
foreach (['standard', 'front_office', 'answering_service', 'chart_review'] as $name) {
    $menu = coreMenu($name);
    foreach ($menu as $i => $top) {
        $one = [$top];
        $rest = array_values(array_diff_key($menu, [$i => true]));
        if (entriesWithUrl(grouped($one)) !== entriesWithUrl($one) || entriesWithUrl(grouped($rest)) !== entriesWithUrl($rest)) {
            check(false, "$name: entry $i alone and the menu without it");
        }
    }
    check(true, $name . ': each top level entry alone, and the menu without it');
}

// Unknown entries.
$custom = [
    entry('Ministry', ['menu_id' => 'zzz9', 'url' => '/custom/ministry.php', 'target' => 'zzz', 'requirement' => 0]),
    ...coreMenu('chart_review'),
    entry('TopModule', ['url' => '/interface/modules/custom_modules/y/index.php']),
    entry('Own icon', ['url' => '/a.php', 'icon' => 'fa-star']),
    entry('Own heading', ['menu_id' => 'own', 'icon' => 'fa-caret-right', 'children' => [$module('A'), entry('Sub', ['children' => [$module('B')]])]]),
    entry('No url, no id', ['children' => [$module('C')]]),
];
$result = checkedGroups($custom, 'unknown entries');
check(topLabels($result) === ['Patients', 'Reports', 'Ministry', 'TopModule', 'Own icon', 'Own heading', 'No url, no id'], 'unknown entries follow the groups, in their order');
check($result[2]->icon !== '' && $result[4]->icon === 'fa-star' && $result[5]->icon !== 'fa-caret-right', 'they have an icon, their own if they bring one');
$result = checkedGroups([...coreMenu('standard'), $custom[0]], 'standard with an unknown entry');
check(array_slice(topLabels($result), -2) === ['Administration', 'Ministry'], 'it is right after Administration');

// Missing fields and entries of an unexpected kind.
$odd = [
    entry('Finder without id', ['url' => '/interface/main/finder/dynamic_finder.php']),
    new \stdClass(),
    (object)['url' => '/no-label.php'],
    entry('Empty url', ['url' => '']),
    entry('Null url', ['url' => null, 'children' => [$module('hidden')]]),
    entry('Number id', ['menu_id' => 7, 'children' => [$module('D')]]),
    entry('Known id, no children field', ['menu_id' => 'modimg']),
    entry('Known id, no children', ['menu_id' => 'proimg', 'children' => []]),
    entry('Known id with url', ['menu_id' => 'admimg', 'url' => '/x.php', 'children' => [$module('hidden')]]),
    entry('Fees', ['menu_id' => 'feeimg', 'children' => [(object)['label' => 'bare'], $module('E'), $module('E')]]),
    entry('Fees again', ['menu_id' => 'feeimg', 'children' => [$module('E')]]),
    entry('Gaps', ['menu_id' => 'misimg', 'children' => [3 => $module('F'), 8 => $module('G')]]),
];
$result = checkedGroups($odd, 'missing fields');
check(in_array('Known id, no children field', topLabels($result), true), 'a known id without children stays visible');
$arrays = json_decode((string)file_get_contents(dirname(ModuleInfo::directory(), 4) . MENU_FILES . 'front_office.json'), true);
check(entriesWithUrl(grouped($arrays)) === entriesWithUrl($arrays), 'entries written as arrays are kept');
check(grouped([null, 'text', 5]) === [null, 'text', 5], 'values that are no entries are passed on');
check(grouped([]) === [], 'an empty menu stays empty');

// A heading whose children are held by reference, as in the OpenEMR menu code.
$shared = [$module('F'), entry('Faxes', ['url' => '/interface/fax/faxq.php'])];
$heading = entry('Misc', ['menu_id' => 'misimg']);
$heading->children = &$shared;
grouped([$heading]);
check(count($shared) === 2, 'children held by reference are not changed');

/** @return string Message of the error, empty when there is none. */
function failure(callable $work): string
{
    try {
        $work();
        return '';
    } catch (\RuntimeException $e) {
        return $e->getMessage();
    }
}

$loop = entry('Loop', []);
$loop->children = [$loop];
check(failure(static fn() => grouped([$loop])) !== '', 'a heading that contains itself is refused');

// The check that runs after every grouping.
$a = $module('A');
$b = $module('B');
check(failure(static fn() => MenuGrouping::requireSameEntries([$a, $b], [entry('Group', ['children' => [$b, $a]])])) === '', 'moved entries are accepted');
check(failure(static fn() => MenuGrouping::requireSameEntries([$a, $b], [$a])) === 'grouping changed the menu entries (2 before, 1 after)', 'a lost entry is refused');
check(failure(static fn() => MenuGrouping::requireSameEntries([$a, $b], [$a, $b, $b])) !== '', 'a repeated entry is refused');
check(failure(static fn() => MenuGrouping::requireSameEntries([$a, $b], [$a, $a])) !== '', 'an entry in place of another is refused');
$changed = clone $a;
$changed->requirement = 1;
check(failure(static fn() => MenuGrouping::requireSameEntries([$a], [$changed])) !== '', 'a changed entry is refused');
