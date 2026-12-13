<?php

/**
 * Quick actions below the menu: New Patient, New Appointment and New Note.
 *
 * The permissions decided here only show or hide a button. Each OpenEMR screen checks them again.
 * New Patient has no check here: js/quick-actions.js shows it when the menu of the user has it.
 *
 * js/patient-check.js makes New Note, the menu entry Create Visit and the plus button of the patient
 * bar open a visit only for the patient shown in the bar.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Area;

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Events\Core\TwigEnvironmentEvent;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Theme\ShellTemplates;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class QuickActions implements ShellArea
{
    /** Names of the Twig variables read by the template. A missing one counts as not allowed. */
    public const MAY_ADD_APPOINTMENT = 'paio_may_add_appointment';
    public const MAY_ADD_NOTE = 'paio_may_add_note';

    /** Runs after ShellTemplates, which decides at -1000 if the module templates are used. */
    private const PRIORITY = -1001;

    /** On an error in the permission checks the two buttons are not shown. */
    public function subscribe(EventDispatcherInterface $dispatcher, ShellTemplates $shell): void
    {
        $shell->requireFiles(
            templates: ['paio/quick_actions.html.twig'],
            styles: ['css/quick-actions.css'],
            scripts: ['js/patient-check.js', 'js/quick-actions.js']
        );
        $dispatcher->addListener(TwigEnvironmentEvent::EVENT_CREATED, Guard::listener(
            'Quick actions, buttons hidden,',
            static function (TwigEnvironmentEvent $event) use ($shell): void {
                if (!$shell->isAccepted()) {
                    return;
                }
                $mayAddAppointment = self::mayAddAppointment();
                $mayAddNote = self::mayAddNote();
                $event->getTwigEnvironment()->addGlobal(self::MAY_ADD_APPOINTMENT, $mayAddAppointment);
                $event->getTwigEnvironment()->addGlobal(self::MAY_ADD_NOTE, $mayAddNote);
            }
        ), self::PRIORITY);
    }

    /** Same permission as interface/main/calendar/add_edit_event.php, and the calendar is in use. */
    private static function mayAddAppointment(): bool
    {
        return empty($GLOBALS['disable_calendar'])
            && AclMain::aclCheckCore('patients', 'appt', '', ['write', 'wsome']);
    }

    /** Same permission as interface/forms/newpatient/new.php, without the one of the patient squad. */
    private static function mayAddNote(): bool
    {
        // aclCheckForm() uses this file but does not load it.
        require_once $GLOBALS['srcdir'] . '/registry.inc.php';
        return (bool)AclMain::aclCheckForm('newpatient', '', ['write', 'addonly']);
    }
}
