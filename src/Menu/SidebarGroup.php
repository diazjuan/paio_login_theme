<?php

/**
 * Groups of the sidebar, in the order they are shown.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Menu;

enum SidebarGroup: string
{
    case Patients = 'Patients';
    case Appointments = 'Appointments';
    case Clinical = 'Clinical';
    case Documents = 'Documents';
    case Billing = 'Billing';
    case Reports = 'Reports';
    case Administration = 'Administration';

    /** @return string Solid Font Awesome 6 class. */
    public function icon(): string
    {
        return match ($this) {
            self::Patients => 'fa-users',
            self::Appointments => 'fa-calendar-days',
            self::Clinical => 'fa-stethoscope',
            self::Documents => 'fa-file-lines',
            self::Billing => 'fa-credit-card',
            self::Reports => 'fa-chart-column',
            self::Administration => 'fa-gear',
        };
    }

    /** @return string menu_id of the group heading. OpenEMR and other modules do not use this prefix. */
    public function menuId(): string
    {
        return 'paio-' . strtolower($this->value);
    }
}
