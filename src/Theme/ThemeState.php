<?php

/**
 * Decides if the theme and the dashboard are active.
 *
 * Holds values only: it reads no file, no database and no global, so it can be tested without
 * OpenEMR. ThemeStateReader collects the values.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Theme;

final class ThemeState
{
    /** OpenEMR versions (major.minor.patch) on which the theme was tested. */
    public const TESTED_VERSIONS = ['8.3.0'];

    /**
     * @param string|null $themeSetting     Stored paio_theme_enabled, null when it has no row.
     * @param string|null $dashboardSetting Stored paio_dashboard_enabled, null when it has no row.
     * @param string      $openEmrVersion   Running version as major.minor.patch.
     * @param bool        $offFileExists    True when theme.off is in the module folder.
     */
    public function __construct(
        private readonly ?string $themeSetting,
        private readonly ?string $dashboardSetting,
        private readonly string $openEmrVersion,
        private readonly bool $offFileExists
    ) {
    }

    /** @return bool True when the PAIO look must be applied. The login branding does not depend on it. */
    public function isThemeActive(): bool
    {
        return !$this->offFileExists
            && in_array($this->openEmrVersion, self::TESTED_VERSIONS, true)
            && self::isOn($this->themeSetting);
    }

    /** @return bool True when the Clinical Dashboard must be offered. Never true without the theme. */
    public function isDashboardActive(): bool
    {
        return $this->isThemeActive() && self::isOn($this->dashboardSetting);
    }

    /**
     * A missing row counts as on: after a file update the row does not exist until an administrator
     * saves Config. OpenEMR stores an unticked box as an empty string.
     */
    private static function isOn(?string $setting): bool
    {
        return $setting === null || !in_array(trim($setting), ['', '0'], true);
    }
}
