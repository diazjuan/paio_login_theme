<?php

/**
 * Spanish texts without an install step.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;

require_once dirname(__DIR__) . '/bootstrap.php';

$texts = ['Patients' => 'Pacientes'];
$none = static fn(string $s): string => $s;
$stored = static fn(string $s): string => $s === 'Patients' ? 'Usuarios' : $s;
$yes = static fn(): bool => true;
$no = static fn(): bool => false;

check((new Translator($texts, $none, $yes))->translate('Patients') === 'Pacientes', 'module text in a Spanish session');
check((new Translator($texts, $none, $no))->translate('Patients') === 'Patients', 'source text in another language');
check((new Translator($texts, $stored, $yes))->translate('Patients') === 'Usuarios', 'a translation stored in OpenEMR wins');
check((new Translator($texts, $none, $yes))->translate('Unknown') === 'Unknown', 'unknown text stays as it is');

$seen = [];
$files = glob(ModuleInfo::directory() . '/translations/es/*.php') ?: [];
check($files !== [], 'translation files exist');
foreach ($files as $file) {
    foreach (require $file as $english => $spanish) {
        $place = basename($file) . ': ' . substr($english, 0, 40);
        check(preg_match('/["\'\r\n]|\{\{/', $english) === 0, $place . ' has no character that xl() changes');
        check(trim($spanish) !== '' && ($seen[$english] ?? $spanish) === $spanish, $place . ' has one Spanish text');
        $seen[$english] = $spanish;
    }
}
