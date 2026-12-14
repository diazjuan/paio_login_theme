<?php

/**
 * Help page of the module, opened from Manage Modules. Admin (super) access only.
 *
 * Changes nothing. It explains what the module does, how to switch the theme on and off, and how a
 * site sets its own logo and colors, with a link to preview the login screen.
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
        <?php echo $t('This module gives the login screen the logo and colors of the institution, or the OPS logo when none is set. It also gives OpenEMR the PAIO theme: menu on the left, top bar, colors and quick actions.'); ?>
    </div>

    <h4><?php echo $t('PAIO Theme'); ?></h4>
    <ul>
        <li><?php echo $t('The theme is on after the module is installed or updated. It works on OpenEMR 8.3.0. On any other version only the login screen changes.'); ?></li>
        <li><?php echo $t('To switch it off or on, go to Administration > Config > PAIO Theme, save, and log in again.'); ?></li>
        <li><?php echo $t('If OpenEMR cannot be used, create an empty file named theme.off in the module folder. The theme is off from the next page load. Delete the file to switch it on again.'); ?></li>
    </ul>

    <h4><?php echo $t('Logo and colors of the institution'); ?></h4>
    <ol>
        <li><?php echo $t('Go to Administration > Config > PAIO Theme, choose the logo file and save the logo.'); ?></li>
        <li><?php echo $t('In the same section choose the menu color and the button color, and save Config.'); ?></li>
        <li><?php echo $t('Log in again. The logo is at the top of the menu and on the login screen, in place of the OPS logo.'); ?></li>
    </ol>

    <p>
        <a class="btn btn-primary" href="<?php echo attr($loginUrl); ?>" target="_blank" rel="noopener">
            <?php echo $t('Preview login screen'); ?>
        </a>
    </p>
</body>
</html>
