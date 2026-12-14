<?php

/**
 * Row of the Config section that shows, saves and removes the logo of the institution.
 *
 * The row is part of the form of Config, so it has no form and no field name of its own. Its script,
 * js/institution-logo.js, sends the file to institution_logo.php. The buttons stay hidden without it.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Settings;

use OpenEMR\Common\Csrf\CsrfUtils;
use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Modules\PahoLoginTheme\Core\Guard;
use OpenEMR\Modules\PahoLoginTheme\Core\ModuleInfo;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;
use OpenEMR\Modules\PahoLoginTheme\Institution\Institution;
use OpenEMR\Modules\PahoLoginTheme\Institution\Logo;
use OpenEMR\Modules\PahoLoginTheme\Theme\ScreenAssets;

final class LogoRow
{
    /** @return string HTML of the row. On an error, a text in its place: OpenEMR would drop part of the page. */
    public static function render(): string
    {
        $translator = Translator::fromOpenEmr();
        try {
            return self::html(
                $translator,
                Institution::logo(),
                CsrfUtils::collectCsrfToken(SessionWrapperFactory::getInstance()->getActiveSession())
            );
        } catch (\Throwable $e) {
            Guard::log('Logo row of Config', $e);
            return text($translator->translate('The logo could not be changed.'));
        }
    }

    /**
     * @param string|null $logo  Address for the img element, null without a logo.
     * @param string      $token Token that institution_logo.php checks.
     */
    public static function html(Translator $translator, ?string $logo, string $token): string
    {
        $t = static fn(string $english): string => text($translator->translate($english));
        $a = static fn(string $english): string => attr($translator->translate($english));
        $source = $logo === null ? '' : ' src="' . attr($logo) . '"';
        $hidden = $logo === null ? ' hidden' : '';
        return '<div class="row" id="paio-logo" data-url="' . attr(ModuleInfo::webPath() . '/public/institution_logo.php')
            . '" data-token="' . attr($token) . '" data-max="' . attr((string)Logo::MAX_BYTES)
            . '" data-too-large="' . $a('The file is larger than 300 KB.')
            . '" data-failed="' . $a('The logo could not be changed.') . '">'
            . '<div class="col-sm-6"><label for="paio-logo-file">' . $t('Institution logo') . '</label>'
            . '<div class="text-muted small">' . $t('Shown at the top of the menu and on the login screen, in place of the OPS logo. SVG, PNG, JPG or WebP, up to 300 KB. Without it both show the OPS logo. It is saved at once, without the Save button.') . '</div></div>'
            . '<div class="col-sm-6">'
            . '<img id="paio-logo-image" class="bg-white border rounded p-2 mb-2" style="height: 6rem; width: 16rem; max-width: 100%; object-fit: contain" alt="' . $a('Institution logo') . '"' . $source . $hidden . '>'
            . '<input type="file" id="paio-logo-file" class="form-control-file mb-2" accept=".svg,.png,.jpg,.jpeg,.webp">'
            . '<button type="button" id="paio-logo-save" class="btn btn-primary btn-sm" hidden disabled>' . $t('Save logo') . '</button> '
            . '<button type="button" id="paio-logo-remove" class="btn btn-secondary btn-sm" hidden>' . $t('Remove logo') . '</button>'
            . '<div id="paio-logo-message" class="small mt-2" role="status"></div>'
            . '</div></div>'
            . '<script src="' . attr(ScreenAssets::url('js/institution-logo.js')) . '"></script>';
    }
}
