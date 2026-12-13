<?php

/**
 * Runs every *Test.php under tests/ in its own PHP process and reports the total. Exit code 1 when
 * any file fails.
 *
 *   docker exec paio_openemr php \
 *     /var/www/localhost/htdocs/openemr/interface/modules/custom_modules/paio_login_theme/tests/run.php
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (str_ends_with($file->getFilename(), 'Test.php')) {
        $files[] = $file->getPathname();
    }
}
sort($files);
$failed = [];
foreach ($files as $path) {
    echo '== ' . substr($path, strlen(__DIR__) + 1) . PHP_EOL;
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($path), $code);
    if ($code !== 0) {
        $failed[] = $path;
    }
}
echo PHP_EOL . count($files) . ' files, ' . count($failed) . ' failed' . PHP_EOL;
exit($files !== [] && $failed === [] ? 0 : 1);
