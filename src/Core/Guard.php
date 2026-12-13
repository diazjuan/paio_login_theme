<?php

/**
 * Keeps a module error away from the OpenEMR screen that raised the event.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Core;

final class Guard
{
    /**
     * Wrap an event listener so that any error is logged and goes no further.
     *
     * The listener must change the event only in its last step. Then a failure leaves the OpenEMR
     * value as it was.
     *
     * @param string   $name     Listener name shown in the log.
     * @param callable $listener Receives the event; its return value is discarded.
     * @return \Closure Listener to register with the dispatcher.
     */
    public static function listener(string $name, callable $listener): \Closure
    {
        return static function (object $event) use ($name, $listener): void {
            try {
                $listener($event);
            } catch (\Throwable $e) {
                self::log($name, $e);
            }
        };
    }

    /**
     * Write one line to the PHP error log.
     *
     * @param string     $where What failed.
     * @param \Throwable $e     Error; line breaks are removed so it stays on one line.
     */
    public static function log(string $where, \Throwable $e): void
    {
        $message = str_replace(["\r", "\n"], ' ', $e->getMessage());
        error_log(ModuleInfo::LOG_PREFIX . $where . ' failed: ' . $message
            . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    }

    /**
     * Write one line with the kind and place of an error, but not its message. For code that works
     * with patient data, which an error message may repeat.
     */
    public static function logWithoutMessage(string $where, \Throwable $e): void
    {
        error_log(ModuleInfo::LOG_PREFIX . $where . ' failed: ' . $e::class
            . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    }
}
