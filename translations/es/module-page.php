<?php

/**
 * Spanish texts of the help page, moduleConfig.php.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

return [
    'PAHO OPS Login Theme' => 'Tema de inicio de sesión de la OPS',
    'This module gives the login screen the OPS logo and colors, which are fixed. It also gives OpenEMR the PAIO theme: menu on the left, top bar, colors and quick actions.'
        => 'Este módulo da a la pantalla de inicio de sesión el logotipo y los colores de la OPS, que son fijos. También da a OpenEMR el tema PAIO: menú a la izquierda, barra superior, colores y acciones rápidas.',
    'The theme is on after the module is installed or updated. It works on OpenEMR 8.3.0. On any other version only the login screen changes.'
        => 'El tema queda activado al instalar o actualizar el módulo. Funciona en OpenEMR 8.3.0. En cualquier otra versión solo cambia la pantalla de inicio de sesión.',
    'To switch it off or on, go to Administration > Config > PAIO Theme, save, and log in again.'
        => 'Para desactivarlo o activarlo, vaya a Administración > Config > Tema PAIO, guarde e inicie sesión de nuevo.',
    'If OpenEMR cannot be used, create an empty file named theme.off in the module folder. The theme is off from the next page load. Delete the file to switch it on again.'
        => 'Si no se puede usar OpenEMR, cree un archivo vacío llamado theme.off en la carpeta del módulo. El tema se desactiva al cargar la página siguiente. Borre el archivo para activarlo de nuevo.',
    'Add your own (site) logo' => 'Agregue el logotipo propio del sitio',
    'Copy your logo to the folder sites/default/images/logos/core/login/secondary on the server, with the file name logo, for example logo.png. If your site has another name, use it in place of default.'
        => 'Copie su logotipo en la carpeta sites/default/images/logos/core/login/secondary del servidor, con el nombre de archivo logo, por ejemplo logo.png. Si su sitio tiene otro nombre, úselo en lugar de default.',
    'In Administration > Config, switch on the secondary logo of the login page.'
        => 'En Administración > Config, active el logotipo secundario de la página de inicio de sesión.',
    'Your logo appears under the OPS logo on the login screen.'
        => 'Su logotipo aparece debajo del logotipo de la OPS en la pantalla de inicio de sesión.',
    'Preview login screen' => 'Vista previa de la pantalla de inicio de sesión',
];
