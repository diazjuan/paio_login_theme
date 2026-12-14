<?php

/**
 * The logo is kept by content, not by name, and a refused file leaves the earlier one in place.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Tests;

use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Institution\Logo;
use OpenEMR\Modules\PahoLoginTheme\Institution\LogoEndpoint;
use OpenEMR\Modules\PahoLoginTheme\Institution\LogoRefused;
use OpenEMR\Modules\PahoLoginTheme\Settings\LogoRow;

require_once dirname(__DIR__) . '/bootstrap.php';

$folder = sys_get_temp_dir() . '/paiotheme_logo_' . getmypid();
register_shutdown_function(static function () use ($folder): void {
    array_map(unlink(...), glob($folder . '/*') ?: []);
    if (is_dir($folder)) {
        rmdir($folder);
    }
});

/** @return string Reason why $content is refused, empty when it is saved. */
function refusal(Logo $logo, string $content): string
{
    try {
        $logo->save($content);
        return '';
    } catch (LogoRefused $e) {
        return $e->getMessage();
    }
}

$png = (string)file_get_contents(ModuleInfo::directory() . '/public/img/ops-logo.png');
$svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 1"><path d="M0 0h2v1z"/></svg>';
$logo = new Logo($folder);

check($logo->dataAddress() === null, 'no logo at first');
$logo->remove();
check(refusal($logo, $png) === '' && $logo->dataAddress() === 'data:image/png;base64,' . base64_encode($png), 'PNG saved');
foreach (['' => 'empty', 'text' => 'text', '<?php echo 1;' => 'PHP', '<html><svg/></html>' => 'HTML', '<svg/>' => 'SVG without its namespace', '<!DOCTYPE s [<!ENTITY a "b">]>' . substr($svg, 21) => 'SVG with entities', substr($svg, 0, -6) => 'cut off SVG'] as $bad => $name) {
    check(refusal($logo, (string)$bad) === LogoRefused::NOT_AN_IMAGE, 'refused: ' . $name);
}
check(refusal($logo, $svg . str_repeat(' ', Logo::MAX_BYTES)) === LogoRefused::TOO_LARGE, 'refused: too large');
check(glob($folder . '/*') === [$folder . '/logo.png'], 'after the refusals the earlier logo is the only file');
check(refusal($logo, $svg) === '' && glob($folder . '/*') === [$folder . '/logo.svg'], 'SVG replaces the PNG');

$calls = static fn(bool $admin): LogoEndpoint => new LogoEndpoint($logo, $admin, static fn(string $t): bool => $t === 'good', static fn(string $s): string => $s);
$upload = tempnam(sys_get_temp_dir(), 'paiotheme_');
file_put_contents($upload, $png);
$files = ['logo' => ['error' => UPLOAD_ERR_OK, 'tmp_name' => $upload]];
$save = ['csrf_token_form' => 'good', 'action' => 'save'];
$before = $logo->dataAddress();
check($calls(true)->answer('GET', $save, $files)[0] === 405, 'GET is refused');
check($calls(false)->answer('POST', $save, $files)[0] === 403, 'a user without permission is refused');
check($calls(true)->answer('POST', ['csrf_token_form' => 'bad'] + $save, $files)[0] === 403, 'a wrong token is refused');
check($calls(true)->answer('POST', ['csrf_token_form' => ['good']] + $save, $files)[0] === 403, 'a list as token is refused');
check($calls(true)->answer('POST', ['action' => 'other'] + $save, $files)[0] === 400, 'an unknown action is refused');
check($calls(true)->answer('POST', $save, [])[0] === 400, 'no file');
check($calls(true)->answer('POST', $save, ['logo' => ['error' => UPLOAD_ERR_INI_SIZE]])[0] === 422, 'larger than PHP allows');
check($logo->dataAddress() === $before, 'none of these changed the logo');
[$status, $answer] = $calls(true)->answer('POST', $save, $files);
check($status === 200 && str_starts_with((string)$answer['logo'], 'data:image/png;'), 'saved by the administrator');
[$status, $answer] = $calls(true)->answer('POST', ['action' => 'remove'] + $save, []);
check($status === 200 && $answer['logo'] === null && glob($folder . '/*') === [], 'removed by the administrator');
unlink($upload);

$translator = new Translator([], static fn(string $s): string => $s, static fn(): bool => false);
$row = LogoRow::html($translator, null, 'a"b');
check(str_contains($row, 'data-token="a&quot;b"') && !str_contains($row, ' name='), 'the row of Config escapes and adds no field to the form');
