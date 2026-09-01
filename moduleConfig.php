<?php

/**
 * Configuration / help page for the PAHO OPS Login Theme.
 *
 * The OPS logo and palette are fixed in the module and have no settings. This
 * page only explains how a site adds its own logo (the native secondary login
 * logo) and lets an admin preview the login screen. Admin (super) access only.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

$sessionAllowWrite = true;
require_once(__DIR__ . "/../../../globals.php");

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Core\Header;

if (!AclMain::aclCheckCore('admin', 'super')) {
    echo xlt('Access Denied');
    exit;
}

// OpenEMR 8.3 moved session values out of $_SESSION into the session wrapper.
$siteId = SessionWrapperFactory::getInstance()->getActiveSession()->get('site_id') ?? 'default';
$loginUrl = $GLOBALS['webroot'] . '/interface/login/login.php?site=' . urlencode($siteId);
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo xlt('PAHO OPS Login Theme'); ?></title>
    <?php Header::setupHeader(['common']); ?>
</head>
<body class="m-3">
    <h2><?php echo xlt('PAHO OPS Login Theme'); ?></h2>

    <div class="alert alert-info">
        <?php echo xlt('This module brands the login screen with the OPS logo and colors. Those are fixed and cannot be changed from here.'); ?>
    </div>

    <h4><?php echo xlt('Add your own (site) logo'); ?></h4>
    <ol>
        <li><?php echo xlt('Go to Administration → Logos.'); ?></li>
        <li><?php echo xlt('Upload your logo as the Secondary Login Logo (core/login/secondary).'); ?></li>
        <li><?php echo xlt('In Administration → Globals → Appearance, enable the secondary login logo.'); ?></li>
        <li><?php echo xlt('Your logo appears under the OPS logo on the login screen.'); ?></li>
    </ol>

    <p>
        <a class="btn btn-primary" href="<?php echo attr($loginUrl); ?>" target="_blank" rel="noopener">
            <?php echo xlt('Preview login screen'); ?>
        </a>
    </p>
</body>
</html>
