<?php

/**
 * One card of the dashboard. Cards lists them all.
 *
 * The page prints the frame of each card that the user may see. The browser then asks for the
 * content of each one apart, so a slow or failing card does not affect the others.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Dashboard;

interface DashboardCard
{
    /** @return string Short unique name, lower case letters and hyphens, sent by the browser. */
    public function id(): string;

    public function zone(): CardZone;

    /** @return string English title. The frame translates and escapes it. */
    public function title(): string;

    /** @return string Solid Font Awesome class, for example "fa-calendar-days". */
    public function icon(): string;

    /** @return ScreenLink|null Screen opened by View All, or by the whole counter. Null for none. */
    public function link(): ?ScreenLink;

    /** @return bool True when the logged-in user has the permission. Asked for the page and on each request. */
    public function isAllowed(): bool;

    /** @return string Template of the content, relative to templates/dashboard/. */
    public function template(): string;

    /**
     * Values for the template. They are escaped there, so they must not be escaped here.
     *
     * @param DashboardUser $user User of the session.
     * @return array<string, mixed>
     * @throws \Throwable On any error. The card then shows its error message.
     */
    public function values(DashboardUser $user): array;
}
