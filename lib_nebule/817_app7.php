<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for app7
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class App7 extends App0 {
    public const string APPLICATION_NAME = 'defolt';
    public const string APPLICATION_SURNAME = 'nebule/defolt';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261218';
    public const string APPLICATION_LICENCE = 'GNU GPL v3 2024-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    // RID unique : marqueur famille 111111 + index + sha256('nebule/objet/application/app7')
    public const string APPLICATION_NODE = '111111076bb55ff5592b027d089c9a2c60da721e83e6af7ef98c10392c2e4163de347337.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';

    public function display(): void
    {
        \Nebule\Library\Metrology::log_reopen('app7');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '30344086');

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('app 7');
        $this->_htmlTop();

        echo '<div class="layout-main">' . "\n";
        echo ' <div class="layout-content">' . "\n";
        echo '  <img alt="nebule" id="logo" src="' . References::NEBULE_LOGO_LIGHT . '"/>' . "\n";
        echo " </div>\n";
        echo "</div>\n";

        $this->_htmlBottom();
    }
}
