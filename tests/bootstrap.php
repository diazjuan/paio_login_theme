<?php

/**
 * Shared start of every test file: class autoloading for src/, stand-ins for the OpenEMR classes
 * the module uses, and assertion helpers.
 *
 * Tests run with plain PHP, without PHPUnit and without OpenEMR. Each file prints one line per
 * assertion and exits with code 1 on the first failure. tests/run.php runs them all.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }

    require_once __DIR__ . '/Support/openemr-stubs.php';

    spl_autoload_register(static function (string $class): void {
        $prefix = 'OpenEMR\\Modules\\PahoLoginTheme\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}

namespace OpenEMR\Modules\PahoLoginTheme\Tests {

    /**
     * Assert a condition; print the result; exit 1 on failure.
     *
     * @param bool   $condition Must be true.
     * @param string $label     What is checked.
     */
    function check(bool $condition, string $label): void
    {
        echo ($condition ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
        if (!$condition) {
            exit(1);
        }
    }

    /**
     * Run $work and return what it wrote to the PHP error log.
     *
     * @param callable $work Code under test.
     * @return string Log text, empty when nothing was logged.
     */
    function captureLog(callable $work): string
    {
        $file = tempnam(sys_get_temp_dir(), 'paiotheme_');
        if ($file === false) {
            throw new \RuntimeException('Cannot create a temporary log file');
        }
        $previous = ini_set('error_log', $file);
        try {
            $work();
            return (string)file_get_contents($file);
        } finally {
            ini_set('error_log', (string)$previous);
            unlink($file);
        }
    }
}
