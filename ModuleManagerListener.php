<?php

/**
 * Module Manager action listener for the PAHO OPS Login Theme.
 *
 * Called by the Laminas module manager when the module is installed, enabled,
 * disabled or unregistered. This theme has no database or filesystem side
 * effects, so each handler just passes the current status through. Return a
 * non-success string to surface an error to the user in the Manage Modules UI.
 *
 * Note: no namespace is declared (the manager expects this class in the global
 * namespace); the module namespace is reported via getModuleNamespace().
 *
 * @package   OpenEMR\Modules\PahoLoginTheme
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

use OpenEMR\Core\AbstractModuleActionListener;

class ModuleManagerListener extends AbstractModuleActionListener
{
    /**
     * Dispatch a manager action to the matching private handler.
     *
     * @param string $methodName          Action name (install, enable, etc.).
     * @param mixed  $modId               Module id from the manager.
     * @param string $currentActionStatus Status reported by the manager so far.
     * @return string Pass-through status on success, or an error description.
     */
    public function moduleManagerAction($methodName, $modId, string $currentActionStatus = 'Success'): string
    {
        if (method_exists(self::class, $methodName)) {
            return self::$methodName($modId, $currentActionStatus);
        }

        return "Module action method $methodName does not exist.";
    }

    /**
     * @return string PHP namespace used by this module's classes.
     */
    public static function getModuleNamespace(): string
    {
        return 'OpenEMR\\Modules\\PahoLoginTheme\\';
    }

    /**
     * @return ModuleManagerListener Instance the manager invokes actions on.
     */
    public static function initListenerSelf(): ModuleManagerListener
    {
        return new self();
    }

    private function install($modId, $currentActionStatus): mixed
    {
        return $currentActionStatus;
    }

    private function enable($modId, $currentActionStatus): mixed
    {
        return $currentActionStatus;
    }

    private function disable($modId, $currentActionStatus): mixed
    {
        return $currentActionStatus;
    }

    private function unregister($modId, $currentActionStatus): mixed
    {
        return $currentActionStatus;
    }
}
