<?php

/**
 * Help page of the module, opened from Manage Modules. Admin (super) access only.
 *
 * Changes nothing. It explains what the module does, how to switch the theme on and off, and how a
 * site adds its own logo to the login screen, with a link to preview that screen.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

$sessionAllowWrite = true;
require_once(__DIR__ . "/../../../globals.php");

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Core\Header;
use OpenEMR\Core\ModulesClassLoader;
use OpenEMR\Modules\PahoLoginTheme\I18n\Translator;

if (!AclMain::aclCheckCore('admin', 'super')) {
    echo xlt('Access Denied');
    exit;
}

// Manage Modules can open this page while the module is disabled and its classes are not registered.
(new ModulesClassLoader($GLOBALS['fileroot']))->registerNamespaceIfNotExists(
    'OpenEMR\\Modules\\PahoLoginTheme\\',
    __DIR__ . DIRECTORY_SEPARATOR . 'src'
);
$translator = Translator::fromOpenEmr();
$t = static fn(string $english): string => text($translator->translate($english));

// OpenEMR 8.3 moved session values out of $_SESSION into the session wrapper.
$siteId = SessionWrapperFactory::getInstance()->getActiveSession()->get('site_id') ?? 'default';
$loginUrl = $GLOBALS['webroot'] . '/interface/login/login.php?site=' . urlencode($siteId);
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo $t('PAHO OPS Login Theme'); ?></title>
    <?php Header::setupHeader(['common']); ?>
</head>
<body class="m-3">
    <h2><?php echo $t('PAHO OPS Login Theme'); ?></h2>

    <div class="alert alert-info">
        <?php echo $t('This module gives the login screen the OPS logo and colors, which are fixed. It also gives OpenEMR the PAIO theme: menu on the left, top bar, colors and quick actions.'); ?>
    </div>

    <h4><?php echo $t('PAIO Theme'); ?></h4>
    <ul>
        <li><?php echo $t('The theme is on after the module is installed or updated. It works on OpenEMR 8.3.0. On any other version only the login screen changes.'); ?></li>
        <li><?php echo $t('To switch it off or on, go to Administration > Config > PAIO Theme, save, and log in again.'); ?></li>
        <li><?php echo $t('If OpenEMR cannot be used, create an empty file named theme.off in the module folder. The theme is off from the next page load. Delete the file to switch it on again.'); ?></li>
    </ul>

    <h4><?php echo $t('Add your own (site) logo'); ?></h4>
    <ol>
        <li><?php echo $t('Copy your logo to the folder sites/default/images/logos/core/login/secondary on the server, with the file name logo, for example logo.png. If your site has another name, use it in place of default.'); ?></li>
        <li><?php echo $t('In Administration > Config, switch on the secondary logo of the login page.'); ?></li>
        <li><?php echo $t('Your logo appears under the OPS logo on the login screen.'); ?></li>
    </ol>

    <p>
        <a class="btn btn-primary" href="<?php echo attr($loginUrl); ?>" target="_blank" rel="noopener">
            <?php echo $t('Preview login screen'); ?>
        </a>
    </p>
</body>
</html>
