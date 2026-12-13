<?php

/**
 * Which OpenEMR menu entries go to which sidebar group.
 *
 * An entry is known by its address and a heading by its menu_id, as in the menu files of
 * OpenEMR 8.3.0 (interface/main/tabs/menu/menus). Labels are translated, so they are never used.
 * An address rule matches when the address starts with the text.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Menu;

final class GroupRules
{
    /** Entries outside any heading. */
    public const TOP_LEVEL = [
        '/interface/main/finder/dynamic_finder.php' => SidebarGroup::Patients,
        '/interface/new/new.php' => SidebarGroup::Patients,
        '/interface/main/main_info.php' => SidebarGroup::Appointments,
        '/interface/patient_tracker/patient_tracker.php' => SidebarGroup::Appointments,
        // Recalls and messages share one screen, so the longer address comes first.
        '/interface/main/messages/messages.php?go=Recalls' => SidebarGroup::Appointments,
        '/interface/main/messages/messages.php' => SidebarGroup::Clinical,
        '/interface/patient_file/report/patient_report.php' => SidebarGroup::Reports,
    ];

    /**
     * Known headings, in the order their entries are added to the groups.
     *
     * - group: where the entries of the heading go.
     * - keep:  true to show the heading inside the group, false to put its entries directly there.
     * - move:  entries that go to another group. A heading below this one moves as a whole when any
     *          entry inside it matches; the first matching rule decides.
     */
    public const HEADINGS = [
        'patimg' => [
            'group' => SidebarGroup::Patients,
            'keep' => false,
            'move' => [
                '/interface/forms/newpatient/new.php' => SidebarGroup::Clinical,
                '/interface/patient_file/encounter/' => SidebarGroup::Clinical,
                '/interface/patient_file/history/encounters.php' => SidebarGroup::Clinical,
                '/interface/patient_file/transaction/record_request.php' => SidebarGroup::Documents,
                '/interface/reports/clinical_reports.php' => SidebarGroup::Reports,
            ],
        ],
        'popup' => ['group' => SidebarGroup::Patients, 'keep' => true, 'move' => []],
        'proimg' => ['group' => SidebarGroup::Clinical, 'keep' => true, 'move' => []],
        'groupimg' => ['group' => SidebarGroup::Clinical, 'keep' => true, 'move' => []],
        self::PRESCRIPTIONS => ['group' => SidebarGroup::Clinical, 'keep' => true, 'move' => []],
        self::FEES => ['group' => SidebarGroup::Billing, 'keep' => false, 'move' => []],
        'invimg' => ['group' => SidebarGroup::Billing, 'keep' => true, 'move' => []],
        'repimg' => ['group' => SidebarGroup::Reports, 'keep' => false, 'move' => []],
        'admimg' => ['group' => SidebarGroup::Administration, 'keep' => false, 'move' => []],
        'modimg' => [
            'group' => SidebarGroup::Clinical,
            'keep' => false,
            'move' => ['/interface/modules/zend_modules/public/Installer' => SidebarGroup::Administration],
        ],
        'misimg' => [
            'group' => SidebarGroup::Administration,
            'keep' => true,
            'move' => [
                '/interface/main/messages/messages.php' => SidebarGroup::Clinical,
                '/controller.php?document&list' => SidebarGroup::Documents,
                '/interface/fax/faxq.php' => SidebarGroup::Documents,
                '/interface/patient_file/summary/demographics_print.php' => SidebarGroup::Documents,
                '/interface/patient_file/printed_fee_sheet.php' => SidebarGroup::Documents,
                '/interface/patient_file/transaction/print_referral.php' => SidebarGroup::Documents,
                '/interface/forms/LBF/printable.php' => SidebarGroup::Documents,
            ],
        ],
        // File and View exist in the Front Office and Answering Service menus.
        'filimg' => ['group' => SidebarGroup::Administration, 'keep' => false, 'move' => []],
        'vieimg' => [
            'group' => SidebarGroup::Administration,
            'keep' => false,
            'move' => self::TOP_LEVEL,
        ],
    ];

    /** The Ensora eRx heading has the menu_id of Fees; this name tells them apart. */
    private const FEES = 'feeimg';
    private const PRESCRIPTIONS = 'feeimg with prescriptions';
    private const PRESCRIPTIONS_ADDRESS = '/interface/eRx.php';

    /**
     * Find the rule of a top level heading.
     *
     * @param string   $menuId    menu_id of the heading, empty when it has none.
     * @param string[] $addresses Addresses of all entries inside the heading.
     * @return string|null Key of HEADINGS, or null for a heading the module does not know.
     */
    public static function headingKey(string $menuId, array $addresses): ?string
    {
        if ($menuId === self::FEES && self::allStartWith($addresses, self::PRESCRIPTIONS_ADDRESS)) {
            return self::PRESCRIPTIONS;
        }
        return isset(self::HEADINGS[$menuId]) ? $menuId : null;
    }

    /**
     * Find the group of an entry, or of a heading that moves as a whole.
     *
     * @param array<string, SidebarGroup> $rules     Start of address => group.
     * @param string[]                    $addresses Address of the entry, or of all entries inside.
     * @return SidebarGroup|null Null when no rule matches.
     */
    public static function groupFor(array $rules, array $addresses): ?SidebarGroup
    {
        foreach ($rules as $start => $group) {
            foreach ($addresses as $address) {
                if (str_starts_with($address, $start)) {
                    return $group;
                }
            }
        }
        return null;
    }

    /** @param string[] $addresses */
    private static function allStartWith(array $addresses, string $start): bool
    {
        $matching = array_filter($addresses, static fn(string $address): bool => str_starts_with($address, $start));
        return $addresses !== [] && count($matching) === count($addresses);
    }
}
